<?php
declare(strict_types=1);

// Database access for the clients table: full CRUD for staff, plus the lookup used by client users.
final class Client
{
    public const PER_PAGE = 20;

    // ---------- Used at registration and by logged-in clients ----------

    // Used inside the registration transaction, so it receives the same PDO connection.
    public static function createForUser(PDO $pdo, int $userId, array $data): int
    {
        $stmt = $pdo->prepare(
            'INSERT INTO clients (user_id, company_name, contact_name, phone, email)
             VALUES (:user_id, :company, :contact, :phone, :email)'
        );
        $stmt->execute([
            'user_id' => $userId,
            'company' => $data['company_name'],
            'contact' => $data['contact_name'],
            'phone'   => $data['phone'],
            'email'   => $data['email'],
        ]);
        return (int) $pdo->lastInsertId();
    }

    // The client record that belongs to a logged-in user (found from the session, never from the URL).
    public static function findByUserId(int $userId): ?array
    {
        $stmt = Database::connection()->prepare(
            'SELECT client_id, company_name, contact_name, phone, email FROM clients WHERE user_id = :uid LIMIT 1'
        );
        $stmt->execute(['uid' => $userId]);
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }

    // A logged-in client edits her own details. The login email (users) and the contact email
    // (clients) are saved together, so both tables always agree. Both succeed or neither does.
    public static function updateOwnProfile(int $userId, array $data): void
    {
        $pdo = Database::connection();
        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare(
                'UPDATE clients
                 SET company_name = :company, contact_name = :contact, phone = :phone, email = :email
                 WHERE user_id = :uid'
            );
            $stmt->execute([
                'company' => $data['company_name'],
                'contact' => $data['contact_name'],
                'phone'   => $data['phone'],
                'email'   => $data['email'],
                'uid'     => $userId,
            ]);

            $stmt = $pdo->prepare('UPDATE users SET email = :email WHERE user_id = :uid');
            $stmt->execute(['email' => $data['email'], 'uid' => $userId]);

            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    // ---------- Staff: CRUD ----------

    // WHERE part shared by search() and count(). Every value is bound, never pasted into the SQL.
    private static function searchClause(string $q): array
    {
        if ($q === '') {
            return ['', []];
        }
        $like = '%' . like_escape($q) . '%';
        return [
            ' WHERE (c.company_name LIKE :q1 OR c.contact_name LIKE :q2 OR c.email LIKE :q3)',
            ['q1' => $like, 'q2' => $like, 'q3' => $like],
        ];
    }

    public static function count(string $q = ''): int
    {
        [$where, $params] = self::searchClause($q);
        $stmt = Database::connection()->prepare('SELECT COUNT(*) FROM clients c' . $where);
        $stmt->execute($params);
        return (int) $stmt->fetchColumn();
    }

    // READ (list): one page of clients, with their shipment count and whether they have a login.
    public static function search(string $q, int $limit, int $offset): array
    {
        [$where, $params] = self::searchClause($q);
        $sql = 'SELECT c.client_id, c.company_name, c.contact_name, c.phone, c.email,
                       (c.user_id IS NOT NULL) AS has_login,
                       (SELECT COUNT(*) FROM shipments s WHERE s.client_id = c.client_id) AS shipment_count
                FROM clients c' . $where . '
                ORDER BY c.company_name ASC, c.client_id ASC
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

    // READ (one)
    public static function findById(int $clientId): ?array
    {
        $stmt = Database::connection()->prepare(
            'SELECT client_id, user_id, company_name, contact_name, phone, email
             FROM clients WHERE client_id = :id LIMIT 1'
        );
        $stmt->execute(['id' => $clientId]);
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }

    // All clients (id + company) for the drop-down list in the staff shipment form.
    public static function allForSelect(): array
    {
        return Database::connection()
            ->query('SELECT client_id, company_name FROM clients ORDER BY company_name ASC')
            ->fetchAll();
    }

    // CREATE: a walk-in client created by staff has no login (user_id stays NULL).
    public static function create(array $data): int
    {
        $pdo  = Database::connection();
        $stmt = $pdo->prepare(
            'INSERT INTO clients (user_id, company_name, contact_name, phone, email)
             VALUES (NULL, :company, :contact, :phone, :email)'
        );
        $stmt->execute([
            'company' => $data['company_name'],
            'contact' => $data['contact_name'],
            'phone'   => $data['phone'],
            'email'   => $data['email'],
        ]);
        return (int) $pdo->lastInsertId();
    }

    // UPDATE
    public static function update(int $clientId, array $data): void
    {
        $stmt = Database::connection()->prepare(
            'UPDATE clients
             SET company_name = :company, contact_name = :contact, phone = :phone, email = :email
             WHERE client_id = :id'
        );
        $stmt->execute([
            'company' => $data['company_name'],
            'contact' => $data['contact_name'],
            'phone'   => $data['phone'],
            'email'   => $data['email'],
            'id'      => $clientId,
        ]);
    }

    // Why a client may NOT be deleted (null = deletion is allowed). See SRS assumption A9.
    public static function deleteBlockedReason(int $clientId): ?string
    {
        $stmt = Database::connection()->prepare(
            'SELECT (SELECT COUNT(*) FROM shipments WHERE client_id = :id) AS shipment_count,
                    (user_id IS NOT NULL) AS has_login
             FROM clients WHERE client_id = :id2'
        );
        $stmt->execute(['id' => $clientId, 'id2' => $clientId]);
        $row = $stmt->fetch();

        if ($row === false) {
            return 'This client no longer exists.';
        }
        if ((int) $row['shipment_count'] > 0) {
            return 'This client has ' . (int) $row['shipment_count']
                 . ' shipment(s). Shipment history must be kept, so the client cannot be deleted.';
        }
        if ((int) $row['has_login'] === 1) {
            return 'This client has a login account, so the record cannot be deleted.';
        }
        return null;
    }

    // DELETE. The foreign keys (ON DELETE RESTRICT) would also refuse if the checks above were skipped.
    public static function delete(int $clientId): void
    {
        $stmt = Database::connection()->prepare('DELETE FROM clients WHERE client_id = :id');
        $stmt->execute(['id' => $clientId]);
    }
}