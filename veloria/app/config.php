<?php
/**
 * Veloria configuration.
 * Adjust the database block for your WAMP / XAMPP install (default: user root, empty password).
 * Never commit real passwords to a public repository.
 */
return [
    'app_name'           => 'Veloria',
    'timezone'           => 'Asia/Colombo',
    'debug'              => false,       // true only on your own machine: shows exception messages
    'allow_registration' => true,        // allow self-service member account creation
    'demo_hints'         => true,        // show local test credentials panel on login pages (set false in production)
    'remember_days'      => 30,
    'max_attempts'       => 5,           // failed sign-ins before lockout
    'lockout_minutes'    => 15,
    'db' => [
        'host'    => '127.0.0.1',
        'port'    => 3306,
        'name'    => 'veloria',
        'user'    => 'root',
        'pass'    => '',
        'charset' => 'utf8mb4',
    ],
];
