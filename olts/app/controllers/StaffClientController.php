<?php
declare(strict_types=1);

// Staff management of client records (full CRUD). Every action checks the staff role first.
// Administrators pass the staff check too (Auth::isStaff includes them).
final class StaffClientController
{
    // Same rules for create and edit.
    private function validate(array $input): Validator
    {
        $v = new Validator($input);
        $v->required('company_name', 'Company name')->length('company_name', 'Company name', 2, 120);
        $v->required('contact_name', 'Contact name')->length('contact_name', 'Contact name', 2, 100);
        $v->required('phone', 'Phone')
          ->pattern('phone', '/^[0-9+() -]{7,20}$/', 'Phone must be 7 to 20 characters: digits, spaces, + ( ) or -.');
        $v->required('email', 'Email')->length('email', 'Email', 3, 120)->email('email');
        return $v;
    }

    private function clientData(Validator $v): array
    {
        return [
            'company_name' => $v->value('company_name'),
            'contact_name' => $v->value('contact_name'),
            'phone'        => $v->value('phone'),
            'email'        => strtolower($v->value('email')),
        ];
    }

    // Load the client named in the URL/form or show a 404 page.
    private function loadClient(mixed $rawId): array
    {
        $id = Validator::positiveInt($rawId);
        $client = $id === null ? null : Client::findById($id);
        if ($client === null) {
            abort(404, 'Client not found.');
        }
        return $client;
    }

    // READ: list with search and pagination
    public function index(): void
    {
        Auth::requireRole('staff');

        $q = (isset($_GET['q']) && is_string($_GET['q'])) ? mb_substr(trim($_GET['q']), 0, 100) : '';

        $total   = Client::count($q);
        $pages   = max(1, (int) ceil($total / Client::PER_PAGE));
        $current = min(Validator::positiveInt($_GET['p'] ?? 1) ?? 1, $pages);

        View::render('staff/clients/index', [
            'title'   => 'Clients',
            'clients' => Client::search($q, Client::PER_PAGE, ($current - 1) * Client::PER_PAGE),
            'q'       => $q,
            'total'   => $total,
            'current' => $current,
            'pages'   => $pages,
        ]);
    }

    // READ: one client with their shipments
    public function show(): void
    {
        Auth::requireRole('staff');
        $client = $this->loadClient($_GET['id'] ?? null);
        $id     = (int) $client['client_id'];

        View::render('staff/clients/show', [
            'title'       => $client['company_name'],
            'client'      => $client,
            'shipments'   => Shipment::listForClient($id, 50, 0),
            'blockReason' => Client::deleteBlockedReason($id),                      // text or null (staff rules)
            'impact'      => Auth::isAdmin() ? AdminTools::clientImpact($id) : null, // numbers, administrators only
        ]);
    }

    // CREATE
    public function create(): void
    {
        Auth::requireRole('staff');

        $form = [
            'title'    => 'New client',
            'heading'  => 'New client',
            'action'   => url('staff_client_new'),
            'cancel'   => url('staff_clients'),
            'button'   => 'Create client',
            'errors'   => [],
            'old'      => [],
        ];

        if (!is_post()) {
            View::render('staff/clients/form', $form);
            return;
        }

        Csrf::requirePost();
        $v = $this->validate($_POST);

        if ($v->fails()) {
            View::render('staff/clients/form', ['errors' => $v->errors(), 'old' => $_POST] + $form, 422);
            return;
        }

        $id = Client::create($this->clientData($v));
        Flash::set('success', 'Client created.');
        redirect('staff_client_show', ['id' => $id]);
    }

    // UPDATE
    public function edit(): void
    {
        Auth::requireRole('staff');
        $client = $this->loadClient($_GET['id'] ?? null);
        $id     = (int) $client['client_id'];

        $form = [
            'title'    => 'Edit client',
            'heading'  => 'Edit client',
            'action'   => url('staff_client_edit', ['id' => $id]),
            'cancel'   => url('staff_client_show', ['id' => $id]),
            'button'   => 'Save changes',
            'errors'   => [],
            'old'      => $client,   // the form starts filled with the saved values
        ];

        if (!is_post()) {
            View::render('staff/clients/form', $form);
            return;
        }

        Csrf::requirePost();
        $v = $this->validate($_POST);

        if ($v->fails()) {
            View::render('staff/clients/form', ['errors' => $v->errors(), 'old' => $_POST] + $form, 422);
            return;
        }

        Client::update($id, $this->clientData($v));
        Flash::set('success', 'Client updated.');
        redirect('staff_client_show', ['id' => $id]);
    }

    // DELETE (staff rules): POST only. A client with shipments or a login is refused.
    // Administrators use AdminController::deleteClient for the full deletion.
    public function delete(): void
    {
        Auth::requireRole('staff');
        Csrf::requirePost();

        $client = $this->loadClient($_POST['id'] ?? null);
        $id     = (int) $client['client_id'];

        $reason = Client::deleteBlockedReason($id);
        if ($reason !== null) {
            Flash::set('error', $reason);
            redirect('staff_client_show', ['id' => $id]);
        }

        try {
            Client::delete($id);
        } catch (PDOException $e) {
            // Foreign key refused the delete (for example a shipment was added a moment ago)
            error_log('Client delete refused: ' . $e->getMessage());
            Flash::set('error', 'This client could not be deleted because other records depend on it.');
            redirect('staff_client_show', ['id' => $id]);
        }

        Flash::set('success', 'Client "' . $client['company_name'] . '" was deleted.');
        redirect('staff_clients');
    }
}