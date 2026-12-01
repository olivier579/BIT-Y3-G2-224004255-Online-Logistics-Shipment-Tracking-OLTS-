<?php
declare(strict_types=1);

// A logged-in client edits her own personal details and password.
// The client record is found from the session (never from the URL), so nobody can edit another client.
final class ProfileController
{
    private function loadOwn(): array
    {
        $client = Client::findByUserId((int) Auth::id());
        $user   = User::findById((int) Auth::id());
        if ($client === null || $user === null) {
            abort(403, 'Your account is not linked to a client profile. Please contact our staff.');
        }
        return [$client, $user];
    }

    private function show(array $user, array $old, array $errors = [], array $pwErrors = [], int $status = 200): void
    {
        View::render('client/profile', [
            'title'    => 'My profile',
            'username' => $user['username'],
            'avatar'   => Auth::avatar(),
            'old'      => $old,
            'errors'   => $errors,
            'pwErrors' => $pwErrors,
        ], $status);
    }

    // Staff and administrators: a small account page (details + profile picture).
    public function account(): void
    {
        Auth::requireRole('staff');
        $user = User::findById((int) Auth::id());
        if ($user === null) {
            abort(403, 'Your account could not be found.');
        }
        Auth::setAvatar(is_string($user['profile_picture'] ?? null) ? $user['profile_picture'] : null);

        View::render('account/profile', [
            'title'    => 'My account',
            'user'     => $user,
            'username' => $user['username'],
            'avatar'   => Auth::avatar(),
        ]);
    }

    // READ + UPDATE the personal details
    public function edit(): void
    {
        Auth::requireRole('client');
        [$client, $user] = $this->loadOwn();

        if (!is_post()) {
            $this->show($user, [
                'company_name' => $client['company_name'],
                'contact_name' => $client['contact_name'],
                'phone'        => $client['phone'],
                'email'        => $user['email'],   // the login email is the one shown
            ]);
            return;
        }

        Csrf::requirePost();

        $v = new Validator($_POST);
        $v->required('company_name', 'Company name')->length('company_name', 'Company name', 2, 120);
        $v->required('contact_name', 'Contact name')->length('contact_name', 'Contact name', 2, 100);
        $v->required('phone', 'Phone')
          ->pattern('phone', '/^[0-9+() -]{7,20}$/', 'Phone must be 7 to 20 characters: digits, spaces, + ( ) or -.');
        $v->required('email', 'Email')->length('email', 'Email', 3, 120)->email('email');

        $email = strtolower($v->value('email'));

        // The email is also the login name. Changing it needs the current password, so a person
        // who finds an open session cannot take over the account.
        if (!$v->fails() && strcasecmp($email, (string) $user['email']) !== 0) {
            if (User::emailTakenByOther($email, (int) $user['user_id'])) {
                $v->addError('email', 'An account with this email already exists.');
            } else {
                $current = is_string($_POST['current_password'] ?? null) ? $_POST['current_password'] : '';
                if ($current === '') {
                    $v->addError('current_password', 'Enter your current password to change your email.');
                } elseif (!User::passwordMatches((int) $user['user_id'], $current)) {
                    $v->addError('current_password', 'Current password is incorrect.');
                }
            }
        }

        if ($v->fails()) {
            $this->show($user, $_POST, $v->errors(), [], 422);
            return;
        }

        try {
            Client::updateOwnProfile((int) $user['user_id'], [
                'company_name' => $v->value('company_name'),
                'contact_name' => $v->value('contact_name'),
                'phone'        => $v->value('phone'),
                'email'        => $email,
            ]);
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {   // someone took this email a moment ago
                $v->addError('email', 'An account with this email already exists.');
                $this->show($user, $_POST, $v->errors(), [], 422);
                return;
            }
            throw $e;
        }

        Flash::set('success', 'Your details were updated.');
        redirect('client_profile');
    }

    // UPDATE the password (POST only; the form is on the profile page)
    public function changePassword(): void
    {
        Auth::requireRole('client');
        if (!is_post()) {
            redirect('client_profile');
        }
        Csrf::requirePost();
        [$client, $user] = $this->loadOwn();

        $old = [
            'company_name' => $client['company_name'],
            'contact_name' => $client['contact_name'],
            'phone'        => $client['phone'],
            'email'        => $user['email'],
        ];

        $oldPw = is_string($_POST['old_password'] ?? null) ? $_POST['old_password'] : '';
        $newPw = is_string($_POST['new_password'] ?? null) ? $_POST['new_password'] : '';

        $v = new Validator($_POST);
        $v->required('old_password', 'Current password');
        $v->password('new_password', 'New password');
        $v->required('new_password_confirm', 'Confirm new password')
          ->matches('new_password_confirm', 'new_password', 'The two passwords do not match.');

        if (!$v->fails() && !User::passwordMatches((int) $user['user_id'], $oldPw)) {
            $v->addError('old_password', 'Current password is incorrect.');
        }
        if (!$v->fails() && $newPw === $oldPw) {
            $v->addError('new_password', 'The new password must be different from the current one.');
        }

        if ($v->fails()) {
            $this->show($user, $old, [], $v->errors(), 422);
            return;
        }

        User::setPassword((int) $user['user_id'], $newPw);
        Auth::login($user);   // new session id after a password change
        Flash::set('success', 'Your password was changed.');
        redirect('client_profile');
    }
}
