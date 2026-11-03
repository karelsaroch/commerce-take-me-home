<?php

declare(strict_types=1);

namespace App\Presentation\Response;

use App\Domain\Entity\Refund;
use DateTimeInterface;
use OpenApi\Attributes as OA;

final readonly class RefundResponse
{
    public function __construct(
        #[OA\Property(format: 'uuid')]
        public string $id,
        #[OA\Property(format: 'uuid')]
        public string $orderId,
        public int $amountMinor,
        #[OA\Property(enum: ['USD', 'EUR', 'CZK', 'GBP'])]
        public string $currency,
        public string $reason,
        #[OA\Property(enum: ['succeeded'])]
        public string $status,
        #[OA\Property(format: 'date-time')]
        public string $createdAt,
    ) {
    }

    public static function fromEntity(Refund $refund): self
    {
        return new self(
            $refund->getId(),
            $refund->getOrder()->getId(),
            $refund->getAmountMinor(),
            $refund->getCurrency()->value,
            $refund->getReason(),
            'succeeded',
            $refund->getCreatedAt()->format(DateTimeInterface::RFC3339),
        );
    }
}
