<?php
declare(strict_types=1);

// CSRF protection: every state-changing form carries a secret token that only our own pages know.
final class Csrf
{
    // Create the token once per session (32 random bytes written as hex).
    public static function token(): string
    {
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }

    // Hidden input to place inside every POST form.
    public static function field(): string
    {
        return '<input type="hidden" name="csrf_token" value="' . e(self::token()) . '">';
    }

    // Compare tokens in constant time (hash_equals) so timing cannot leak the value.
    public static function verify(?string $submitted): bool
    {
        return is_string($submitted)
            && !empty($_SESSION['csrf_token'])
            && hash_equals($_SESSION['csrf_token'], $submitted);
    }

    // Call at the top of every action that changes data.
    public static function requirePost(): void
    {
        if (!is_post()) {
            abort(405, 'This action must be sent with a form.');
        }
        $submitted = $_POST['csrf_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null);
        if (!self::verify(is_string($submitted) ? $submitted : null)) {
            abort(403, 'Security check failed. Please go back, refresh the page and try again.');
        }
    }
}
