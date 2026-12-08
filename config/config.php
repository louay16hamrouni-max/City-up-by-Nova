<?php
declare(strict_types=1);

return [
    'db' => [
        'host' => getenv('CITYUP_DB_HOST') ?: '127.0.0.1',
        'port' => getenv('CITYUP_DB_PORT') ?: '3306',
        'name' => getenv('CITYUP_DB_NAME') ?: 'cityup',
        'user' => getenv('CITYUP_DB_USER') ?: 'root',
        'pass' => getenv('CITYUP_DB_PASSWORD') ?: '',
    ],

    'session_lifetime' => 1800,
    'admin_session_lifetime' => 900,

    'login_max_attempts'   => 5,
    'login_lockout_minutes' => 15,

    'per_page' => 10,

    'base_url' => getenv('CITYUP_BASE_URL') ?: '',

    'finance' => [
        'currency'  => 'TND',
        'topup_min' => 5.0,
        'vat' => [
            'subscription' => 19.0,
            'topup'        => 0.0,
            'taxi'         => 7.0,
            'private_car'  => 7.0,
            'hotel'        => 7.0,
            'reservation'  => 19.0,
        ],
        'company' => ['name' => 'CityUp', 'address' => 'Tunis, Tunisia', 'tax_id' => ''],
    ],

    'dev_reset_link' => getenv('CITYUP_DEV_RESET_LINK') !== '0',

    'seed_accounts' => [
        ['username' => 'admin',     'email' => 'admin@cityup.local',     'password' => 'Admin@12345',     'role' => 'admin'],
        ['username' => 'moderator', 'email' => 'moderator@cityup.local', 'password' => 'Moderator@12345', 'role' => 'moderator'],
        ['username' => 'demo_user', 'email' => 'user@cityup.local',      'password' => 'User@12345',      'role' => 'user'],
    ],
];
