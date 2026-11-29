<?php

declare(strict_types=1);

namespace App\Pricing;

use DateTimeImmutable;
use InvalidArgumentException;

final readonly class Coupon
{
    /**
     * @param list<string> $productIds    empty means any product
     * @param ?int         $minOrderMinor minimum base, in minor units of `$minOrderCurrency`
     */
    public function __construct(
        public string $code,
        public DiscountInterface $discount,
        public DateTimeImmutable $validFrom,
        public DateTimeImmutable $validTo,
        public array $productIds,
        public ?int $minOrderMinor,
        public ?Currency $minOrderCurrency,
    ) {
        // capi leaves the currency out only for a percent coupon without a minimum order. Rather than
        // guess a currency, treat anything else as bad upstream data.
        if ($minOrderMinor !== null && $minOrderCurrency === null) {
            throw new InvalidArgumentException(sprintf('Coupon %s has a minimum order without a currency.', $code));
        }
    }
}
