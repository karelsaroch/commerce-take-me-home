<?php

declare(strict_types=1);

namespace App\Pricing;

enum CouponRejectionReason: string
{
    case Unknown = 'UNKNOWN';
    case NotYetValid = 'NOT_YET_VALID';
    case Expired = 'EXPIRED';
    case ProductMismatch = 'PRODUCT_MISMATCH';
    case MinOrder = 'MIN_ORDER';
}
