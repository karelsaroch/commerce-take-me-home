<?php

declare(strict_types=1);

namespace App\Pricing;

use InvalidArgumentException;

final readonly class PercentDiscount implements DiscountInterface
{
    /** @param int $percent whole percent, 15 = 15 % */
    public function __construct(public int $percent)
    {
        if ($percent < 0) {
            throw new InvalidArgumentException('A discount cannot be negative.');
        }
    }

    public function amountOff(int $baseMinor, Currency $quoteCurrency, ExchangeRates $rates): int
    {
        return Rounding::percentOf($baseMinor, $this->percent);
    }

    public function describe(): string
    {
        return sprintf('%d %%', $this->percent);
    }
}
