<?php

declare(strict_types=1);

namespace App\Pricing;

enum QuoteLineType: string
{
    case Base = 'base';
    case Discount = 'discount';
}
