<?php
// Loaded first by every entry point (public/index.php, public/api/*.php).
declare(strict_types=1);

define('BASE_PATH', dirname(__DIR__));

date_default_timezone_set('Africa/Kigali');   // keep PHP dates in Rwanda time

require_once BASE_PATH . '/app/core/helpers.php';

// Autoloader: when a class such as "Auth" is used, PHP calls this function to find its file.
spl_autoload_register(function (string $class): void {
    foreach (['core', 'models', 'controllers'] as $folder) {
        $file = BASE_PATH . '/app/' . $folder . '/' . $class . '.php';
        if (is_file($file)) {
            require_once $file;
            return;
        }
    }
});

// Error display: visible while developing, hidden (but logged) otherwise.
$appConfig = config('app');
error_reporting(E_ALL);
ini_set('display_errors', !empty($appConfig['debug']) ? '1' : '0');
ini_set('log_errors', '1');

Auth::startSession();