<?php

declare(strict_types=1);

namespace App\Pricing;

use InvalidArgumentException;
use LogicException;

/**
 * A product discount or a coupon value: a whole percent, or a fixed amount in minor units of `currency`.
 */
final readonly class Discount
{
    private function __construct(
        public DiscountKind $kind,
        public int $value,
        public ?Currency $currency,
    ) {
        if ($value < 0) {
            throw new InvalidArgumentException('A discount cannot be negative.');
        }
    }

    public static function percent(int $percent): self
    {
        return new self(DiscountKind::Percent, $percent, null);
    }

    public static function fixed(int $amountMinor, Currency $currency): self
    {
        return new self(DiscountKind::Fixed, $amountMinor, $currency);
    }

    /** The currency of a fixed discount. Guaranteed by fixed(); never guessed. */
    public function fixedCurrency(): Currency
    {
        return $this->currency ?? throw new LogicException('A percent discount has no currency.');
    }
}
