<?php

declare(strict_types=1);

namespace App\Pricing;

/** Every currency in this domain has two decimal places. */
enum Currency: string
{
    case USD = 'USD';
    case EUR = 'EUR';
    case CZK = 'CZK';
    case GBP = 'GBP';
}
