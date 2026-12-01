<?php
declare(strict_types=1);

// Staff management of shipments: list, create, edit, delete and add status updates.
// Every action checks the staff role first. Actions that change data accept POST only.
final class StaffShipmentController
{
    // Same rules for create and edit.
    private function validate(array $input): Validator
    {
        $v = new Validator($input);
        $v->required('origin', 'Origin')->length('origin', 'Origin', 2, 120);
        $v->required('destination', 'Destination')->length('destination', 'Destination', 2, 120);

        $clientId = Validator::positiveInt($input['client_id'] ?? null);
        if ($clientId === null || Client::findById($clientId) === null) {
            $v->addError('client_id', 'Please choose a client from the list.');
        }
        if (!$v->fails() && strcasecmp($v->value('origin'), $v->value('destination')) === 0) {
            $v->addError('destination', 'Destination must be different from the origin.');
        }
        return $v;
    }

    private function loadShipment(mixed $rawId): array
    {
        $id       = Validator::positiveInt($rawId);
        $shipment = $id === null ? null : Shipment::findById($id);
        if ($shipment === null) {
            abort(404, 'Shipment not found.');
        }
        return $shipment;
    }

    // READ: list with search, status filter and pagination
    public function index(): void
    {
        Auth::requireRole('staff');

        $q      = (isset($_GET['q']) && is_string($_GET['q'])) ? mb_substr(trim($_GET['q']), 0, 100) : '';
        $status = (isset($_GET['status']) && is_string($_GET['status']) && in_array($_GET['status'], SHIPMENT_STATUSES, true))
                ? $_GET['status'] : '';

        $total   = Shipment::countAll($q, $status);
        $pages   = max(1, (int) ceil($total / Shipment::PER_PAGE));
        $current = min(Validator::positiveInt($_GET['p'] ?? 1) ?? 1, $pages);

        View::render('staff/shipments/index', [
            'title'     => 'Shipments',
            'shipments' => Shipment::searchAll($q, $status, Shipment::PER_PAGE, ($current - 1) * Shipment::PER_PAGE),
            'q'         => $q,
            'status'    => $status,
            'total'     => $total,
            'current'   => $current,
            'pages'     => $pages,
        ]);
    }

    // Rows allowed in one CSV download (protects the server from a huge export).
    private const EXPORT_LIMIT = 5000;

    // A spreadsheet runs any cell that starts with = + - or @ as a formula. A leading apostrophe
    // makes it plain text, so text typed by a client cannot become a formula (CSV injection).
    private static function csvSafe(string $value): string
    {
        return preg_match('/^[=+\-@\t\r]/', $value) === 1 ? "'" . $value : $value;
    }

    // READ: download the list (same search and status filter) as a CSV file.
    // GET only: it reads data and changes nothing. Staff and administrators only.
    public function export(): void
    {
        Auth::requireRole('staff');

        $q      = (isset($_GET['q']) && is_string($_GET['q'])) ? mb_substr(trim($_GET['q']), 0, 100) : '';
        $status = (isset($_GET['status']) && is_string($_GET['status']) && in_array($_GET['status'], SHIPMENT_STATUSES, true))
                ? $_GET['status'] : '';

        $rows = Shipment::exportAll($q, $status, self::EXPORT_LIMIT);

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="olts-shipments-' . date('Ymd-His') . '.csv"');
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: no-store');

        $out = fopen('php://output', 'w');
        fwrite($out, "\xEF\xBB\xBF");   // UTF-8 marker so Excel shows accents correctly
        fputcsv($out, ['Tracking number', 'Client', 'Origin', 'Destination', 'Status', 'Created'], ',', '"', '\\');
        foreach ($rows as $r) {
            fputcsv($out, [
                self::csvSafe((string) $r['tracking_no']),
                self::csvSafe((string) $r['company_name']),
                self::csvSafe((string) $r['origin']),
                self::csvSafe((string) $r['destination']),
                (string) $r['status'],
                (string) $r['created_at'],
            ], ',', '"', '\\');
        }
        fclose($out);
        exit;
    }

    // CREATE
    public function create(): void
    {
        Auth::requireRole('staff');

        $form = [
            'title'   => 'New shipment',
            'heading' => 'New shipment',
            'action'  => url('staff_shipment_new'),
            'cancel'  => url('staff_shipments'),
            'button'  => 'Create shipment',
            'clients' => Client::allForSelect(),
            'errors'  => [],
            'old'     => [],
        ];

        if (!is_post()) {
            View::render('staff/shipments/form', $form);
            return;
        }

        Csrf::requirePost();
        $v = $this->validate($_POST);

        if ($v->fails()) {
            View::render('staff/shipments/form', ['errors' => $v->errors(), 'old' => $_POST] + $form, 422);
            return;
        }

        $created = Shipment::create(
            (int) Validator::positiveInt($_POST['client_id']),
            $v->value('origin'),
            $v->value('destination'),
            Auth::id()
        );

        Flash::set('success', 'Shipment created. Tracking number: ' . $created['tracking_no'] . '.');
        redirect('shipment_show', ['id' => $created['shipment_id']]);
    }

    // UPDATE (client, origin, destination). The history is not changed.
    public function edit(): void
    {
        Auth::requireRole('staff');
        $shipment = $this->loadShipment($_GET['id'] ?? null);
        $id       = (int) $shipment['shipment_id'];

        $form = [
            'title'   => 'Edit shipment',
            'heading' => 'Edit shipment ' . $shipment['tracking_no'],
            'action'  => url('staff_shipment_edit', ['id' => $id]),
            'cancel'  => url('shipment_show', ['id' => $id]),
            'button'  => 'Save changes',
            'clients' => Client::allForSelect(),
            'errors'  => [],
            'old'     => $shipment,
        ];

        if (!is_post()) {
            View::render('staff/shipments/form', $form);
            return;
        }

        Csrf::requirePost();
        $v = $this->validate($_POST);

        if ($v->fails()) {
            View::render('staff/shipments/form', ['errors' => $v->errors(), 'old' => $_POST] + $form, 422);
            return;
        }

        Shipment::update($id, (int) Validator::positiveInt($_POST['client_id']), $v->value('origin'), $v->value('destination'));
        Flash::set('success', 'Shipment updated.');
        redirect('shipment_show', ['id' => $id]);
    }

    // DELETE: POST only, and only for a shipment created by mistake (rule A8).
    public function delete(): void
    {
        Auth::requireRole('staff');
        Csrf::requirePost();

        $shipment = $this->loadShipment($_POST['id'] ?? null);
        $id       = (int) $shipment['shipment_id'];

        try {
            Shipment::delete($id);
        } catch (BusinessRuleException $e) {
            Flash::set('error', $e->getMessage());
            redirect('shipment_show', ['id' => $id]);
        }

        Flash::set('success', 'Shipment ' . $shipment['tracking_no'] . ' was deleted.');
        redirect('staff_shipments');
    }

    // Add a status update (POST only). Earlier updates are kept: a new row is inserted.
    public function addUpdate(): void
    {
        Auth::requireRole('staff');
        Csrf::requirePost();

        $shipment = $this->loadShipment($_POST['id'] ?? null);
        $id       = (int) $shipment['shipment_id'];

        $v = new Validator($_POST);
        $v->required('status', 'Status')->inList('status', 'Status', SHIPMENT_STATUSES);
        $v->required('location', 'Location')->length('location', 'Location', 2, 120);

        if ($v->fails()) {
            Flash::set('error', implode(' ', $v->errors()));
            redirect('shipment_show', ['id' => $id]);
        }

        try {
            ShipmentUpdate::add($id, $v->value('status'), $v->value('location'), Auth::id());
        } catch (BusinessRuleException $e) {
            Flash::set('error', $e->getMessage());
            redirect('shipment_show', ['id' => $id]);
        }

        Flash::set('success', 'Status updated to "' . $v->value('status') . '".');
        redirect('shipment_show', ['id' => $id]);
    }
}