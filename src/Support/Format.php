<?php

declare(strict_types=1);

namespace App\Support;

use DateTimeImmutable;

final class Format
{
    public static function money(float|int|string|null $amount): string
    {
        $numeric = is_numeric($amount) ? (float) $amount : 0.0;
        return number_format($numeric, 2, ',', ' ') . ' zł';
    }

    public static function date(?string $date): string
    {
        if ($date === null || trim($date) === '') {
            return '—';
        }
        $ts = strtotime($date);
        return $ts !== false ? date('d.m.Y', $ts) : $date;
    }

    public static function dateTime(?string $dateTime): string
    {
        if ($dateTime === null || trim($dateTime) === '') {
            return '—';
        }
        $ts = strtotime($dateTime);
        return $ts !== false ? date('d.m.Y H:i', $ts) : $dateTime;
    }

    /**
     * @return array{label: string, tone: 'danger'|'warning'|'info'|'muted'}
     */
    public static function relativeDateBadge(?string $date): array
    {
        if ($date === null || trim($date) === '') {
            return ['label' => 'Brak terminu', 'tone' => 'muted'];
        }

        try {
            $today = new DateTimeImmutable('today');
            $target = new DateTimeImmutable(substr($date, 0, 10));
        } catch (\Exception) {
            return ['label' => $date, 'tone' => 'muted'];
        }

        $diff = (int) $today->diff($target)->format('%r%a');

        if ($diff < 0) {
            $days = abs($diff);
            return [
                'label' => $days === 1 ? 'spóźnione 1 dzień' : sprintf('spóźnione %d dni', $days),
                'tone' => 'danger',
            ];
        }

        if ($diff === 0) {
            return ['label' => 'dzisiaj', 'tone' => 'warning'];
        }

        if ($diff === 1) {
            return ['label' => 'jutro', 'tone' => 'warning'];
        }

        if ($diff <= 7) {
            return ['label' => sprintf('za %d dni', $diff), 'tone' => 'warning'];
        }

        return ['label' => sprintf('za %d dni', $diff), 'tone' => 'info'];
    }
}
