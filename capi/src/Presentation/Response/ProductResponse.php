<?php

declare(strict_types=1);

namespace App\Presentation\Response;

use App\Domain\Entity\Product;
use App\Domain\Enum\Currency;
use OpenApi\Attributes as OA;

final readonly class ProductResponse
{
    /**
     * @param array<string, int> $prices
     */
    public function __construct(
        #[OA\Property(example: 'prod_003')]
        public string $id,
        #[OA\Property(example: 'Professional plan')]
        public string $name,
        #[OA\Property(
            description: 'Price in minor units per currency. Every product has a price in every currency; prices are set per currency, not converted.',
            properties: [
                new OA\Property(property: 'USD', type: 'integer', example: 19900),
                new OA\Property(property: 'EUR', type: 'integer', example: 18499),
                new OA\Property(property: 'CZK', type: 'integer', example: 479000),
                new OA\Property(property: 'GBP', type: 'integer', example: 15999),
            ],
            type: 'object',
        )]
        public array $prices,
    ) {
    }

    public static function fromEntity(Product $product): self
    {
        $prices = [];
        foreach (Currency::cases() as $currency) {
            $prices[$currency->value] = $product->getPrices()[$currency->value] ?? 0;
        }

        return new self($product->getId(), $product->getName(), $prices);
    }
}
