<?php

declare(strict_types=1);

namespace App\Pricing;

use InvalidArgumentException;

/**
 * capi exchange rates: `rates[X]` is how many units of X buy one USD, as a decimal string.
 * USD itself is the base and is always 1.
 */
final readonly class ExchangeRates
{
    /** @var array<string, numeric-string> currency code => positive decimal string */
    private array $rates;

    /**
     * @param array<string, string> $rates every non-USD currency must be present; unknown codes are ignored
     */
    public function __construct(array $rates)
    {
        $known = ['USD' => '1'];
        foreach (Currency::cases() as $currency) {
            if ($currency === Currency::USD) {
                continue;
            }
            $rate = $rates[$currency->value] ?? null;
            if (
                $rate === null
                || preg_match('/^\d+(\.\d+)?$/', $rate) !== 1
                || !is_numeric($rate)
                || bccomp($rate, '0', 20) <= 0
            ) {
                throw new InvalidArgumentException(sprintf('No valid exchange rate for %s.', $currency->value));
            }
            $known[$currency->value] = $rate;
        }
        $this->rates = $known;
    }

    /** Converts an amount in minor units, rounded half away from zero to a whole minor unit. */
    public function convert(int $amountMinor, Currency $from, Currency $to): int
    {
        if ($from === $to) {
            return $amountMinor;
        }

        // amount / rate[from] * rate[to]: multiply first, with every decimal of the rate kept, so only the
        // division (in Rounding) can leave a remainder.
        $rateTo = $this->rates[$to->value];
        $scaled = bcmul((string) $amountMinor, $rateTo, self::decimals($rateTo));

        return Rounding::divide($scaled, $this->rates[$from->value]);
    }

    private static function decimals(string $decimal): int
    {
        $dot = strpos($decimal, '.');

        return $dot === false ? 0 : strlen($decimal) - $dot - 1;
    }
}
