<?php

declare(strict_types=1);

namespace App\Presentation\Request;

use App\Domain\Enum\Currency;
use OpenApi\Attributes as OA;
use Symfony\Component\Validator\Constraints as Assert;

final readonly class CreateOrderRequest
{
    public function __construct(
        #[Assert\NotBlank]
        #[Assert\Length(max: 64)]
        #[OA\Property(description: 'Customer id as known to IMS. Not checked against IMS by CAPI.', example: 'cus_001')]
        public string $customerId,
        #[Assert\NotBlank]
        #[Assert\Length(max: 40)]
        #[OA\Property(description: 'Must be an existing product.', example: 'prod_003')]
        public string $productId,
        public Currency $currency,
        #[Assert\Length(min: 1, max: 64)]
        #[OA\Property(description: 'Optional coupon code, passed to the price service as is.', example: 'SAVE15')]
        public ?string $couponCode = null,
    ) {
    }
}
