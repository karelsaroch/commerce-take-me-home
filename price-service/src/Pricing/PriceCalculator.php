<?php

declare(strict_types=1);

namespace App\Pricing;

/**
 * The pricing rules of the task, in their order. A pure function: the caller fetches the data, picks the
 * active product discount and validates the coupon. Discount amounts are positive here and become negative
 * line amounts only in QuoteLine.
 */
final readonly class PriceCalculator
{
    private const int VIP_PERCENT = 5;

    public function __construct(private DiscountCalculator $discounts)
    {
    }

    public function price(PricingInput $in): PricingResult
    {
        $base = $in->basePriceMinor;

        // 1. Both candidates are computed against the base, never one after the other.
        $productAmount = $in->productDiscount === null
            ? null
            : $this->discounts->amount($in->productDiscount, $base, $in->currency, $in->rates);
        $couponAmount = $in->validCoupon === null
            ? null
            : $this->discounts->amount($in->validCoupon->discount, $base, $in->currency, $in->rates);

        // 2. Only the higher discount applies; on a tie the product discount wins.
        $productWins = $productAmount !== null && ($couponAmount === null || $productAmount >= $couponAmount);
        $applied = $productWins ? $productAmount : ($couponAmount ?? 0);

        // 3. vip: 5 % of what is left after the applied discount.
        $segmentAmount = $in->segment === Segment::Vip ? Rounding::percentOf($base - $applied, self::VIP_PERCENT) : 0;

        // 4. Lines in contract order; the total (sum of applied lines, floored at 0) is in PricingResult.
        $lines = [QuoteLine::base($base)];
        if ($in->productDiscount !== null && $productAmount !== null) {
            $label = 'Product discount ' . self::describe($in->productDiscount);
            $lines[] = QuoteLine::discount(QuoteLineKind::ProductDiscount, $label, $productAmount, $productWins);
        }
        if ($in->validCoupon !== null && $couponAmount !== null) {
            $coupon = $in->validCoupon;
            $label = sprintf('Coupon %s (%s)', $coupon->code, self::describe($coupon->discount));
            $lines[] = QuoteLine::discount(QuoteLineKind::Coupon, $label, $couponAmount, !$productWins, $coupon->code);
        }
        if ($segmentAmount > 0) {
            $label = sprintf('VIP %d %%', self::VIP_PERCENT);
            $lines[] = QuoteLine::discount(QuoteLineKind::Segment, $label, $segmentAmount, true);
        }

        return new PricingResult($lines);
    }

    /** "10 %" or "12.00 USD"; formatted from the integer, never through a float. */
    private static function describe(Discount $discount): string
    {
        return match ($discount->kind) {
            DiscountKind::Percent => sprintf('%d %%', $discount->value),
            DiscountKind::Fixed => sprintf(
                '%d.%02d %s',
                intdiv($discount->value, 100),
                $discount->value % 100,
                $discount->fixedCurrency()->value,
            ),
        };
    }
}
