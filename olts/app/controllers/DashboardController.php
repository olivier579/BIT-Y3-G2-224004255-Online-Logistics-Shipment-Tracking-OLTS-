<?php
declare(strict_types=1);

// Dashboards for each role.
final class DashboardController
{
    public function client(): void
    {
        Auth::requireRole('client');

        $client = Client::findByUserId((int) Auth::id());
        if ($client === null) {
            abort(403, 'Your account is not linked to a client profile. Please contact our staff.');
        }
        $clientId = (int) $client['client_id'];

        // Pagination: 20 rows per page
        $total   = Shipment::countForClient($clientId);
        $pages   = max(1, (int) ceil($total / Shipment::PER_PAGE));
        $current = min(Validator::positiveInt($_GET['p'] ?? 1) ?? 1, $pages);

        $shipments = Shipment::listForClient($clientId, Shipment::PER_PAGE, ($current - 1) * Shipment::PER_PAGE);
        $counts    = Shipment::statusCountsForClient($clientId);

        View::render('client/dashboard', [
            'title'     => 'My shipments',
            'client'    => $client,
            'shipments' => $shipments,
            'total'     => $total,
            'current'   => $current,
            'pages'     => $pages,
            'stats'     => [
                'total'       => $total,
                'in_progress' => ($counts['Pending'] ?? 0) + ($counts['Picked Up'] ?? 0)
                               + ($counts['In Transit'] ?? 0) + ($counts['At Delivery Hub'] ?? 0),
                'delivered'   => $counts['Delivered'] ?? 0,
                'exceptions'  => $counts['Exception'] ?? 0,
            ],
        ]);
    }

    public function staff(): void
    {
        Auth::requireRole('staff');

        $counts = Shipment::statusCounts();

        View::render('staff/dashboard', [
            'title'      => 'Staff dashboard',
            'clientTotal' => Client::count(),
            'stats'      => [
                'total'       => array_sum($counts),
                'in_progress' => ($counts['Pending'] ?? 0) + ($counts['Picked Up'] ?? 0)
                               + ($counts['In Transit'] ?? 0) + ($counts['At Delivery Hub'] ?? 0),
                'delivered'   => $counts['Delivered'] ?? 0,
                'exceptions'  => $counts['Exception'] ?? 0,
            ],
            'recent'     => Shipment::searchAll('', '', 5, 0),
            'exceptions' => Shipment::searchAll('', 'Exception', 5, 0),
        ]);
    }
}