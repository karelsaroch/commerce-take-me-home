<?php

declare(strict_types=1);

namespace App\Presentation\Request;

use OpenApi\Attributes as OA;
use Symfony\Component\Validator\Constraints as Assert;

final readonly class RefundRequest
{
    public function __construct(
        #[Assert\Positive]
        #[OA\Property(description: 'Amount to refund in minor units. At most paid minus already refunded.', example: 5000)]
        public int $amountMinor,
        #[Assert\Regex(pattern: '/^[A-Z]{3}$/', message: 'Must be an ISO 4217 code such as EUR.')]
        #[OA\Property(description: 'ISO 4217 code. Must equal the order currency.', example: 'EUR')]
        public string $currency,
        #[Assert\NotBlank]
        #[Assert\Length(max: 255)]
        #[OA\Property(example: 'Customer request')]
        public string $reason,
    ) {
    }
}
