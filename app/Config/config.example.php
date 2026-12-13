<?php

// Copy this file to config.php in the same folder, then fill in the password.
// config.php is in .gitignore: never commit a real password.

return [
    'app' => [
        'name'  => 'PrintMo',
        'debug' => false,   // true shows error details on screen; keep false for demos
        'url'   => 'http://localhost/printmo',   // used for links in emails
    ],
    'mail' => [
        // Password reset codes and email copies of the notifications. 'off'; 'file' = each email
        // is an .eml file in storage/mail (open it to show it, no email account needed);
        // 'smtp' = sent from the email account below; 'mail' = PHP mail(), for a server
        // whose PHP can send email (most web hosts).
        'mode' => 'off',
        'from' => 'PrintMo <no-reply@printmo.test>',   // for 'smtp' with Gmail: PrintMo <the Gmail address>
        'smtp' => [
            'host'     => 'smtp.gmail.com',
            'port'     => 465,
            'user'     => '',   // the Gmail address
            'password' => '',   // a Gmail app password (Google account > Security > App passwords), not the account password
        ],
    ],
    'sms' => [
        // Reset codes by text, through Semaphore (semaphore.co). Leave api_key empty for no texts.
        'api_key' => '',
        'sender'  => '',   // a sender name approved on the Semaphore account; empty = the account's default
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
