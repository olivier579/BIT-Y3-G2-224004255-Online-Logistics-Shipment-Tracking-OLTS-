<?php
declare(strict_types=1);

// Registration, login and logout.
final class AuthController
{
    // A valid bcrypt hash used when the email does not exist, so a wrong email and a wrong
    // password take about the same time (stops attackers learning which emails are registered).
    private const DUMMY_HASH = '$2y$12$3853UqGwJm7qg6uiKek46eoNgem.Mx7mCHzl./nDFaCSTjEGTc7IW';

    public function register(): void
    {
        Auth::redirectIfLoggedIn();

        if (!is_post()) {
            View::render('auth/register', ['title' => 'Create an account', 'errors' => [], 'old' => []]);
            return;
        }

        Csrf::requirePost();

        // 1. Validate on the server (the browser checks are only a convenience)
        $v = new Validator($_POST);
        $v->required('username', 'Username')->length('username', 'Username', 3, 50)
          ->pattern('username', '/^[A-Za-z0-9_]+$/', 'Username may contain only letters, numbers and underscores.');
        $v->required('email', 'Email')->length('email', 'Email', 3, 120)->email('email');
        $v->required('company_name', 'Company name')->length('company_name', 'Company name', 2, 120);
        $v->required('contact_name', 'Contact name')->length('contact_name', 'Contact name', 2, 100);
        $v->required('phone', 'Phone')
          ->pattern('phone', '/^[0-9+() -]{7,20}$/', 'Phone must be 7 to 20 characters: digits, spaces, + ( ) or -.');
        $v->password('password');
        $v->required('password_confirm', 'Confirm password')
          ->matches('password_confirm', 'password', 'The two passwords do not match.');

        $username = $v->value('username');
        $email    = strtolower($v->value('email'));

        // 2. Friendly duplicate messages (the UNIQUE keys in the database are the real guarantee)
        if (!$v->fails()) {
            if (User::usernameExists($username)) {
                $v->addError('username', 'That username is already taken.');
            }
            if (User::emailExists($email)) {
                $v->addError('email', 'An account with this email already exists.');
            }
        }

        if ($v->fails()) {
            View::render('auth/register', ['title' => 'Create an account', 'errors' => $v->errors(), 'old' => $_POST], 422);
            return;
        }

        // 3. Save user + client in one transaction
        try {
            $userId = User::registerClient([
                'username'     => $username,
                'email'        => $email,
                'password'     => (string) $_POST['password'],
                'company_name' => $v->value('company_name'),
                'contact_name' => $v->value('contact_name'),
                'phone'        => $v->value('phone'),
            ]);
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {   // duplicate key: someone registered the same name a moment ago
                $v->addError('email', 'That username or email was just taken. Please choose another.');
                View::render('auth/register', ['title' => 'Create an account', 'errors' => $v->errors(), 'old' => $_POST], 422);
                return;
            }
            throw $e;   // anything else is handled by the front controller (safe 500 page)
        }

        // 4. Log the new client in
        Auth::login(User::findById($userId));
        Flash::set('success', 'Welcome to OLTS, ' . $v->value('company_name') . '! Your account is ready.');
        redirect('client_dashboard');
    }

    public function login(): void
    {
        Auth::redirectIfLoggedIn();

        if (!is_post()) {
            View::render('auth/login', ['title' => 'Log in', 'errors' => [], 'old' => [], 'formError' => '']);
            return;
        }

        Csrf::requirePost();

        $v = new Validator($_POST);
        $v->required('email', 'Email')->email('email');
        $v->required('password', 'Password');

        if ($v->fails()) {
            View::render('auth/login', ['title' => 'Log in', 'errors' => $v->errors(), 'old' => $_POST, 'formError' => ''], 422);
            return;
        }

        $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
        $user     = User::findByEmail(strtolower($v->value('email')));
        $hash     = $user['password_hash'] ?? self::DUMMY_HASH;

        // password_verify() compares the typed password with the stored hash
        if ($user === null || !password_verify($password, $hash)) {
            View::render('auth/login', [
                'title'     => 'Log in',
                'errors'    => [],
                'old'       => $_POST,
                'formError' => 'Incorrect email or password.',   // same message for both cases
            ], 401);
            return;
        }

        Auth::login($user);  
        Flash::set('success', 'Welcome back, ' . $user['username'] . '.');
        redirect(Auth::dashboardPage());
    }

    public function logout(): void
    {
        Csrf::requirePost();            
        Auth::logout();                 
        Auth::startSession();           
        Flash::set('success', 'You have been logged out.');
        redirect('home');
    }
}