<?php

declare(strict_types=1);

namespace App\Pricing;

use InvalidArgumentException;

final readonly class FixedDiscount implements DiscountInterface
{
    /** @param int $amountMinor in minor units of `$currency`, which may differ from the quote currency */
    public function __construct(
        public int $amountMinor,
        public Currency $currency,
    ) {
        if ($amountMinor < 0) {
            throw new InvalidArgumentException('A discount cannot be negative.');
        }
    }

    public function amountOff(int $baseMinor, Currency $quoteCurrency, ExchangeRates $rates): int
    {
        return $rates->convert($this->amountMinor, $this->currency, $quoteCurrency);
    }

    /** Formatted from the integer, never through a float. */
    public function describe(): string
    {
        return sprintf('%d.%02d %s', intdiv($this->amountMinor, 100), $this->amountMinor % 100, $this->currency->value);
    }
}
