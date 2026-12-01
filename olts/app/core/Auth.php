<?php
declare(strict_types=1);

// Everything about sessions, login state and role checks.
final class Auth
{
    public static function startSession(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }
        ini_set('session.use_strict_mode', '1');   // refuse session IDs the server did not create
        ini_set('session.use_only_cookies', '1');  // never accept the ID from the URL
        session_set_cookie_params([
            'lifetime' => 0,
            'path'     => '/',
            'secure'   => !empty($_SERVER['HTTPS']),
            'httponly' => true,       // JavaScript cannot read the cookie
            'samesite' => 'Lax',      // helps block cross-site requests
        ]);
        session_start();
    }

    // Call after the password has been verified.
    public static function login(array $user): void
    {
        session_regenerate_id(true);               // new ID after login prevents session fixation
        unset($_SESSION['csrf_token']);            // new session, new CSRF token
        $_SESSION['user_id']  = (int) $user['user_id'];
        $_SESSION['username'] = (string) $user['username'];
        $_SESSION['role']     = (string) $user['role'];
        $_SESSION['avatar']   = (isset($user['profile_picture']) && is_string($user['profile_picture'])) ? $user['profile_picture'] : null;
    }

    public static function logout(): void
    {
        $_SESSION = [];                            // remove all session data
        if (ini_get('session.use_cookies')) {      // expire the browser cookie
            $p = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
        }
        session_destroy();                         // remove the server-side session
    }

    public static function check(): bool
    {
        return isset($_SESSION['user_id'], $_SESSION['role']);
    }

    public static function id(): ?int
    {
        return self::check() ? (int) $_SESSION['user_id'] : null;
    }

    public static function role(): ?string
    {
        return self::check() ? (string) $_SESSION['role'] : null;
    }

    // File name of the logged-in user's profile picture (null = none).
    public static function avatar(): ?string
    {
        $a = $_SESSION['avatar'] ?? null;
        return (is_string($a) && $a !== '') ? $a : null;
    }

    public static function setAvatar(?string $file): void
    {
        $_SESSION['avatar'] = $file;
    }

    public static function username(): string
    {
        return (string) ($_SESSION['username'] ?? '');
    }

    // Only administrators.
    public static function isAdmin(): bool
    {
        return self::role() === 'admin';
    }

    // "Staff area" users: staff AND administrators (an administrator can do everything staff can).
    public static function isStaff(): bool
    {
        return in_array(self::role(), ['staff', 'admin'], true);
    }

    public static function isClient(): bool
    {
        return self::role() === 'client';
    }

    // Name of the dashboard page for the current role.
    public static function dashboardPage(): string
    {
        return self::isStaff() ? 'staff_dashboard' : 'client_dashboard';
    }

    // Protect a page: visitors are sent to the login form.
    public static function requireLogin(): void
    {
        if (!self::check()) {
            Flash::set('error', 'Please log in to continue.');
            redirect('login');
        }
    }

    // Protect a page for one role ('client', 'staff' or 'admin').
    // Logged-in users with the wrong role get a 403 page.
    public static function requireRole(string $role): void
    {
        self::requireLogin();

        $allowed = match ($role) {
            'admin'  => self::isAdmin(),
            'staff'  => self::isStaff(),     // includes administrators
            'client' => self::isClient(),
            default  => false,
        };

        if (!$allowed) {
            abort(403, 'You do not have permission to open this page.');
        }
    }

    public static function requireAdmin(): void
    {
        self::requireRole('admin');
    }

    // For login/register pages: logged-in users go straight to their dashboard.
    public static function redirectIfLoggedIn(): void
    {
        if (self::check()) {
            redirect(self::dashboardPage());
        }
    }
}