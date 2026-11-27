<?php

declare(strict_types=1);

use App\Env;

$basePath = dirname(__DIR__);

return [
    'name' => Env::get('APP_NAME', 'Faktursy'),
    'env' => Env::get('APP_ENV', 'production'),
    'debug' => Env::getBool('APP_DEBUG', false),
    'url' => rtrim(Env::get('APP_URL', 'http://localhost:8000'), '/'),
    'timezone' => Env::get('APP_TIMEZONE', 'Europe/Warsaw'),
    'remember_me_days' => Env::getInt('REMEMBER_ME_DAYS', 90),
    'session_cookie_secure' => Env::getBool('SESSION_COOKIE_SECURE', false),
    'paths' => [
        'base' => $basePath,
        'templates' => $basePath . '/templates',
        'invoices' => $basePath . '/storage/invoices',
        'logs' => $basePath . '/storage/logs',
    ],
    'db' => [
        'host' => Env::get('DB_HOST', '127.0.0.1'),
        'port' => Env::getInt('DB_PORT', 3306),
        'database' => Env::get('DB_DATABASE', 'faktursy'),
        'username' => Env::get('DB_USERNAME', 'root'),
        'password' => Env::get('DB_PASSWORD', ''),
    ],
    'mail' => [
        'host' => Env::get('MAIL_HOST', 'localhost'),
        'port' => Env::getInt('MAIL_PORT', 587),
        'username' => Env::get('MAIL_USERNAME', ''),
        'password' => Env::get('MAIL_PASSWORD', ''),
        'encryption' => Env::get('MAIL_ENCRYPTION', 'tls'),
        'from_address' => Env::get('MAIL_FROM_ADDRESS', 'faktury@example.com'),
        'from_name' => Env::get('MAIL_FROM_NAME', 'Faktursy'),
    ],
];
