<?php
// Copy this file to config/config.php and put your own values there.
// config.php is listed in .gitignore, so your real password is never committed.
// This folder sits OUTSIDE public/, so the web server never serves it.
return [
    'db' => [
        'host'    => '127.0.0.1',
        'name'    => 'olts_db',
        'user'    => 'root',   // XAMPP default
        'pass'    => '',       // XAMPP default is an empty password
        'charset' => 'utf8mb4',
    ],
    'app' => [
        'name'  => 'OLTS',
        'debug' => true, 
                'show_reset_link' => true,
        'mail_from'       => 'nziturimanaolivier111@gmail.com',      // set to false before submitting / deploying
    ],
];
