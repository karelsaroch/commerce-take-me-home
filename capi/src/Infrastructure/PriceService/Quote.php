<?php

declare(strict_types=1);

namespace App\Infrastructure\PriceService;

/**
 * The parts of a price-service quote that CAPI stores on an order. Lines are kept exactly as returned.
 */
final readonly class Quote
{
    /**
     * @param list<array<string, mixed>> $lines
     */
    public function __construct(
        public string $id,
        public int $totalMinor,
        public array $lines,
    ) {
    }
}
