<?php
declare(strict_types=1);

// Database access for shipment_updates. Rows are only ever inserted and read, never changed.
final class ShipmentUpdate
{
    // Full history of one shipment, oldest first (chronological order).
    public static function historyFor(int $shipmentId): array
    {
        $stmt = Database::connection()->prepare(
            'SELECT update_id, status, location, updated_at
             FROM shipment_updates
             WHERE shipment_id = :id
             ORDER BY updated_at ASC, update_id ASC'
        );
        $stmt->execute(['id' => $shipmentId]);
        return $stmt->fetchAll();
    }

    // Used inside a transaction, so it receives the PDO connection of the caller.
    public static function insert(PDO $pdo, int $shipmentId, string $status, string $location, ?int $userId): void
    {
        // Second line of defence: the controller validates too, and the ENUM column checks as well.
        if (!in_array($status, SHIPMENT_STATUSES, true)) {
            throw new InvalidArgumentException('Invalid shipment status.');
        }
        $stmt = $pdo->prepare(
            'INSERT INTO shipment_updates (shipment_id, status, location, updated_by)
             VALUES (:shipment_id, :status, :location, :user_id)'
        );
        $stmt->execute([
            'shipment_id' => $shipmentId,
            'status'      => $status,
            'location'    => $location,
            'user_id'     => $userId,
        ]);
    }

    // Add a new history row AND refresh the shipment's current status, as ONE transaction:
    // either both happen or neither does. Earlier updates are never touched.
    public static function add(int $shipmentId, string $status, string $location, ?int $userId): void
    {
        $pdo = Database::connection();
        $pdo->beginTransaction();
        try {
            // FOR UPDATE locks this shipment row so two staff members cannot update it at the same moment
            $stmt = $pdo->prepare('SELECT status FROM shipments WHERE shipment_id = :id FOR UPDATE');
            $stmt->execute(['id' => $shipmentId]);
            $current = $stmt->fetchColumn();

            if ($current === false) {
                throw new BusinessRuleException('This shipment no longer exists.');
            }
            if ($current === 'Delivered') {
                throw new BusinessRuleException('This shipment is already delivered, so no more updates can be added.');
            }

            self::insert($pdo, $shipmentId, $status, $location, $userId);

            $stmt = $pdo->prepare('UPDATE shipments SET status = :status WHERE shipment_id = :id');
            $stmt->execute(['status' => $status, 'id' => $shipmentId]);

            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }
}