<?php
declare(strict_types=1);

// Administrator-only actions: team accounts and full deletions.
// Every action checks the admin role first, and every change needs POST plus a CSRF token.
final class AdminController
{
    // ---------- Team accounts ----------

    private function renderUsers(array $errors = [], array $old = [], int $status = 200): void
    {
        View::render('admin/users', [
            'title'      => 'Team accounts',
            'accounts'   => TeamAccount::all(),
            'adminCount' => TeamAccount::adminCount(),
            'maxAdmins'  => TeamAccount::MAX_ADMINS,
            'errors'     => $errors,
            'old'        => $old,
            'meId'       => (int) Auth::id(),
        ], $status);
    }

    public function users(): void
    {
        Auth::requireAdmin();
        $this->renderUsers();
    }

    public function createUser(): void
    {
        Auth::requireAdmin();
        Csrf::requirePost();

        $v = new Validator($_POST);
        $v->required('username', 'Username')->length('username', 'Username', 3, 50)
          ->pattern('username', '/^[A-Za-z0-9_]+$/', 'Username may contain only letters, numbers and underscores.');
        $v->required('email', 'Email')->length('email', 'Email', 3, 120)->email('email');
        $v->inList('role', 'Role', TeamAccount::ROLES);
        $v->password('password');
        $v->required('password_confirm', 'Confirm password')
          ->matches('password_confirm', 'password', 'The two passwords do not match.');

        $username = $v->value('username');
        $email    = strtolower($v->value('email'));

        if (!$v->fails()) {
            if (User::usernameExists($username)) {
                $v->addError('username', 'That username is already taken.');
            }
            if (User::emailExists($email)) {
                $v->addError('email', 'An account with this email already exists.');
            }
        }

        if ($v->fails()) {
            $this->renderUsers($v->errors(), $_POST, 422);
            return;
        }

        try {
            TeamAccount::create($username, $email, (string) $_POST['password'], $v->value('role'));
        } catch (BusinessRuleException $e) {
            Flash::set('error', $e->getMessage());
            redirect('admin_users');
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {   // duplicate key: taken a moment ago
                $v->addError('email', 'That username or email was just taken. Please choose another.');
                $this->renderUsers($v->errors(), $_POST, 422);
                return;
            }
            throw $e;
        }

        Flash::set('success', 'Account "' . $username . '" was created as ' . $v->value('role') . '.');
        redirect('admin_users');
    }

    public function changeRole(): void
    {
        Auth::requireAdmin();
        Csrf::requirePost();

        $id   = Validator::positiveInt($_POST['id'] ?? null);
        $role = is_string($_POST['role'] ?? null) ? $_POST['role'] : '';

        if ($id === null || !in_array($role, TeamAccount::ROLES, true)) {
            abort(404, 'Account not found.');
        }
        if ($id === Auth::id()) {
            Flash::set('error', 'You cannot change your own role.');
            redirect('admin_users');
        }

        try {
            TeamAccount::changeRole($id, $role);
        } catch (BusinessRuleException $e) {
            Flash::set('error', $e->getMessage());
            redirect('admin_users');
        }

        Flash::set('success', 'The role was updated.');
        redirect('admin_users');
    }

    public function deleteUser(): void
    {
        Auth::requireAdmin();
        Csrf::requirePost();

        $id = Validator::positiveInt($_POST['id'] ?? null);
        if ($id === null) {
            abort(404, 'Account not found.');
        }

        try {
            $username = TeamAccount::delete($id, (int) Auth::id());
        } catch (BusinessRuleException $e) {
            Flash::set('error', $e->getMessage());
            redirect('admin_users');
        }

        Flash::set('success', 'Account "' . $username . '" was deleted.');
        redirect('admin_users');
    }

    // ---------- Full deletions ----------

    public function deleteClient(): void
    {
        Auth::requireAdmin();
        Csrf::requirePost();

        $id     = Validator::positiveInt($_POST['id'] ?? null);
        $client = $id === null ? null : Client::findById($id);
        if ($client === null) {
            abort(404, 'Client not found.');
        }

        // The administrator must type the company name: a deliberate act, not a misclick
        $typed = is_string($_POST['confirm_text'] ?? null) ? trim($_POST['confirm_text']) : '';
        if ($typed === '' || strcasecmp($typed, (string) $client['company_name']) !== 0) {
            Flash::set('error', 'Nothing was deleted. To confirm, type the company name exactly: ' . $client['company_name']);
            redirect('staff_client_show', ['id' => $id]);
        }

        try {
            $impact = AdminTools::deleteClientWithEverything($id);
        } catch (BusinessRuleException $e) {
            Flash::set('error', $e->getMessage());
            redirect('staff_clients');
        }

        Flash::set('success', sprintf(
            'Client "%s" was deleted together with %d shipment(s), %d history entr%s%s.',
            $client['company_name'],
            $impact['shipments'],
            $impact['updates'],
            $impact['updates'] === 1 ? 'y' : 'ies',
            $impact['has_login'] ? ' and its login account' : ''
        ));
        redirect('staff_clients');
    }

    public function deleteShipment(): void
    {
        Auth::requireAdmin();
        Csrf::requirePost();

        $id       = Validator::positiveInt($_POST['id'] ?? null);
        $shipment = $id === null ? null : Shipment::findById($id);
        if ($shipment === null) {
            abort(404, 'Shipment not found.');
        }

        $typed = is_string($_POST['confirm_text'] ?? null) ? trim($_POST['confirm_text']) : '';
        if ($typed === '' || strcasecmp($typed, (string) $shipment['tracking_no']) !== 0) {
            Flash::set('error', 'Nothing was deleted. To confirm, type the tracking number exactly: ' . $shipment['tracking_no']);
            redirect('shipment_show', ['id' => $id]);
        }

        try {
            $removed = AdminTools::deleteShipmentWithHistory($id);
        } catch (BusinessRuleException $e) {
            Flash::set('error', $e->getMessage());
            redirect('staff_shipments');
        }

        Flash::set('success', sprintf(
            'Shipment %s was deleted together with %d history entr%s.',
            $shipment['tracking_no'],
            $removed,
            $removed === 1 ? 'y' : 'ies'
        ));
        redirect('staff_shipments');
    }
}