<?php

declare(strict_types=1);

namespace App\Pricing;

final readonly class Customer
{
    public function __construct(
        public string $id,
        public string $email,
        public Segment $segment,
    ) {
    }
}
