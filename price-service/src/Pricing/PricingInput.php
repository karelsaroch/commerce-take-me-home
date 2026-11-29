<?php

declare(strict_types=1);

namespace App\Pricing;

/** Everything a price needs, already fetched and checked: no I/O and no clock behind it. */
final readonly class PricingInput
{
    /**
     * @param int      $basePriceMinor  the product price in `$currency`
     * @param ?Discount $productDiscount the product discount active at quote time
     * @param ?Coupon   $validCoupon     a coupon that passed the CouponValidator
     */
    public function __construct(
        public Currency $currency,
        public int $basePriceMinor,
        public ?Discount $productDiscount,
        public ?Coupon $validCoupon,
        public Segment $segment,
        public ExchangeRates $rates,
    ) {
    }
}
