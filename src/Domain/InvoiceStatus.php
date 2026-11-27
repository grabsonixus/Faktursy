<?php

declare(strict_types=1);

namespace App\Domain;

enum InvoiceStatus: string
{
    case Unpaid = 'unpaid';
    case Paid = 'paid';

    public function label(): string
    {
        return match ($this) {
            self::Unpaid => 'Nieopłacona',
            self::Paid => 'Opłacona',
        };
    }
}
