<?php

declare(strict_types=1);

namespace App;

final class Env
{
    /** @var array<string, string> */
    private static array $values = [];

    public static function load(string $filePath): void
    {
        if (!is_file($filePath) || !is_readable($filePath)) {
            return;
        }

        $lines = file($filePath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        if ($lines === false) {
            return;
        }

        foreach ($lines as $line) {
            $trimmed = trim($line);
            if ($trimmed === '' || str_starts_with($trimmed, '#')) {
                continue;
            }

            $separatorPos = strpos($trimmed, '=');
            if ($separatorPos === false) {
                continue;
            }

            $key = trim(substr($trimmed, 0, $separatorPos));
            $rawValue = trim(substr($trimmed, $separatorPos + 1));

            if ($key === '') {
                continue;
            }

            if (
                strlen($rawValue) >= 2
                && (
                    ($rawValue[0] === '"' && $rawValue[strlen($rawValue) - 1] === '"')
                    || ($rawValue[0] === "'" && $rawValue[strlen($rawValue) - 1] === "'")
                )
            ) {
                $rawValue = substr($rawValue, 1, -1);
            }

            self::$values[$key] = $rawValue;
            if (!array_key_exists($key, $_ENV)) {
                $_ENV[$key] = $rawValue;
            }
        }
    }

    public static function get(string $key, string $default = ''): string
    {
        $fromEnv = getenv($key);
        if (is_string($fromEnv)) {
            return $fromEnv;
        }

        if (isset($_ENV[$key]) && is_string($_ENV[$key])) {
            return $_ENV[$key];
        }

        return self::$values[$key] ?? $default;
    }

    public static function getInt(string $key, int $default = 0): int
    {
        $value = self::get($key, '');
        if ($value === '' || !is_numeric($value)) {
            return $default;
        }

        return (int) $value;
    }

    public static function getBool(string $key, bool $default = false): bool
    {
        $value = strtolower(trim(self::get($key, '')));
        if ($value === '') {
            return $default;
        }

        return in_array($value, ['1', 'true', 'yes', 'on'], true);
    }
}
