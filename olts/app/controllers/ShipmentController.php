<?php
declare(strict_types=1);

// Shipment pages shared by clients and staff: create (client), detail and track by number.
final class ShipmentController
{
    // The client record of the logged-in user. It always comes from the session,
    // never from the URL or a form, so one client cannot act as another.
    private function currentClient(): array
    {
        $client = Client::findByUserId((int) Auth::id());
        if ($client === null) {
            abort(403, 'Your account is not linked to a client profile. Please contact our staff.');
        }
        return $client;
    }

    public function create(): void
    {
        Auth::requireRole('client');
        $client = $this->currentClient();

        if (!is_post()) {
            View::render('client/shipment_form', ['title' => 'New shipment', 'errors' => [], 'old' => []]);
            return;
        }

        Csrf::requirePost();

        $v = new Validator($_POST);
        $v->required('origin', 'Origin')->length('origin', 'Origin', 2, 120);
        $v->required('destination', 'Destination')->length('destination', 'Destination', 2, 120);
        if (!$v->fails() && strcasecmp($v->value('origin'), $v->value('destination')) === 0) {
            $v->addError('destination', 'Destination must be different from the origin.');
        }

        if ($v->fails()) {
            View::render('client/shipment_form', ['title' => 'New shipment', 'errors' => $v->errors(), 'old' => $_POST], 422);
            return;
        }

        // client_id comes from the session lookup above, NOT from $_POST
        $created = Shipment::create((int) $client['client_id'], $v->value('origin'), $v->value('destination'), Auth::id());

        Flash::set('success', 'Shipment created. Your tracking number is ' . $created['tracking_no'] . '.');
        redirect('shipment_show', ['id' => $created['shipment_id']]);
    }

    public function show(): void
    {
        Auth::requireLogin();

        $id = Validator::positiveInt($_GET['id'] ?? null);
        if ($id === null) {
            abort(404, 'Shipment not found.');
        }

        // Staff may open any shipment; a client only finds shipments that belong to them.
        $shipment = Auth::isStaff()
            ? Shipment::findById($id)
            : Shipment::findForClient($id, (int) $this->currentClient()['client_id']);

        // Same message whether the shipment does not exist or belongs to someone else
        if ($shipment === null) {
            abort(404, 'Shipment not found.');
        }

        View::render('shipments/detail', [
            'title'        => 'Shipment ' . $shipment['tracking_no'],
            'shipment'     => $shipment,
            'history'      => ShipmentUpdate::historyFor($id),
            'proof'        => $shipment['status'] === 'Delivered' ? DeliveryProof::findForShipment($id) : null,
            // Only staff see the management panel, so only staff need this value
            'deleteReason' => Auth::isStaff() ? Shipment::deleteBlockedReason($id) : null,
        ]);
    }

    // Track by number. A search is read-only, so this form uses GET (no data is changed).
    public function track(): void
    {
        Auth::requireLogin();

        $input = $_GET['tracking_no'] ?? null;
        $value = '';
        $error = '';

        if (is_string($input) && trim($input) !== '') {
            $value = strtoupper(trim($input));

            if (!preg_match('/^OLTS-\d{8}-[A-Z0-9]{6}$/', $value)) {
                $error = 'Enter a tracking number in this format: OLTS-20261112-ABC123.';
            } else {
                $shipment = Auth::isStaff()
                    ? Shipment::findByTrackingNo($value)
                    : Shipment::findByTrackingNoForClient($value, (int) $this->currentClient()['client_id']);

                if ($shipment !== null) {
                    redirect('shipment_show', ['id' => $shipment['shipment_id']]);
                }
                $error = 'No shipment was found with that tracking number.';
            }
        }

        View::render('shipments/track', ['title' => 'Track a shipment', 'value' => $value, 'error' => $error]);
    }
}