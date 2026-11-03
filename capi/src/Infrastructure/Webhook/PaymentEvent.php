<?php

declare(strict_types=1);

namespace App\Infrastructure\Webhook;

use App\Domain\Entity\Payment;
use App\Domain\Entity\Refund;
use App\Domain\Enum\PaymentStatus;
use App\Domain\Enum\WebhookEventType;
use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;
use OpenApi\Attributes as OA;
use Symfony\Component\Uid\Uuid;

final readonly class PaymentEvent
{
    public function __construct(
        #[OA\Property(description: 'Event id. Stable across redeliveries of the same event.', format: 'uuid')]
        public string $id,
        #[OA\Property(enum: ['payment.succeeded', 'payment.failed', 'refund.succeeded'])]
        public string $type,
        #[OA\Property(format: 'date-time')]
        public string $occurredAt,
        public PaymentEventData $data,
    ) {
    }

    public static function forPayment(Payment $payment, ?string $eventId = null): self
    {
        $type = WebhookEventType::PaymentFailed;
        if ($payment->getStatus() === PaymentStatus::Succeeded) {
            $type = WebhookEventType::PaymentSucceeded;
        }

        return new self(
            $eventId ?? Uuid::v7()->toRfc4122(),
            $type->value,
            self::now(),
            new PaymentEventData(
                $payment->getOrder()->getId(),
                $payment->getId(),
                null,
                $payment->getAmountMinor(),
                $payment->getCurrency()->value,
                $payment->getFailureReason(),
            ),
        );
    }

    public static function forRefund(Refund $refund, ?string $eventId = null): self
    {
        return new self(
            $eventId ?? Uuid::v7()->toRfc4122(),
            WebhookEventType::RefundSucceeded->value,
            self::now(),
            new PaymentEventData(
                $refund->getOrder()->getId(),
                null,
                $refund->getId(),
                $refund->getAmountMinor(),
                $refund->getCurrency()->value,
                null,
            ),
        );
    }

    public function toJson(): string
    {
        return json_encode($this, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }

    private static function now(): string
    {
        return new DateTimeImmutable('now', new DateTimeZone('UTC'))->format(DateTimeInterface::RFC3339);
    }
}
