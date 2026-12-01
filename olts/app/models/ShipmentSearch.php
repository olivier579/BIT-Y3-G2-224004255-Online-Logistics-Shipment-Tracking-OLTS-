<?php
declare(strict_types=1);

// Read-only search used by the JSON endpoint.
final class ShipmentSearch
{
    // $clientId = null means staff (search everything); a number limits the search to that client.
    public static function find(string $q, ?int $clientId, int $limit): array
    {
        $like  = '%' . like_escape($q) . '%';
        $where = 's.tracking_no LIKE :q1 OR s.origin LIKE :q2 OR s.destination LIKE :q3';
        $params = ['q1' => $like, 'q2' => $like, 'q3' => $like];

        if ($clientId === null) {                 // staff may also search by company name
            $where .= ' OR c.company_name LIKE :q4';
            $params['q4'] = $like;
        }

        $sql = 'SELECT s.shipment_id, s.tracking_no, s.origin, s.destination, s.status, s.created_at, c.company_name
                FROM shipments s
                JOIN clients c ON c.client_id = s.client_id
                WHERE (' . $where . ')';

        if ($clientId !== null) {                 // the ownership rule is part of the SQL itself
            $sql .= ' AND s.client_id = :client_id';
        }
        $sql .= ' ORDER BY s.created_at DESC, s.shipment_id DESC LIMIT :limit';

        $stmt = Database::connection()->prepare($sql);
        foreach ($params as $name => $value) {
            $stmt->bindValue(':' . $name, $value, PDO::PARAM_STR);
        }
        if ($clientId !== null) {
            $stmt->bindValue(':client_id', $clientId, PDO::PARAM_INT);
        }
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }
}