<?php

declare(strict_types=1);

namespace App\Presentation\Response;

use App\Domain\Entity\Order;
use App\Domain\Entity\Refund;
use DateTimeInterface;
use Nelmio\ApiDocBundle\Attribute\Model;
use OpenApi\Attributes as OA;

final readonly class OrderResponse
{
    /**
     * @param list<RefundResponse> $refunds
     */
    public function __construct(
        #[OA\Property(format: 'uuid')]
        public string $id,
        #[OA\Property(format: 'uuid')]
        public string $customerId,
        #[OA\Property(example: 'FTMO Challenge 100k')]
        public string $product,
        #[OA\Property(description: 'Order price in minor units.')]
        public int $amountMinor,
        #[OA\Property(enum: ['USD', 'EUR', 'CZK', 'GBP'])]
        public string $currency,
        #[OA\Property(enum: ['pending', 'paid', 'failed', 'refunded', 'partially_refunded'])]
        public string $status,
        #[OA\Property(format: 'date-time')]
        public string $createdAt,
        #[OA\Property(format: 'date-time')]
        public string $updatedAt,
        #[OA\Property(type: 'array', items: new OA\Items(ref: new Model(type: RefundResponse::class)))]
        public array $refunds,
    ) {
    }

    public static function fromEntity(Order $order): self
    {
        return new self(
            $order->getId(),
            $order->getCustomer()->getId(),
            $order->getProduct(),
            $order->getAmountMinor(),
            $order->getCurrency()->value,
            $order->getStatus()->value,
            $order->getCreatedAt()->format(DateTimeInterface::RFC3339),
            $order->getUpdatedAt()->format(DateTimeInterface::RFC3339),
            array_map(RefundResponse::fromEntity(...), $order->getRefunds()),
        );
    }
}
