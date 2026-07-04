<?php
/**
 * Application configuration.
 * Values can be overridden via environment variables so the same code runs
 * across development machines without editing source.
 */

return [
    'db' => [
        'host'    => getenv('DB_HOST') ?: 'localhost',
        'port'    => getenv('DB_PORT') ?: '3306',
        'name'    => getenv('DB_NAME') ?: 'happy_farmer',
        'user'    => getenv('DB_USER') ?: 'farmer',
        'pass'    => getenv('DB_PASS') !== false ? getenv('DB_PASS') : 'farmer_pass',
        'charset' => 'utf8mb4',
    ],
    // Starting balance for a brand-new farmer.
    'start_coins' => 100,
];
