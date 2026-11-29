<?php

declare(strict_types=1);

namespace App\Pricing;

use InvalidArgumentException;

/**
 * The one place where money is rounded: half away from zero to a whole minor unit.
 *
 * Works on an exact fraction of integers (bcmath, no floats and no fixed division scale), so a value
 * that is exactly .5 is always recognised as such.
 */
final class Rounding
{
    /**
     * @param numeric-string $numerator   an integer
     * @param numeric-string $denominator a positive integer
     */
    public static function divide(string $numerator, string $denominator): int
    {
        if (preg_match('/^-?\d+$/', $numerator) !== 1 || preg_match('/^\d+$/', $denominator) !== 1) {
            throw new InvalidArgumentException('Rounding works on integers only.');
        }
        if (bccomp($denominator, '0') <= 0) {
            throw new InvalidArgumentException('The denominator must be positive.');
        }

        $quotient = bcdiv($numerator, $denominator, 0); // truncates toward zero
        $remainder = ltrim(bcmod($numerator, $denominator, 0), '-');
        if (bccomp(bcmul($remainder, '2'), $denominator) >= 0) {
            $quotient = bcadd($quotient, str_starts_with($numerator, '-') ? '-1' : '1');
        }

        if (bccomp($quotient, (string) PHP_INT_MAX) > 0 || bccomp($quotient, (string) PHP_INT_MIN) < 0) {
            throw new InvalidArgumentException('The amount does not fit into an integer.');
        }

        return (int) $quotient;
    }

    /** `$percent` % of `$amountMinor`, rounded. Percent values are whole integers. */
    public static function percentOf(int $amountMinor, int $percent): int
    {
        return self::divide(bcmul((string) $amountMinor, (string) $percent), '100');
    }
}
