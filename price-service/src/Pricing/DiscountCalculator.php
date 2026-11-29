<?php

declare(strict_types=1);

namespace App\Pricing;

final readonly class DiscountCalculator
{
    /**
     * The amount a discount takes off the base, as a positive number in the quote currency: a percent of
     * the base, or the fixed amount converted into the quote currency. Never more than the base.
     */
    public function amount(Discount $discount, int $baseMinor, Currency $quoteCurrency, ExchangeRates $rates): int
    {
        $amount = match ($discount->kind) {
            DiscountKind::Percent => Rounding::percentOf($baseMinor, $discount->value),
            DiscountKind::Fixed => $rates->convert($discount->value, $discount->fixedCurrency(), $quoteCurrency),
        };

        return min($amount, $baseMinor);
    }
}
