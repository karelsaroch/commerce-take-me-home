<?php

declare(strict_types=1);

namespace App\Domain\Service;

final readonly class RefundOutcome
{
    public function __construct(
        public int $statusCode,
        public string $body,
        public bool $replayed,
    ) {
    }
}
