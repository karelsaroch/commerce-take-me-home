<?php

declare(strict_types=1);

namespace App\Quote;

use DateTimeImmutable;

/** What an X-Request-Id was first used for. */
final readonly class StoredRequest
{
    public function __construct(
        public string $fingerprint,
        public string $quoteId,
        public DateTimeImmutable $at,
    ) {
    }
}
