<?php

declare(strict_types=1);

namespace App;

use RuntimeException;

final class View
{
    public function __construct(
        private readonly string $templatesDir,
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    public function render(string $template, array $data = [], ?string $layout = 'layout'): string
    {
        $content = $this->renderPartial($template, $data);

        if ($layout === null) {
            return $content;
        }

        return $this->renderPartial($layout, array_merge($data, ['content' => $content]));
    }

    /**
     * @param array<string, mixed> $data
     */
    public function renderPartial(string $template, array $data = []): string
    {
        $path = $this->templatesDir . '/' . ltrim($template, '/') . '.php';
        if (!is_file($path)) {
            throw new RuntimeException('Template not found: ' . $template);
        }

        extract($data, EXTR_SKIP);

        ob_start();
        require $path;
        $output = ob_get_clean();

        return is_string($output) ? $output : '';
    }

    public static function e(string|int|float|null $value): string
    {
        return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    public static function csrfToken(): string
    {
        if (!isset($_SESSION['_csrf']) || !is_string($_SESSION['_csrf'])) {
            $_SESSION['_csrf'] = bin2hex(random_bytes(32));
        }

        return $_SESSION['_csrf'];
    }

    public static function verifyCsrf(string $token): bool
    {
        $expected = $_SESSION['_csrf'] ?? null;
        return is_string($expected) && $token !== '' && hash_equals($expected, $token);
    }
}
