<?php

declare(strict_types=1);

namespace App\Presentation\Response;

use App\Domain\Entity\Coupon;
use DateTimeZone;
use OpenApi\Attributes as OA;

final readonly class CouponResponse
{
    /**
     * @param list<string> $productIds
     */
    public function __construct(
        #[OA\Property(example: 'SAVE15')]
        public string $code,
        #[OA\Property(enum: ['percent', 'fixed'])]
        public string $kind,
        #[OA\Property(description: '`percent`: whole percent (15 = 15 %). `fixed`: amount in minor units of `currency`.', example: 15)]
        public int $value,
        #[OA\Property(description: 'Currency of a `fixed` value and of `minOrderMinor`. Null for a percent coupon without a minimum order. May differ from the quote currency.', enum: ['USD', 'EUR', 'CZK', 'GBP'], nullable: true)]
        public ?string $currency,
        #[OA\Property(description: 'Inclusive.', format: 'date-time')]
        public string $validFrom,
        #[OA\Property(description: 'Inclusive.', format: 'date-time')]
        public string $validTo,
        #[OA\Property(description: 'Products the coupon applies to. Empty means any product.', type: 'array', items: new OA\Items(type: 'string', example: 'prod_003'))]
        public array $productIds,
        #[OA\Property(description: 'Minimum base price (product price in the quote currency) for the coupon to apply, in minor units of `currency`, converted when the quote currency differs. Null means no minimum.', nullable: true, example: 10000)]
        public ?int $minOrderMinor,
    ) {
    }

    public static function fromEntity(Coupon $coupon): self
    {
        return new self(
            $coupon->getCode(),
            $coupon->getKind()->value,
            $coupon->getValue(),
            $coupon->getCurrency()?->value,
            $coupon->getValidFrom()->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d\TH:i:sp'),
            $coupon->getValidTo()->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d\TH:i:sp'),
            $coupon->getProductIds(),
            $coupon->getMinOrderMinor(),
        );
    }
}
