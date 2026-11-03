<?php

declare(strict_types=1);

namespace App\Infrastructure\Webhook;

final readonly class PaymentEventData
{
    public function __construct(
        public string $orderId,
        public ?string $paymentId,
        public ?string $refundId,
        public int $amountMinor,
        public string $currency,
        public ?string $failureReason,
    ) {
    }
}
