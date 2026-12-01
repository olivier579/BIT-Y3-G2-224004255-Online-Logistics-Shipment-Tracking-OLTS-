<?php
declare(strict_types=1);

// Database access for the users table (and the combined registration).
final class User
{
    public static function findByEmail(string $email): ?array
    {
        $stmt = Database::connection()->prepare(
            'SELECT user_id, username, email, password_hash, role, profile_picture FROM users WHERE email = :email LIMIT 1'
        );
        $stmt->execute(['email' => $email]);
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }

    public static function findById(int $id): ?array
    {
        $stmt = Database::connection()->prepare(
            'SELECT user_id, username, email, role, profile_picture, created_at FROM users WHERE user_id = :id LIMIT 1'
        );
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }

    public static function emailExists(string $email): bool
    {
        $stmt = Database::connection()->prepare('SELECT 1 FROM users WHERE email = :email LIMIT 1');
        $stmt->execute(['email' => $email]);
        return $stmt->fetchColumn() !== false;
    }

    public static function usernameExists(string $username): bool
    {
        $stmt = Database::connection()->prepare('SELECT 1 FROM users WHERE username = :username LIMIT 1');
        $stmt->execute(['username' => $username]);
        return $stmt->fetchColumn() !== false;
    }

    public static function profilePicture(int $userId): ?string
    {
        $stmt = Database::connection()->prepare('SELECT profile_picture FROM users WHERE user_id = :id LIMIT 1');
        $stmt->execute(['id' => $userId]);
        $file = $stmt->fetchColumn();
        return is_string($file) && $file !== '' ? $file : null;
    }

    public static function setProfilePicture(int $userId, ?string $file): void
    {
        $stmt = Database::connection()->prepare('UPDATE users SET profile_picture = :file WHERE user_id = :id');
        $stmt->execute(['file' => $file, 'id' => $userId]);
    }

    // True when ANOTHER account already uses this email (the owner's own row is ignored).
    public static function emailTakenByOther(string $email, int $userId): bool
    {
        $stmt = Database::connection()->prepare(
            'SELECT 1 FROM users WHERE email = :email AND user_id <> :id LIMIT 1'
        );
        $stmt->execute(['email' => $email, 'id' => $userId]);
        return $stmt->fetchColumn() !== false;
    }

    // Check a typed password against the stored hash of this user.
    public static function passwordMatches(int $userId, string $password): bool
    {
        $stmt = Database::connection()->prepare('SELECT password_hash FROM users WHERE user_id = :id LIMIT 1');
        $stmt->execute(['id' => $userId]);
        $hash = $stmt->fetchColumn();
        return is_string($hash) && password_verify($password, $hash);
    }

    public static function setPassword(int $userId, string $password): void
    {
        $stmt = Database::connection()->prepare('UPDATE users SET password_hash = :hash WHERE user_id = :id');
        $stmt->execute(['hash' => password_hash($password, PASSWORD_DEFAULT), 'id' => $userId]);
    }

    // Create the login AND its client record together. Either both are saved or neither (transaction).
    // The role is written here as the fixed word 'client': it is never read from the request,
    // so nobody can register themselves as staff.
    public static function registerClient(array $data): int
    {
        $pdo = Database::connection();
        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare(
                "INSERT INTO users (username, email, password_hash, role)
                 VALUES (:username, :email, :hash, 'client')"
            );
            $stmt->execute([
                'username' => $data['username'],
                'email'    => $data['email'],
                'hash'     => password_hash($data['password'], PASSWORD_DEFAULT),
            ]);
            $userId = (int) $pdo->lastInsertId();

            Client::createForUser($pdo, $userId, $data);

            $pdo->commit();
            return $userId;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();   // undo the half-finished registration
            }
            throw $e;
        }
    }
}