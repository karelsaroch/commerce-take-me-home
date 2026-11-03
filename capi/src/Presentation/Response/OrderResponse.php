<?php

declare(strict_types=1);

namespace App\Presentation\Response;

use App\Domain\Entity\Order;
use DateTimeZone;
use OpenApi\Attributes as OA;

final readonly class OrderResponse
{
    /**
     * @param list<array<string, mixed>> $lines
     */
    public function __construct(
        #[OA\Property(format: 'uuid')]
        public string $id,
        #[OA\Property(example: 'cus_001')]
        public string $customerId,
        #[OA\Property(example: 'prod_003')]
        public string $productId,
        #[OA\Property(enum: ['USD', 'EUR', 'CZK', 'GBP'])]
        public string $currency,
        #[OA\Property(description: 'Coupon code the order was placed with, as sent by the client. It may have been rejected; the lines tell.', nullable: true, example: 'SAVE15')]
        public ?string $couponCode,
        #[OA\Property(description: 'Quote id returned by the price service. Null for historical orders placed before the price service existed.', nullable: true, example: 'q_7f3a9c')]
        public ?string $quoteId,
        #[OA\Property(description: 'Order total in minor units of `currency`, as quoted by the price service.', example: 17311)]
        public int $totalMinor,
        #[OA\Property(
            description: 'Quote lines as the price service returned them, stored without validation.',
            type: 'array',
            items: new OA\Items(ref: '#/components/schemas/OrderLine'),
        )]
        public array $lines,
        #[OA\Property(enum: ['placed', 'cancelled'])]
        public string $status,
        #[OA\Property(format: 'date-time')]
        public string $createdAt,
    ) {
    }

    public static function fromEntity(Order $order): self
    {
        return new self(
            $order->getId(),
            $order->getCustomerId(),
            $order->getProductId(),
            $order->getCurrency()->value,
            $order->getCouponCode(),
            $order->getQuoteId(),
            $order->getTotalMinor(),
            $order->getLines(),
            $order->getStatus()->value,
            $order->getCreatedAt()->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d\TH:i:sp'),
        );
    }
}
