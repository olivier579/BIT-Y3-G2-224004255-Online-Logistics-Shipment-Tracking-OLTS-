<?php
declare(strict_types=1);

// Database access for the shipments table: client views, staff CRUD and dashboard numbers.
final class Shipment
{
    public const PER_PAGE = 20;

    private const KEEP_MESSAGE =
        'This shipment already has tracking history, so it must be kept. '
        . 'If it will not go ahead, add an Exception update instead.';

    // Columns shared by the detail queries below.
    private const DETAIL_SQL =
        'SELECT s.shipment_id, s.client_id, s.tracking_no, s.origin, s.destination, s.status, s.created_at,
                c.company_name, c.contact_name
         FROM shipments s
         JOIN clients c ON c.client_id = s.client_id';

    // Tracking number such as OLTS-20261112-D4E5F6. Letters that look alike (O/0, I/1) are left out.
    private static function generateTrackingNo(): string
    {
        $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        $code = '';
        for ($i = 0; $i < 6; $i++) {
            $code .= $alphabet[random_int(0, strlen($alphabet) - 1)];
        }
        return 'OLTS-' . date('Ymd') . '-' . $code;
    }

    // ---------- CREATE ----------

    // Create a shipment AND its first "Pending" history row in one transaction.
    public static function create(int $clientId, string $origin, string $destination, ?int $createdBy): array
    {
        $pdo = Database::connection();

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $trackingNo = self::generateTrackingNo();
            $pdo->beginTransaction();
            try {
                $stmt = $pdo->prepare(
                    "INSERT INTO shipments (client_id, tracking_no, origin, destination, status, created_by)
                     VALUES (:client_id, :tracking_no, :origin, :destination, 'Pending', :created_by)"
                );
                $stmt->execute([
                    'client_id'   => $clientId,
                    'tracking_no' => $trackingNo,
                    'origin'      => $origin,
                    'destination' => $destination,
                    'created_by'  => $createdBy,
                ]);
                $shipmentId = (int) $pdo->lastInsertId();

                ShipmentUpdate::insert($pdo, $shipmentId, 'Pending', $origin, $createdBy);

                $pdo->commit();
                return ['shipment_id' => $shipmentId, 'tracking_no' => $trackingNo];
            } catch (PDOException $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                // MySQL error 1062 = duplicate key: the random number already exists, so try again.
                if (($e->errorInfo[1] ?? 0) !== 1062) {
                    throw $e;
                }
            }
        }
        throw new RuntimeException('Could not generate a unique tracking number.');
    }

    // ---------- READ (one) ----------

    // Ownership check lives in the SQL itself: the row is only found if it belongs to this client.
    public static function findForClient(int $shipmentId, int $clientId): ?array
    {
        $stmt = Database::connection()->prepare(
            self::DETAIL_SQL . ' WHERE s.shipment_id = :id AND s.client_id = :client_id LIMIT 1'
        );
        $stmt->execute(['id' => $shipmentId, 'client_id' => $clientId]);
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }

    public static function findByTrackingNoForClient(string $trackingNo, int $clientId): ?array
    {
        $stmt = Database::connection()->prepare(
            self::DETAIL_SQL . ' WHERE s.tracking_no = :no AND s.client_id = :client_id LIMIT 1'
        );
        $stmt->execute(['no' => $trackingNo, 'client_id' => $clientId]);
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }

    // Staff may open any shipment.
    public static function findById(int $shipmentId): ?array
    {
        $stmt = Database::connection()->prepare(self::DETAIL_SQL . ' WHERE s.shipment_id = :id LIMIT 1');
        $stmt->execute(['id' => $shipmentId]);
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }

    public static function findByTrackingNo(string $trackingNo): ?array
    {
        $stmt = Database::connection()->prepare(self::DETAIL_SQL . ' WHERE s.tracking_no = :no LIMIT 1');
        $stmt->execute(['no' => $trackingNo]);
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }

    // ---------- READ (lists for one client) ----------

    public static function countForClient(int $clientId): int
    {
        $stmt = Database::connection()->prepare('SELECT COUNT(*) FROM shipments WHERE client_id = :client_id');
        $stmt->execute(['client_id' => $clientId]);
        return (int) $stmt->fetchColumn();
    }

    // One page of a client's shipments, newest first.
    public static function listForClient(int $clientId, int $limit, int $offset): array
    {
        $stmt = Database::connection()->prepare(
            'SELECT s.shipment_id, s.tracking_no, s.origin, s.destination, s.status, s.created_at,
                    EXISTS (SELECT 1 FROM delivery_proofs p WHERE p.shipment_id = s.shipment_id) AS has_proof
             FROM shipments s
             WHERE s.client_id = :client_id
             ORDER BY s.created_at DESC, s.shipment_id DESC
             LIMIT :limit OFFSET :offset'
        );
        $stmt->bindValue(':client_id', $clientId, PDO::PARAM_INT);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);      // LIMIT needs real integers
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    // ['Pending' => 1, 'Delivered' => 2, ...] for the client dashboard cards.
    public static function statusCountsForClient(int $clientId): array
    {
        $stmt = Database::connection()->prepare(
            'SELECT status, COUNT(*) AS total FROM shipments WHERE client_id = :client_id GROUP BY status'
        );
        $stmt->execute(['client_id' => $clientId]);
        $counts = [];
        foreach ($stmt->fetchAll() as $row) {
            $counts[$row['status']] = (int) $row['total'];
        }
        return $counts;
    }

    // ---------- READ (staff: all shipments, with search and status filter) ----------

    // WHERE part shared by countAll() and searchAll(). Every value is bound, never pasted into the SQL.
    private static function filterClause(string $q, string $status): array
    {
        $where  = [];
        $params = [];

        if ($q !== '') {
            $like    = '%' . like_escape($q) . '%';
            $where[] = '(s.tracking_no LIKE :q1 OR s.origin LIKE :q2 OR s.destination LIKE :q3 OR c.company_name LIKE :q4)';
            foreach (['q1', 'q2', 'q3', 'q4'] as $name) {
                $params[$name] = $like;
            }
        }
        // The status must be one of the six allowed values, otherwise it is ignored
        if ($status !== '' && in_array($status, SHIPMENT_STATUSES, true)) {
            $where[]          = 's.status = :status';
            $params['status'] = $status;
        }
        return [$where ? ' WHERE ' . implode(' AND ', $where) : '', $params];
    }

    public static function countAll(string $q = '', string $status = ''): int
    {
        [$where, $params] = self::filterClause($q, $status);
        $stmt = Database::connection()->prepare(
            'SELECT COUNT(*) FROM shipments s JOIN clients c ON c.client_id = s.client_id' . $where
        );
        $stmt->execute($params);
        return (int) $stmt->fetchColumn();
    }

    public static function searchAll(string $q, string $status, int $limit, int $offset): array
    {
        [$where, $params] = self::filterClause($q, $status);
        $sql = 'SELECT s.shipment_id, s.tracking_no, s.origin, s.destination, s.status, s.created_at, c.company_name
                FROM shipments s
                JOIN clients c ON c.client_id = s.client_id' . $where . '
                ORDER BY s.created_at DESC, s.shipment_id DESC
                LIMIT :limit OFFSET :offset';
        $stmt = Database::connection()->prepare($sql);
        foreach ($params as $name => $value) {
            $stmt->bindValue(':' . $name, $value, PDO::PARAM_STR);
        }
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    // READ (CSV export): the same search and status filter as the list, without paging.
    // The caller passes a hard limit so one download can never read the whole table without bound.
    public static function exportAll(string $q, string $status, int $limit): array
    {
        [$where, $params] = self::filterClause($q, $status);
        $sql = 'SELECT s.tracking_no, c.company_name, s.origin, s.destination, s.status, s.created_at
                FROM shipments s
                JOIN clients c ON c.client_id = s.client_id' . $where . '
                ORDER BY s.created_at DESC, s.shipment_id DESC
                LIMIT :limit';
        $stmt = Database::connection()->prepare($sql);
        foreach ($params as $name => $value) {
            $stmt->bindValue(':' . $name, $value, PDO::PARAM_STR);
        }
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    // Counts per status for the whole company (staff dashboard).
    public static function statusCounts(): array
    {
        $rows   = Database::connection()->query('SELECT status, COUNT(*) AS total FROM shipments GROUP BY status')->fetchAll();
        $counts = [];
        foreach ($rows as $row) {
            $counts[$row['status']] = (int) $row['total'];
        }
        return $counts;
    }

    // ---------- UPDATE ----------

    // Staff may correct the client, origin and destination. The tracking number never changes,
    // and the history is not touched.
    public static function update(int $shipmentId, int $clientId, string $origin, string $destination): void
    {
        $stmt = Database::connection()->prepare(
            'UPDATE shipments SET client_id = :client_id, origin = :origin, destination = :destination
             WHERE shipment_id = :id'
        );
        $stmt->execute([
            'client_id'   => $clientId,
            'origin'      => $origin,
            'destination' => $destination,
            'id'          => $shipmentId,
        ]);
    }

    // ---------- DELETE ----------

    // Rule A8: only a shipment created by mistake may be deleted, meaning it is still Pending
    // and its only history row is the automatic first one. Returns the reason, or null if allowed.
    public static function deleteBlockedReason(int $shipmentId): ?string
    {
        $stmt = Database::connection()->prepare(
            'SELECT status, (SELECT COUNT(*) FROM shipment_updates WHERE shipment_id = :id) AS update_count
             FROM shipments WHERE shipment_id = :id2'
        );
        $stmt->execute(['id' => $shipmentId, 'id2' => $shipmentId]);
        $row = $stmt->fetch();

        if ($row === false) {
            return 'This shipment no longer exists.';
        }
        if ($row['status'] !== 'Pending' || (int) $row['update_count'] > 1) {
            return self::KEEP_MESSAGE;
        }
        return null;
    }

    // The foreign keys are ON DELETE RESTRICT, so this is the one deliberate place where
    // history is removed: the single automatic row of a mistaken shipment, inside a transaction.
    public static function delete(int $shipmentId): void
    {
        $pdo = Database::connection();
        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare('SELECT status FROM shipments WHERE shipment_id = :id FOR UPDATE');
            $stmt->execute(['id' => $shipmentId]);
            $status = $stmt->fetchColumn();

            $stmt = $pdo->prepare('SELECT COUNT(*) FROM shipment_updates WHERE shipment_id = :id');
            $stmt->execute(['id' => $shipmentId]);
            $updates = (int) $stmt->fetchColumn();

            if ($status === false) {
                throw new BusinessRuleException('This shipment no longer exists.');
            }
            if ($status !== 'Pending' || $updates > 1) {
                throw new BusinessRuleException(self::KEEP_MESSAGE);
            }

            $pdo->prepare('DELETE FROM shipment_updates WHERE shipment_id = :id')->execute(['id' => $shipmentId]);
            $pdo->prepare('DELETE FROM shipments WHERE shipment_id = :id')->execute(['id' => $shipmentId]);

            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }
}