<?php

declare(strict_types=1);

namespace App\Pricing;

enum DiscountKind: string
{
    case Percent = 'percent';
    case Fixed = 'fixed';
}
