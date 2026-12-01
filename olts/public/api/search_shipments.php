<?php
// JSON endpoint: live shipment search.  GET /api/search_shipments.php?q=text
declare(strict_types=1);

require __DIR__ . '/../../app/init.php';

ini_set('display_errors', '0');   // a PHP warning must never be mixed into the JSON text

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store');

// Send a JSON answer with an HTTP status code and stop.
function json_response(int $status, array $payload): never
{
    http_response_code($status);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

// 1. Method: a search only reads data, so it is GET. Anything else is refused.
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
    header('Allow: GET');
    json_response(405, ['success' => false, 'message' => 'Use GET for this endpoint.']);
}

// 2. Authentication: the session decides who is asking
if (!Auth::check()) {
    json_response(401, ['success' => false, 'message' => 'Please log in.']);
}

// 3. Validate and limit the input
$q = $_GET['q'] ?? '';
$q = is_string($q) ? trim($q) : '';
$length = mb_strlen($q);
if ($length < 1 || $length > 50) {
    json_response(422, ['success' => false, 'message' => 'Type between 1 and 50 characters.']);
}

try {
    // 4. Access rights come from the session, never from the request
    $clientId = null;                                  // staff: all shipments
    if (Auth::isClient()) {
        $client = Client::findByUserId((int) Auth::id());
        if ($client === null) {
            json_response(403, ['success' => false, 'message' => 'Your account has no client profile.']);
        }
        $clientId = (int) $client['client_id'];        // client: own shipments only
    } elseif (!Auth::isStaff()) {
        json_response(403, ['success' => false, 'message' => 'Not allowed.']);
    }

    // 5. Query with PDO prepared statements, at most 10 rows
    $rows = ShipmentSearch::find($q, $clientId, 10);

    // 6. Return only what the page needs (no emails, no user ids, no SQL)
    $results = [];
    foreach ($rows as $r) {
        $results[] = [
            'tracking_no'  => $r['tracking_no'],
            'origin'       => $r['origin'],
            'destination'  => $r['destination'],
            'status'       => $r['status'],
            'status_class' => status_class($r['status']),
            'created_at'   => format_datetime($r['created_at']),
            'company'      => Auth::isStaff() ? $r['company_name'] : null,
            'url'          => url('shipment_show', ['id' => (int) $r['shipment_id']]),
        ];
    }

    json_response(200, ['success' => true, 'count' => count($results), 'results' => $results]);
} catch (Throwable $e) {
    // Details go to the server log only; the browser gets a generic message
    error_log('Search endpoint error: ' . $e->getMessage());
    json_response(500, ['success' => false, 'message' => 'Search is temporarily unavailable.']);
}

