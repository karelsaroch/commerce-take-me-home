<?php

declare(strict_types=1);

namespace App\Pricing;

use DateTimeImmutable;

/**
 * Whether a coupon is valid for a quote. The checks run in the order the contract lists them and the
 * first failing one is the reason; `null` means the coupon is valid.
 */
final readonly class CouponValidator
{
    /** @param ?Coupon $coupon null when capi does not know the code */
    public function validate(
        ?Coupon $coupon,
        string $productId,
        int $baseMinor,
        Currency $quoteCurrency,
        DateTimeImmutable $quotedAt,
        ExchangeRates $rates,
    ): ?CouponRejectionReason {
        if ($coupon === null) {
            return CouponRejectionReason::Unknown;
        }
        // Both bounds are inclusive.
        if ($quotedAt < $coupon->validFrom) {
            return CouponRejectionReason::NotYetValid;
        }
        if ($quotedAt > $coupon->validTo) {
            return CouponRejectionReason::Expired;
        }
        if ($coupon->productIds !== [] && !in_array($productId, $coupon->productIds, true)) {
            return CouponRejectionReason::ProductMismatch;
        }
        if (
            $coupon->minOrderMinor !== null
            && $coupon->minOrderCurrency !== null
            && $baseMinor < $rates->convert($coupon->minOrderMinor, $coupon->minOrderCurrency, $quoteCurrency)
        ) {
            return CouponRejectionReason::MinOrder;
        }

        return null;
    }
}
