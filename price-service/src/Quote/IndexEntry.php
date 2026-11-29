<?php

declare(strict_types=1);

namespace App\Quote;

use DateTimeImmutable;

/** One quote in the listing index of QuoteRepository. */
final readonly class IndexEntry
{
    public function __construct(
        public string $quoteId,
        public string $customerId,
        public DateTimeImmutable $createdAt,
    ) {
    }
}
