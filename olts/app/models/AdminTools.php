<?php
declare(strict_types=1);

// Administrator-only deletions that also remove dependent records.
// Each one runs as a single transaction: everything is removed, or nothing is.
final class AdminTools
{
    // What deleting a client would remove (shown to the administrator before they confirm).
    public static function clientImpact(int $clientId): array
    {
        $stmt = Database::connection()->prepare(
            'SELECT (SELECT COUNT(*) FROM shipments WHERE client_id = :id) AS shipments,
                    (SELECT COUNT(*) FROM shipment_updates u
                       JOIN shipments s ON s.shipment_id = u.shipment_id
                      WHERE s.client_id = :id2) AS updates,
                    (user_id IS NOT NULL) AS has_login
             FROM clients WHERE client_id = :id3'
        );
        $stmt->execute(['id' => $clientId, 'id2' => $clientId, 'id3' => $clientId]);
        $row = $stmt->fetch();

        return [
            'shipments' => (int) ($row['shipments'] ?? 0),
            'updates'   => (int) ($row['updates'] ?? 0),
            'has_login' => (bool) ($row['has_login'] ?? false),
        ];
    }

    // Delete a client, all its shipments with their history, and its login account.
    public static function deleteClientWithEverything(int $clientId): array
    {
        $pdo = Database::connection();
        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare('SELECT user_id FROM clients WHERE client_id = :id FOR UPDATE');
            $stmt->execute(['id' => $clientId]);
            $row = $stmt->fetch();
            if ($row === false) {
                throw new BusinessRuleException('This client no longer exists.');
            }
            $userId = $row['user_id'] !== null ? (int) $row['user_id'] : null;

            $impact = self::clientImpact($clientId);      // counted before anything is removed

            // Children first, parents last (the foreign keys require this order)
            $pdo->prepare(
                'DELETE u FROM shipment_updates u
                 JOIN shipments s ON s.shipment_id = u.shipment_id
                 WHERE s.client_id = :id'
            )->execute(['id' => $clientId]);
            $pdo->prepare('DELETE FROM shipments WHERE client_id = :id')->execute(['id' => $clientId]);
            $pdo->prepare('DELETE FROM clients WHERE client_id = :id')->execute(['id' => $clientId]);

            if ($userId !== null) {                        // only ever a client login, never staff or admin
                $pdo->prepare("DELETE FROM users WHERE user_id = :uid AND role = 'client'")->execute(['uid' => $userId]);
            }

            $pdo->commit();
            return $impact;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    // Delete one shipment at any status, together with its history. Returns the number of history rows removed.
    public static function deleteShipmentWithHistory(int $shipmentId): int
    {
        $pdo = Database::connection();
        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare('SELECT shipment_id FROM shipments WHERE shipment_id = :id FOR UPDATE');
            $stmt->execute(['id' => $shipmentId]);
            if ($stmt->fetchColumn() === false) {
                throw new BusinessRuleException('This shipment no longer exists.');
            }

            $stmt = $pdo->prepare('SELECT COUNT(*) FROM shipment_updates WHERE shipment_id = :id');
            $stmt->execute(['id' => $shipmentId]);
            $updates = (int) $stmt->fetchColumn();

            $pdo->prepare('DELETE FROM shipment_updates WHERE shipment_id = :id')->execute(['id' => $shipmentId]);
            $pdo->prepare('DELETE FROM shipments WHERE shipment_id = :id')->execute(['id' => $shipmentId]);

            $pdo->commit();
            return $updates;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }
}