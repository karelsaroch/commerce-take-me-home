<?php

declare(strict_types=1);

namespace App\Tests\Unit\Pricing;

use App\Pricing\ExchangeRates;

final class Fixtures
{
    /** The rates from the capi contract example. */
    public static function rates(): ExchangeRates
    {
        return new ExchangeRates(['EUR' => '0.918400', 'CZK' => '23.157000', 'GBP' => '0.784200']);
    }
}
