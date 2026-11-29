<?php

declare(strict_types=1);

namespace App\Pricing;

use InvalidArgumentException;

final readonly class Product
{
    /** @param array<string, int> $prices minor units per currency code; capi sets one for every currency */
    public function __construct(
        public string $id,
        private array $prices,
    ) {
        foreach (Currency::cases() as $currency) {
            $price = $prices[$currency->value] ?? null;
            if ($price === null || $price < 0) {
                throw new InvalidArgumentException(sprintf('Product %s has no valid %s price.', $id, $currency->value));
            }
        }
    }

    /** The price is set per currency in capi, not converted. */
    public function priceIn(Currency $currency): int
    {
        return $this->prices[$currency->value];
    }
}
