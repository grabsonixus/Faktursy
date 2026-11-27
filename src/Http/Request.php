<?php

declare(strict_types=1);

namespace App\Http;

final class Request
{
    /**
     * @param array<string, mixed> $query
     * @param array<string, mixed> $post
     * @param array<string, string> $cookies
     * @param array<string, mixed> $files
     */
    public function __construct(
        public readonly string $method,
        public readonly string $path,
        public readonly array $query,
        public readonly array $post,
        public readonly array $cookies,
        public readonly array $files,
        public readonly string $userAgent,
    ) {
    }

    public static function capture(): self
    {
        $method = strtoupper(is_string($_SERVER['REQUEST_METHOD'] ?? null) ? $_SERVER['REQUEST_METHOD'] : 'GET');
        $rawUri = is_string($_SERVER['REQUEST_URI'] ?? null) ? $_SERVER['REQUEST_URI'] : '/';
        $parsedPath = parse_url($rawUri, PHP_URL_PATH);
        $path = is_string($parsedPath) && $parsedPath !== '' ? $parsedPath : '/';

        if ($path !== '/') {
            $path = rtrim($path, '/');
        }

        /** @var array<string, string> $cookies */
        $cookies = [];
        foreach ($_COOKIE as $k => $v) {
            if (is_string($k) && is_string($v)) {
                $cookies[$k] = $v;
            }
        }

        $userAgent = is_string($_SERVER['HTTP_USER_AGENT'] ?? null) ? $_SERVER['HTTP_USER_AGENT'] : '';

        return new self($method, $path, $_GET, $_POST, $cookies, $_FILES, $userAgent);
    }

    public function inputString(string $key, string $default = ''): string
    {
        $value = $this->post[$key] ?? null;
        return is_string($value) ? trim($value) : $default;
    }

    public function inputRaw(string $key, string $default = ''): string
    {
        $value = $this->post[$key] ?? null;
        return is_string($value) ? $value : $default;
    }

    public function inputInt(string $key, int $default = 0): int
    {
        $value = $this->post[$key] ?? null;
        if (is_int($value)) {
            return $value;
        }
        if (is_string($value) && trim($value) !== '' && is_numeric(trim($value))) {
            return (int) trim($value);
        }
        return $default;
    }

    public function inputFloat(string $key, float $default = 0.0): float
    {
        $raw = $this->inputString($key, '');
        if ($raw === '') {
            return $default;
        }
        $normalized = str_replace([' ', ','], ['', '.'], $raw);
        return is_numeric($normalized) ? (float) $normalized : $default;
    }

    public function inputBool(string $key): bool
    {
        $value = $this->post[$key] ?? null;
        if (is_bool($value)) {
            return $value;
        }
        if (is_string($value)) {
            return in_array(strtolower(trim($value)), ['1', 'true', 'yes', 'on'], true);
        }
        return false;
    }

    public function queryString(string $key, string $default = ''): string
    {
        $value = $this->query[$key] ?? null;
        return is_string($value) ? trim($value) : $default;
    }

    public function queryInt(string $key, int $default = 0): int
    {
        $value = $this->query[$key] ?? null;
        if (is_int($value)) {
            return $value;
        }
        if (is_string($value) && trim($value) !== '' && is_numeric(trim($value))) {
            return (int) trim($value);
        }
        return $default;
    }

    /**
     * @return array{name: string, type: string, tmp_name: string, error: int, size: int}|null
     */
    public function file(string $key): ?array
    {
        $file = $this->files[$key] ?? null;
        if (!is_array($file)) {
            return null;
        }
        if (
            !is_string($file['name'] ?? null)
            || !is_string($file['tmp_name'] ?? null)
            || !is_int($file['error'] ?? null)
            || !is_int($file['size'] ?? null)
        ) {
            return null;
        }

        return [
            'name' => $file['name'],
            'type' => is_string($file['type'] ?? null) ? $file['type'] : '',
            'tmp_name' => $file['tmp_name'],
            'error' => $file['error'],
            'size' => $file['size'],
        ];
    }

    public function isHtmx(): bool
    {
        return (is_string($_SERVER['HTTP_HX_REQUEST'] ?? null) && $_SERVER['HTTP_HX_REQUEST'] === 'true');
    }
}
