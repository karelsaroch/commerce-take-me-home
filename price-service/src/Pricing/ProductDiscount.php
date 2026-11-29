<?php

declare(strict_types=1);

namespace App\Pricing;

use DateTimeImmutable;

final readonly class ProductDiscount
{
    public function __construct(
        public DiscountInterface $discount,
        public DateTimeImmutable $validFrom,
        public DateTimeImmutable $validTo,
    ) {
    }

    /** Both bounds inclusive. */
    public function isActiveAt(DateTimeImmutable $at): bool
    {
        return $at >= $this->validFrom && $at <= $this->validTo;
    }

    /**
     * capi returns past and future discounts too and guarantees at most one active at any moment;
     * should it break that promise, the first one wins.
     *
     * @param list<self> $discounts
     */
    public static function activeAt(array $discounts, DateTimeImmutable $at): ?self
    {
        foreach ($discounts as $discount) {
            if ($discount->isActiveAt($at)) {
                return $discount;
            }
        }

        return null;
    }
}
