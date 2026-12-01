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
        'name'            => 'OLTS',
        'debug'           => true,                 // set to false before submitting / deploying
        'show_reset_link' => true,                 // DEVELOPMENT ONLY: show the reset link on screen (XAMPP cannot send email)
        'mail_from'       => 'no-reply@olts.test', // sender address of reset emails
        // 'base_url'     => 'http://localhost/olts/public',  // optional: fixed address used inside reset links
    ],
];