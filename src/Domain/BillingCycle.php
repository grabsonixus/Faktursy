<?php

declare(strict_types=1);

namespace App\Domain;

use DateTimeImmutable;

enum BillingCycle: string
{
    case Monthly = 'monthly';
    case Quarterly = 'quarterly';
    case Yearly = 'yearly';
    case OneTime = 'one_time';

    public function label(): string
    {
        return match ($this) {
            self::Monthly => 'Miesięczny',
            self::Quarterly => 'Kwartalny',
            self::Yearly => 'Roczny',
            self::OneTime => 'Jednorazowa',
        };
    }

    public function nextInvoiceDate(DateTimeImmutable $lastInvoiceDate): ?DateTimeImmutable
    {
        return match ($this) {
            self::Monthly => $lastInvoiceDate->modify('+1 month'),
            self::Quarterly => $lastInvoiceDate->modify('+3 months'),
            self::Yearly => $lastInvoiceDate->modify('+1 year'),
            self::OneTime => null,
        };
    }
}
