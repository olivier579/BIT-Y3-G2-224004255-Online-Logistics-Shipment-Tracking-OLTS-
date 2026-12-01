<?php
declare(strict_types=1);

// One-time password reset links. Only a SHA-256 hash of the token is stored,
// so a copy of the database cannot be used to reset anyone's password.
final class PasswordReset
{
    public const LIFETIME_MINUTES  = 30;
    public const COOLDOWN_SECONDS  = 60;

    // Stops someone from flooding one account with reset requests.
    public static function recentlyRequested(int $userId): bool
    {
        $stmt = Database::connection()->prepare(
            'SELECT 1 FROM password_resets
             WHERE user_id = :id AND created_at > (NOW() - INTERVAL ' . self::COOLDOWN_SECONDS . ' SECOND)
             LIMIT 1'
        );
        $stmt->execute(['id' => $userId]);
        return $stmt->fetchColumn() !== false;
    }

    // Create a fresh token for a user (older links of that user stop working). Returns the raw token.
    public static function createFor(int $userId): string
    {
        $token = bin2hex(random_bytes(32));          // 64 random hex characters

        $pdo = Database::connection();
        $pdo->beginTransaction();
        try {
            $pdo->prepare('DELETE FROM password_resets WHERE user_id = :id')->execute(['id' => $userId]);

            $stmt = $pdo->prepare(
                'INSERT INTO password_resets (user_id, token_hash, expires_at)
                 VALUES (:id, :hash, NOW() + INTERVAL ' . self::LIFETIME_MINUTES . ' MINUTE)'
            );
            $stmt->execute(['id' => $userId, 'hash' => hash('sha256', $token)]);

            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
        return $token;
    }

    // A token is valid when it exists, has not been used and has not expired.
    public static function findValid(string $token): ?array
    {
        $stmt = Database::connection()->prepare(
            'SELECT reset_id, user_id FROM password_resets
             WHERE token_hash = :hash AND used_at IS NULL AND expires_at > NOW()
             LIMIT 1'
        );
        $stmt->execute(['hash' => hash('sha256', $token)]);
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }

    // Mark the link as used AND save the new password, as one transaction.
    public static function complete(int $resetId, int $userId, string $newPassword): void
    {
        $pdo = Database::connection();
        $pdo->beginTransaction();
        try {
            // The "used_at IS NULL" condition means two clicks at the same moment cannot both succeed
            $stmt = $pdo->prepare(
                'UPDATE password_resets SET used_at = NOW()
                 WHERE reset_id = :id AND used_at IS NULL AND expires_at > NOW()'
            );
            $stmt->execute(['id' => $resetId]);
            if ($stmt->rowCount() !== 1) {
                throw new BusinessRuleException('This reset link is no longer valid.');
            }

            $pdo->prepare('UPDATE users SET password_hash = :hash WHERE user_id = :uid')
                ->execute(['hash' => password_hash($newPassword, PASSWORD_DEFAULT), 'uid' => $userId]);

            // Remove any other links of this user
            $pdo->prepare('DELETE FROM password_resets WHERE user_id = :uid AND reset_id <> :id')
                ->execute(['uid' => $userId, 'id' => $resetId]);

            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }
}