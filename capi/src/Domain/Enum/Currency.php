<?php

declare(strict_types=1);

namespace App\Domain\Enum;

enum Currency: string
{
    case USD = 'USD';
    case EUR = 'EUR';
    case CZK = 'CZK';
    case GBP = 'GBP';

    /**
     * Units of this currency per 1 USD, as a decimal string. Static on purpose: the take-home needs
     * stable numbers, not a live feed.
     */
    public function ratePerUsd(): string
    {
        return match ($this) {
            self::USD => '1.000000',
            self::EUR => '0.918400',
            self::CZK => '23.157000',
            self::GBP => '0.784200',
        };
    }
}
