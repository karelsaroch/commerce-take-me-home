<?php

declare(strict_types=1);

namespace App\Quote;

use App\Pricing\Currency;
use App\Pricing\PricingResult;
use App\Pricing\QuoteLine;
use DateTimeImmutable;
use DateTimeZone;

final readonly class Quote
{
    /** Discounts and coupons are checked against this instant; always UTC. */
    public DateTimeImmutable $createdAt;

    public function __construct(
        public string $id,
        public string $customerId,
        public string $productId,
        public Currency $currency,
        DateTimeImmutable $createdAt,
        public PricingResult $pricing,
        public ?CouponRejection $couponRejection,
    ) {
        $this->createdAt = $createdAt->setTimezone(new DateTimeZone('UTC'));
    }

    /**
     * The contract's Quote body. Optional fields are left out rather than sent as null.
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        $quote = [
            'id' => $this->id,
            'customerId' => $this->customerId,
            'productId' => $this->productId,
            'currency' => $this->currency->value,
            'createdAt' => $this->createdAt->format('Y-m-d\TH:i:s\Z'),
            'lines' => array_map(self::line(...), $this->pricing->lines),
            'totalMinor' => $this->pricing->totalMinor,
        ];
        if ($this->couponRejection !== null) {
            $quote['couponRejection'] = [
                'code' => $this->couponRejection->code,
                'reason' => $this->couponRejection->reason->value,
            ];
        }

        return $quote;
    }

    /** @return array<string, mixed> */
    private static function line(QuoteLine $line): array
    {
        $array = ['type' => $line->type->value];
        if ($line->kind !== null) {
            $array['kind'] = $line->kind->value;
        }
        if ($line->code !== null) {
            $array['code'] = $line->code;
        }

        return $array + ['label' => $line->label, 'amountMinor' => $line->amountMinor, 'applied' => $line->applied];
    }
}
