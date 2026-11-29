<?php

declare(strict_types=1);

namespace App\Pricing;

/** One line of a quote. `amountMinor` is positive on the base line and zero or negative on discounts. */
final readonly class QuoteLine
{
    private function __construct(
        public QuoteLineType $type,
        public ?QuoteLineKind $kind,
        public ?string $code,
        public string $label,
        public int $amountMinor,
        public bool $applied,
    ) {
    }

    public static function base(int $amountMinor): self
    {
        return new self(QuoteLineType::Base, null, null, 'Base price', $amountMinor, true);
    }

    /** @param int $discountMinor the amount taken off, as a positive number */
    public static function discount(
        QuoteLineKind $kind,
        string $label,
        int $discountMinor,
        bool $applied,
        ?string $code = null,
    ): self {
        return new self(QuoteLineType::Discount, $kind, $code, $label, -$discountMinor, $applied);
    }
}
