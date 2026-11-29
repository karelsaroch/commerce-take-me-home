<?php

declare(strict_types=1);

namespace App\Quote;

use App\Pricing\CouponRejectionReason;

final readonly class CouponRejection
{
    /** @param string $code the couponCode from the request, unchanged */
    public function __construct(
        public string $code,
        public CouponRejectionReason $reason,
    ) {
    }
}
