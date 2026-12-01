<?php
// Front controller: every page request enters here.
declare(strict_types=1);
require __DIR__ . '/../app/init.php';

// Route table (whitelist): page name => [Controller class, method].
// A page name that is not listed here can never be run.
$routes = [
    'home'                  => ['PageController', 'home'],
    'login'                 => ['AuthController', 'login'],
    'register'              => ['AuthController', 'register'],
    'logout'                => ['AuthController', 'logout'],
    'forgot_password'       => ['PasswordResetController', 'forgot'],
    'reset_password'        => ['PasswordResetController', 'reset'],
    'client_dashboard'      => ['DashboardController', 'client'],
    'client_profile'        => ['ProfileController', 'edit'],
    'client_password'       => ['ProfileController', 'changePassword'],
    'account_profile'       => ['ProfileController', 'account'],
    'profile_picture_upload' => ['AvatarController', 'upload'],
    'profile_picture_remove' => ['AvatarController', 'remove'],
    'proof_save'            => ['ProofController', 'save'],
    'proof_photo'           => ['ProofController', 'photo'],
    'proof_download'        => ['ProofController', 'download'],
    'staff_dashboard'       => ['DashboardController', 'staff'],
    'shipment_new'          => ['ShipmentController', 'create'],
    'shipment_show'         => ['ShipmentController', 'show'],
    'track'                 => ['ShipmentController', 'track'],
    'staff_clients'         => ['StaffClientController', 'index'],
    'staff_client_new'      => ['StaffClientController', 'create'],
    'staff_client_show'     => ['StaffClientController', 'show'],
    'staff_client_edit'     => ['StaffClientController', 'edit'],
    'staff_client_delete'   => ['StaffClientController', 'delete'],
    'staff_shipments'       => ['StaffShipmentController', 'index'],
    'staff_shipment_new'    => ['StaffShipmentController', 'create'],
    'staff_shipment_edit'   => ['StaffShipmentController', 'edit'],
    'staff_shipment_delete' => ['StaffShipmentController', 'delete'],
    'staff_shipment_update' => ['StaffShipmentController', 'addUpdate'],
    'staff_shipment_export' => ['StaffShipmentController', 'export'],
    'admin_users'           => ['AdminController', 'users'],
    'admin_user_create'     => ['AdminController', 'createUser'],
    'admin_user_role'       => ['AdminController', 'changeRole'],
    'admin_user_delete'     => ['AdminController', 'deleteUser'],
    'admin_client_delete'   => ['AdminController', 'deleteClient'],
    'admin_shipment_delete' => ['AdminController', 'deleteShipment'],
];

$page = $_GET['page'] ?? 'home';
if (!is_string($page) || !isset($routes[$page])) {
    abort(404, 'The page you asked for does not exist.');
}

[$class, $method] = $routes[$page];

try {
    (new $class())->$method();
} catch (Throwable $e) {
    error_log('Unhandled error: ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());

    $message = 'Something went wrong on our side. Please try again in a moment.';
    // Development only: show the technical detail when debug is true in config/config.php
    if (!empty(config('app')['debug'])) {
        $message .= ' [Debug: ' . $e->getMessage() . ' in ' . basename($e->getFile()) . ':' . $e->getLine() . ']';
    }
    abort(500, $message);
}