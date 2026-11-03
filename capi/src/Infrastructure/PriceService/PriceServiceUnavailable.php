<?php

declare(strict_types=1);

namespace App\Infrastructure\PriceService;

use RuntimeException;

/**
 * The price service did not answer, answered non-2xx, or answered something that is not a quote.
 */
final class PriceServiceUnavailable extends RuntimeException
{
}
