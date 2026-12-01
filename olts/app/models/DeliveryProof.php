<?php
declare(strict_types=1);

// Proof of delivery: who received the parcel, an optional note and an optional photo.
final class DeliveryProof
{
    // READ: the proof of one shipment (null if none was recorded).
    public static function findForShipment(int $shipmentId): ?array
    {
        $stmt = Database::connection()->prepare(
            'SELECT p.proof_id, p.shipment_id, p.received_by, p.note, p.photo, p.recorded_at,
                    u.username AS recorded_by_name
             FROM delivery_proofs p
             LEFT JOIN users u ON u.user_id = p.recorded_by
             WHERE p.shipment_id = :id LIMIT 1'
        );
        $stmt->execute(['id' => $shipmentId]);
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }

    // CREATE or UPDATE (one proof per shipment). A null photo keeps the photo that is already saved.
    public static function save(int $shipmentId, string $receivedBy, ?string $note, ?string $photo, ?int $userId): void
    {
        $pdo = Database::connection();
        if (self::findForShipment($shipmentId) === null) {
            $stmt = $pdo->prepare(
                'INSERT INTO delivery_proofs (shipment_id, received_by, note, photo, recorded_by)
                 VALUES (:sid, :by, :note, :photo, :uid)'
            );
        } else {
            $stmt = $pdo->prepare(
                'UPDATE delivery_proofs
                 SET received_by = :by, note = :note, photo = COALESCE(:photo, photo),
                     recorded_by = :uid, recorded_at = NOW()
                 WHERE shipment_id = :sid'
            );
        }
        $stmt->execute(['sid' => $shipmentId, 'by' => $receivedBy, 'note' => $note, 'photo' => $photo, 'uid' => $userId]);
    }
}
