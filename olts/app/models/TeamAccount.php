<?php
declare(strict_types=1);

// Staff and administrator accounts. Used only by administrators.
final class TeamAccount
{
    public const MAX_ADMINS = 5;
    public const ROLES      = ['staff', 'admin'];

    public static function all(): array
    {
        return Database::connection()->query(
            "SELECT user_id, username, email, role, created_at
             FROM users
             WHERE role IN ('staff', 'admin')
             ORDER BY (role = 'admin') DESC, username ASC"
        )->fetchAll();
    }

    public static function adminCount(): int
    {
        return (int) Database::connection()->query("SELECT COUNT(*) FROM users WHERE role = 'admin'")->fetchColumn();
    }

    // Counts the administrators with a lock, so two requests at the same moment cannot both pass the limit.
    private static function assertRoomForAnotherAdmin(PDO $pdo): void
    {
        $count = (int) $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'admin' FOR UPDATE")->fetchColumn();
        if ($count >= self::MAX_ADMINS) {
            throw new BusinessRuleException('The system already has the maximum of ' . self::MAX_ADMINS . ' administrators.');
        }
    }

    public static function create(string $username, string $email, string $password, string $role): int
    {
        if (!in_array($role, self::ROLES, true)) {
            throw new InvalidArgumentException('Invalid role.');
        }

        $pdo = Database::connection();
        $pdo->beginTransaction();
        try {
            if ($role === 'admin') {
                self::assertRoomForAnotherAdmin($pdo);
            }
            $stmt = $pdo->prepare(
                'INSERT INTO users (username, email, password_hash, role)
                 VALUES (:username, :email, :hash, :role)'
            );
            $stmt->execute([
                'username' => $username,
                'email'    => $email,
                'hash'     => password_hash($password, PASSWORD_DEFAULT),
                'role'     => $role,
            ]);
            $id = (int) $pdo->lastInsertId();
            $pdo->commit();
            return $id;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    public static function changeRole(int $userId, string $newRole): void
    {
        if (!in_array($newRole, self::ROLES, true)) {
            throw new InvalidArgumentException('Invalid role.');
        }

        $pdo = Database::connection();
        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare("SELECT role FROM users WHERE user_id = :id AND role IN ('staff', 'admin') FOR UPDATE");
            $stmt->execute(['id' => $userId]);
            $current = $stmt->fetchColumn();

            if ($current === false) {
                throw new BusinessRuleException('This account was not found.');
            }
            if ($current !== $newRole) {
                if ($newRole === 'admin') {
                    self::assertRoomForAnotherAdmin($pdo);
                }
                if ($current === 'admin') {
                    $admins = (int) $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'admin' FOR UPDATE")->fetchColumn();
                    if ($admins <= 1) {
                        throw new BusinessRuleException('You cannot remove the last administrator.');
                    }
                }
                $pdo->prepare('UPDATE users SET role = :role WHERE user_id = :id')
                    ->execute(['role' => $newRole, 'id' => $userId]);
            }
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    // Returns the username of the deleted account.
    public static function delete(int $userId, int $actingUserId): string
    {
        if ($userId === $actingUserId) {
            throw new BusinessRuleException('You cannot delete your own account.');
        }

        $pdo = Database::connection();
        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare("SELECT username, role FROM users WHERE user_id = :id AND role IN ('staff', 'admin') FOR UPDATE");
            $stmt->execute(['id' => $userId]);
            $account = $stmt->fetch();

            if ($account === false) {
                throw new BusinessRuleException('This account was not found.');
            }
            if ($account['role'] === 'admin') {
                $admins = (int) $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'admin' FOR UPDATE")->fetchColumn();
                if ($admins <= 1) {
                    throw new BusinessRuleException('You cannot delete the last administrator.');
                }
            }
            // History rows keep existing: created_by / updated_by become empty (ON DELETE SET NULL)
            $pdo->prepare('DELETE FROM users WHERE user_id = :id')->execute(['id' => $userId]);

            $pdo->commit();
            return (string) $account['username'];
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }
}