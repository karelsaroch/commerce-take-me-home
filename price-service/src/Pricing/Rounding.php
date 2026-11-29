<?php

declare(strict_types=1);

namespace App\Pricing;

use InvalidArgumentException;
use RoundingMode;

/** The one place where money is rounded: half away from zero to a whole minor unit, in bcmath, never in floats. */
final class Rounding
{
    /**
     * `$numerator / $denominator` (integers or decimal strings), rounded half away from zero.
     *
     * One decimal of the quotient is enough: bcdiv truncates toward zero, and truncating never moves a value
     * across .5 (2.4999… stays below 2.5, 2.5000…1 stays at or above it), for negative values too.
     *
     * @param numeric-string $numerator
     * @param numeric-string $denominator not zero
     */
    public static function divide(string $numerator, string $denominator): int
    {
        $rounded = bcround(bcdiv($numerator, $denominator, 1), 0, RoundingMode::HalfAwayFromZero);

        if (bccomp($rounded, (string) PHP_INT_MAX) > 0 || bccomp($rounded, (string) PHP_INT_MIN) < 0) {
            throw new InvalidArgumentException('The amount does not fit into an integer.');
        }

        return (int) $rounded;
    }

    /** `$percent` % of `$amountMinor`, rounded. Percent values are whole integers. */
    public static function percentOf(int $amountMinor, int $percent): int
    {
        return self::divide(bcmul((string) $amountMinor, (string) $percent), '100');
    }
}
