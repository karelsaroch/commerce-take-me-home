<?php

declare(strict_types=1);

namespace App\Pricing;

enum QuoteLineKind: string
{
    case ProductDiscount = 'product_discount';
    case Coupon = 'coupon';
    case Segment = 'segment';
}
