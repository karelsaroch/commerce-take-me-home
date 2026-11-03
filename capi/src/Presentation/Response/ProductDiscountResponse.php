<?php

declare(strict_types=1);

namespace App\Presentation\Response;

use App\Domain\Entity\ProductDiscount;
use DateTimeZone;
use OpenApi\Attributes as OA;

final readonly class ProductDiscountResponse
{
    public function __construct(
        #[OA\Property(example: 'pd_002')]
        public string $id,
        #[OA\Property(example: 'prod_003')]
        public string $productId,
        #[OA\Property(enum: ['percent', 'fixed'])]
        public string $kind,
        #[OA\Property(description: '`percent`: whole percent (10 = 10 %). `fixed`: amount in minor units of `currency`.', example: 10)]
        public int $value,
        #[OA\Property(description: 'Set only for `fixed`. May differ from the quote currency.', enum: ['USD', 'EUR', 'CZK', 'GBP'], nullable: true)]
        public ?string $currency,
        #[OA\Property(description: 'Inclusive.', format: 'date-time')]
        public string $validFrom,
        #[OA\Property(description: 'Inclusive.', format: 'date-time')]
        public string $validTo,
    ) {
    }

    public static function fromEntity(ProductDiscount $discount): self
    {
        return new self(
            $discount->getId(),
            $discount->getProductId(),
            $discount->getKind()->value,
            $discount->getValue(),
            $discount->getCurrency()?->value,
            $discount->getValidFrom()->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d\TH:i:sp'),
            $discount->getValidTo()->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d\TH:i:sp'),
        );
    }
}
