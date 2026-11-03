<?php

declare(strict_types=1);

namespace App\Domain\Enum;

/**
 * `percent`: value is a whole percentage (10 = 10 %). `fixed`: value is an amount in minor units of the given currency.
 */
enum DiscountKind: string
{
    case Percent = 'percent';
    case Fixed = 'fixed';
}
