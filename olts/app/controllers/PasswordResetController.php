<?php
declare(strict_types=1);

// "Forgot password": ask for a link, then choose a new password through that link.
final class PasswordResetController
{
    // The same answer is given whether or not the email exists, so nobody can use
    // this form to find out which emails are registered.
    private const GENERIC_MESSAGE =
        'If an account with that email exists, a password reset link has been created. It works once and expires in 30 minutes.';

    // Step 1: the user asks for a link
    public function forgot(): void
    {
        Auth::redirectIfLoggedIn();

        if (!is_post()) {
            $devLink = $_SESSION['dev_reset_link'] ?? null;      // shown once, only in development mode
            unset($_SESSION['dev_reset_link']);
            View::render('pages/forgot_password', [
                'title'   => 'Forgot your password?',
                'errors'  => [],
                'old'     => [],
                'devLink' => is_string($devLink) ? $devLink : null,
            ]);
            return;
        }

        Csrf::requirePost();

        $v = new Validator($_POST);
        $v->required('email', 'Email')->length('email', 'Email', 3, 120)->email('email');

        if ($v->fails()) {
            View::render('pages/forgot_password', [
                'title' => 'Forgot your password?', 'errors' => $v->errors(), 'old' => $_POST, 'devLink' => null,
            ], 422);
            return;
        }

        $user = User::findByEmail(strtolower($v->value('email')));

        if ($user !== null && !PasswordReset::recentlyRequested((int) $user['user_id'])) {
            $token = PasswordReset::createFor((int) $user['user_id']);
            $link  = $this->absoluteUrl('reset_password', ['token' => $token]);

            $this->sendEmail($user['email'], $user['username'], $link);

            if (!empty(config('app')['show_reset_link'])) {      // development only (see config.php)
                $_SESSION['dev_reset_link'] = $link;
            }
        }

        Flash::set('success', self::GENERIC_MESSAGE);
        redirect('forgot_password');
    }

    // Step 2: the user opens the link and chooses a new password
    public function reset(): void
    {
        Auth::redirectIfLoggedIn();

        $token = is_post() ? ($_POST['token'] ?? '') : ($_GET['token'] ?? '');
        $token = is_string($token) ? $token : '';

        // The token must look right (64 hex characters) AND exist, be unused and not expired
        $row = preg_match('/^[a-f0-9]{64}$/', $token) ? PasswordReset::findValid($token) : null;
        if ($row === null) {
            View::render('auth/reset_invalid', ['title' => 'Link not valid'], 400);
            return;
        }

        $form = ['title' => 'Choose a new password', 'token' => $token, 'errors' => [], 'old' => []];

        if (!is_post()) {
            View::render('auth/reset_password', $form);
            return;
        }

        Csrf::requirePost();

        $v = new Validator($_POST);
        $v->password('password', 'New password');
        $v->required('password_confirm', 'Confirm password')
          ->matches('password_confirm', 'password', 'The two passwords do not match.');

        if ($v->fails()) {
            View::render('auth/reset_password', ['errors' => $v->errors()] + $form, 422);
            return;
        }

        try {
            PasswordReset::complete((int) $row['reset_id'], (int) $row['user_id'], (string) $_POST['password']);
        } catch (BusinessRuleException $e) {
            View::render('auth/reset_invalid', ['title' => 'Link not valid'], 400);
            return;
        }

        Flash::set('success', 'Your password has been changed. Please log in with your new password.');
        redirect('login');
    }

    // Full web address for the link inside the email
    private function absoluteUrl(string $page, array $params): string
    {
        $base = (string) (config('app')['base_url'] ?? '');
        if ($base === '') {
            $https = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
            $host  = (string) ($_SERVER['HTTP_HOST'] ?? 'localhost');
            // Accept only a plain host name, so a forged Host header cannot put another site into the link
            if (!preg_match('/^[A-Za-z0-9.-]+(:\d{1,5})?$/', $host)) {
                $host = 'localhost';
            }
            $dir  = rtrim(str_replace('\\', '/', dirname((string) ($_SERVER['SCRIPT_NAME'] ?? '/'))), '/');
            $base = ($https ? 'https' : 'http') . '://' . $host . $dir;
        }
        return rtrim($base, '/') . '/' . url($page, $params);
    }

    private function sendEmail(string $to, string $username, string $link): bool
    {
        $from    = (string) (config('app')['mail_from'] ?? 'no-reply@olts.test');
        $subject = 'Reset your OLTS password';
        $body    = "Hello " . $username . ",\r\n\r\n"
                 . "Use this link to choose a new password. It works once and expires in 30 minutes:\r\n"
                 . $link . "\r\n\r\n"
                 . "If you did not ask for this, you can ignore this email. Your password stays the same.\r\n";
        $headers = 'From: OLTS <' . $from . ">\r\nContent-Type: text/plain; charset=UTF-8";

        $sent = @mail($to, $subject, $body, $headers);   // XAMPP usually has no mail server, so this can fail
        if (!$sent) {
            error_log('Password reset email was not sent (mail is not configured on this server).');
        }
        return $sent;
    }
}