<?php

declare(strict_types=1);

namespace App\Support;

final class Flash
{
    public static function success(string $message): void
    {
        $_SESSION['_flash'][] = ['type' => 'success', 'message' => $message];
    }

    public static function error(string $message): void
    {
        $_SESSION['_flash'][] = ['type' => 'error', 'message' => $message];
    }

    /**
     * @return list<array{type: string, message: string}>
     */
    public static function pull(): array
    {
        $raw = $_SESSION['_flash'] ?? [];
        unset($_SESSION['_flash']);

        if (!is_array($raw)) {
            return [];
        }

        /** @var list<array{type: string, message: string}> $items */
        $items = [];
        foreach ($raw as $item) {
            if (is_array($item) && is_string($item['type'] ?? null) && is_string($item['message'] ?? null)) {
                $items[] = ['type' => $item['type'], 'message' => $item['message']];
            }
        }

        return $items;
    }
}
