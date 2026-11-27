<?php

declare(strict_types=1);

namespace App;

final class Bootstrap
{
    /**
     * @return array<string, mixed>
     */
    public static function init(string $basePath): array
    {
        $composerAutoload = $basePath . '/vendor/autoload.php';
        if (is_file($composerAutoload)) {
            require_once $composerAutoload;
        } else {
            self::registerFallbackAutoloader($basePath . '/src');
        }

        Env::load($basePath . '/.env');

        /** @var array<string, mixed> $config */
        $config = require $basePath . '/config/app.php';

        $timezone = is_string($config['timezone'] ?? null) ? $config['timezone'] : 'Europe/Warsaw';
        date_default_timezone_set($timezone);

        if (PHP_SAPI !== 'cli' && session_status() !== PHP_SESSION_ACTIVE) {
            $secure = ($config['session_cookie_secure'] ?? false) === true;
            session_set_cookie_params([
                'lifetime' => 0,
                'path' => '/',
                'secure' => $secure,
                'httponly' => true,
                'samesite' => 'Lax',
            ]);
            session_start();
        }

        return $config;
    }

    private static function registerFallbackAutoloader(string $srcDir): void
    {
        spl_autoload_register(static function (string $class) use ($srcDir): void {
            $prefix = 'App\\';
            if (!str_starts_with($class, $prefix)) {
                return;
            }

            $relativeClass = substr($class, strlen($prefix));
            $file = $srcDir . '/' . str_replace('\\', '/', $relativeClass) . '.php';

            if (is_file($file)) {
                require_once $file;
            }
        });
    }
}
