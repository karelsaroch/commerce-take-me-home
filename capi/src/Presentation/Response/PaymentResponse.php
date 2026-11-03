<?php

declare(strict_types=1);

namespace App\Presentation\Response;

use App\Domain\Entity\Payment;
use DateTimeInterface;
use OpenApi\Attributes as OA;

final readonly class PaymentResponse
{
    public function __construct(
        #[OA\Property(format: 'uuid')]
        public string $id,
        #[OA\Property(format: 'uuid')]
        public string $orderId,
        #[OA\Property(description: '1 for the first attempt on the order, 2 for the retry, and so on.')]
        public int $attempt,
        public int $amountMinor,
        #[OA\Property(enum: ['USD', 'EUR', 'CZK', 'GBP'])]
        public string $currency,
        #[OA\Property(enum: ['pending', 'succeeded', 'failed'])]
        public string $status,
        #[OA\Property(example: 'card')]
        public string $provider,
        #[OA\Property(example: 'insufficient_funds')]
        public ?string $failureReason,
        #[OA\Property(format: 'date-time')]
        public string $createdAt,
    ) {
    }

    public static function fromEntity(Payment $payment): self
    {
        return new self(
            $payment->getId(),
            $payment->getOrder()->getId(),
            $payment->getAttempt(),
            $payment->getAmountMinor(),
            $payment->getCurrency()->value,
            $payment->getStatus()->value,
            $payment->getProvider(),
            $payment->getFailureReason(),
            $payment->getCreatedAt()->format(DateTimeInterface::RFC3339),
        );
    }
}
