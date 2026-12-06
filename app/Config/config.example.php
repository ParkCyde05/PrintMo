<?php

// Copy this file to config.php in the same folder, then fill in the password.
// config.php is in .gitignore: never commit a real password.

return [
    'app' => [
        'name'  => 'E-Printing',
        'debug' => false,   // true shows error details on screen; keep false for demos
    ],
    'db' => [
        'host'     => '127.0.0.1',
        'port'     => 3306,
        'name'     => 'eprinting',
        'user'     => 'eprinting_app',
        'password' => 'CHANGE_ME',   // the same password you put in database/app_user.sql
    ],
    'uploads' => [
        'max_file_bytes' => 20 * 1024 * 1024,   // 20 MB per file (Q7)
        'max_files'      => 5,                  // files per upload (Q7)
    ],
    'orders' => [
        'commission_pct' => '0.00',   // platform commission (Q9), copied onto every new order
    ],
];
