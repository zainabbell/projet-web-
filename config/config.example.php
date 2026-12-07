<?php
/**
 * HomeCare Configuration Template
 * Copy this file to config/config.php and update with your local database credentials.
 * NEVER commit config/config.php with real passwords to Git.
 */

return [
    'app' => [
        'name' => 'HomeCare',
        'tagline' => 'Your Home, Our Responsibility.',
        'base_url' => '', // Leave empty when served from document root, or e.g. '/homecare'
        'timezone' => 'Africa/Tunis',
        'debug' => false,
    ],
    'db' => [
        'host' => '127.0.0.1',
        'port' => '3306',
        'name' => 'homecare',
        'user' => 'root',
        'pass' => '',
        'charset' => 'utf8mb4',
    ],
];
