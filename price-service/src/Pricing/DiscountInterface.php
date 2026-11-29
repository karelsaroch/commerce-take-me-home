<?php

declare(strict_types=1);

namespace App\Pricing;

/** A product discount or a coupon value. */
interface DiscountInterface
{
    /**
     * The amount taken off the base, as a positive number in minor units of the quote currency, rounded
     * half away from zero. Not capped: capping at the base is a pricing rule, see PriceCalculator.
     */
    public function amountOff(int $baseMinor, Currency $quoteCurrency, ExchangeRates $rates): int;

    /** For line labels: "10 %" or "12.00 USD". */
    public function describe(): string;
}
