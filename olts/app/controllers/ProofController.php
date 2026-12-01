<?php
declare(strict_types=1);

// Proof of delivery. Staff record it; the owner client and staff can see it.
// Photos are kept in storage/proofs/ (outside public/) and are only sent through photo() after a permission check.
final class ProofController
{
    private const MAX_BYTES = 2 * 1024 * 1024;   // 2 MB

    private static function directory(): string
    {
        return BASE_PATH . '/storage/proofs/';
    }

    private static function validName(?string $file): bool
    {
        return $file !== null && preg_match('/^p[0-9]+_[a-f0-9]{16}\.(jpg|png|webp)$/', $file) === 1;
    }

    private static function deleteFile(?string $file): void
    {
        if (self::validName($file)) {
            $path = self::directory() . $file;
            if (is_file($path)) {
                @unlink($path);
            }
        }
    }

    // Staff may open any shipment; a client only finds shipments that belong to them.
    private static function shipmentFor(int $id): ?array
    {
        if (Auth::isStaff()) {
            return Shipment::findById($id);
        }
        $client = Client::findByUserId((int) Auth::id());
        return $client === null ? null : Shipment::findForClient($id, (int) $client['client_id']);
    }

    // CREATE / UPDATE (staff only, POST with CSRF token)
    public function save(): void
    {
        Auth::requireRole('staff');
        Csrf::requirePost();

        $id       = Validator::positiveInt($_POST['id'] ?? null);
        $shipment = $id === null ? null : Shipment::findById($id);
        if ($shipment === null) {
            abort(404, 'Shipment not found.');
        }

        // Business rule: proof is only recorded for a delivered shipment.
        if ($shipment['status'] !== 'Delivered') {
            Flash::set('error', 'Proof of delivery can only be recorded after the shipment is marked Delivered.');
            redirect('shipment_show', ['id' => $id]);
        }

        $v = new Validator($_POST);
        $v->required('received_by', 'Received by')->length('received_by', 'Received by', 2, 100);
        $v->length('note', 'Note', 0, 255);

        $file     = $_FILES['photo'] ?? null;
        $hasPhoto = ImageUpload::wasSent($file);
        $ext      = null;
        if ($hasPhoto) {
            [$error, $ext] = ImageUpload::check($file, self::MAX_BYTES, 100, 6000);
            if ($error !== null) {
                $v->addError('photo', $error);
            }
        }
        if ($v->fails()) {
            Flash::set('error', implode(' ', $v->errors()));
            redirect('shipment_show', ['id' => $id]);
        }

        $photo = null;
        if ($hasPhoto) {
            $dir = self::directory();
            if (!is_dir($dir) && !mkdir($dir, 0755, true)) {
                Flash::set('error', 'The photo could not be saved on the server.');
                redirect('shipment_show', ['id' => $id]);
            }
            // The stored name is made by us, never the uploaded name.
            $photo = 'p' . $id . '_' . bin2hex(random_bytes(8)) . '.' . $ext;
            if (!move_uploaded_file((string) $file['tmp_name'], $dir . $photo)) {
                Flash::set('error', 'The photo could not be saved on the server.');
                redirect('shipment_show', ['id' => $id]);
            }
        }

        $old  = DeliveryProof::findForShipment($id);
        $note = $v->value('note');
        DeliveryProof::save($id, $v->value('received_by'), $note !== '' ? $note : null, $photo, Auth::id());
        if ($photo !== null && $old !== null) {
            self::deleteFile($old['photo']);   // the new photo replaces the old one
        }

        Flash::set('success', 'Proof of delivery saved.');
        redirect('shipment_show', ['id' => $id]);
    }

    // READ: send the photo, only to staff or to the client who owns the shipment.
    public function photo(): void
    {
        Auth::requireLogin();

        $id = Validator::positiveInt($_GET['id'] ?? null);
        if ($id === null) {
            abort(404, 'Picture not found.');
        }

        $shipment = self::shipmentFor($id);
        $proof    = $shipment === null ? null : DeliveryProof::findForShipment($id);
        $file  = $proof['photo'] ?? null;
        if (!self::validName($file) || !is_file(self::directory() . $file)) {
            abort(404, 'Picture not found.');   // same answer for "no such shipment" and "not yours"
        }

        $types = ['jpg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp'];
        $path  = self::directory() . $file;
        $ext   = pathinfo($file, PATHINFO_EXTENSION);
        if (($_GET['download'] ?? '') === '1') {
            header('Content-Disposition: attachment; filename="delivery-photo-' . $id . '.' . $ext . '"');
        }
        header('Content-Type: ' . $types[$ext]);
        header('Content-Length: ' . (string) filesize($path));
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: private, max-age=3600');
        readfile($path);
        exit;
    }

    // READ: download the proof of delivery as a PDF (staff, or the client who owns the shipment).
    public function download(): void
    {
        Auth::requireLogin();

        $id       = Validator::positiveInt($_GET['id'] ?? null);
        $shipment = $id === null ? null : self::shipmentFor($id);
        $proof    = $shipment === null ? null : DeliveryProof::findForShipment($id);
        if ($shipment === null || $proof === null) {
            abort(404, 'Proof of delivery not found.');   // same answer for "no such shipment" and "not yours"
        }

        // The history row that marked the shipment Delivered (newest first)
        $delivered = null;
        foreach (array_reverse(ShipmentUpdate::historyFor($id)) as $row) {
            if ($row['status'] === 'Delivered') {
                $delivered = $row;
                break;
            }
        }

        $photoPath = self::validName($proof['photo']) ? self::directory() . $proof['photo'] : null;
        $pdf       = ProofPdf::build($shipment, $proof, $delivered, $photoPath, Auth::isStaff());
        $safeNo    = preg_replace('/[^A-Za-z0-9-]/', '', (string) $shipment['tracking_no']);

        header('Content-Type: application/pdf');
        header('Content-Disposition: attachment; filename="proof-of-delivery-' . $safeNo . '.pdf"');
        header('Content-Length: ' . (string) strlen($pdf));
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: private, no-store');
        echo $pdf;
        exit;
    }
}
