<?php

declare(strict_types=1);

namespace App\Domain\Service;

use App\Domain\Entity\IdempotencyRecord;
use App\Domain\Entity\Order;
use App\Domain\Entity\Refund;
use App\Domain\Enum\Currency;
use App\Domain\Repository\IdempotencyRecordRepository;
use App\Infrastructure\Http\ApiException;
use App\Infrastructure\Webhook\PaymentEvent;
use App\Infrastructure\Webhook\WebhookSender;
use App\Presentation\Response\RefundResponse;
use DateTimeImmutable;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Uid\Uuid;

final readonly class RefundService
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private IdempotencyRecordRepository $idempotencyRecordRepository,
        private WebhookSender $webhookSender,
    ) {
    }

    public function refund(string $orderId, int $amountMinor, string $currency, string $reason, string $idempotencyKey): RefundOutcome
    {
        $requestHash = hash('sha256', json_encode([$orderId, $amountMinor, $currency, $reason], JSON_THROW_ON_ERROR));

        try {
            $outcome = $this->entityManager->wrapInTransaction(
                fn (): RefundOutcome => $this->refundLocked($orderId, $amountMinor, $currency, $reason, $idempotencyKey, $requestHash),
            );
        } catch (UniqueConstraintViolationException) {
            throw ApiException::unprocessable('idempotency_key_reused', 'This Idempotency-Key was already used for a different request.');
        }

        return $outcome;
    }

    private function refundLocked(
        string $orderId,
        int $amountMinor,
        string $currency,
        string $reason,
        string $idempotencyKey,
        string $requestHash,
    ): RefundOutcome {
        $order = $this->entityManager->find(Order::class, $orderId, LockMode::PESSIMISTIC_WRITE);
        if ($order === null) {
            throw ApiException::notFound('Order', $orderId);
        }

        $existing = $this->idempotencyRecordRepository->find($idempotencyKey);
        if ($existing !== null) {
            return $this->replay($existing, $requestHash);
        }

        if (Currency::tryFrom($currency) !== $order->getCurrency()) {
            throw ApiException::unprocessable(
                'currency_mismatch',
                sprintf('Refund currency %s does not match order currency %s.', $currency, $order->getCurrency()->value),
            );
        }

        if ($amountMinor > $order->getRefundableMinor()) {
            throw ApiException::conflict(
                'refund_exceeds_refundable',
                sprintf('Refund of %d exceeds the refundable amount of %d.', $amountMinor, $order->getRefundableMinor()),
            );
        }

        $now = new DateTimeImmutable();
        $refund = new Refund(Uuid::v7()->toRfc4122(), $order, $amountMinor, $order->getCurrency(), $reason, $now);
        $order->addRefund($refund);
        $this->entityManager->persist($refund);

        $body = json_encode(RefundResponse::fromEntity($refund), JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        $this->entityManager->persist(new IdempotencyRecord($idempotencyKey, $requestHash, 201, $body, $now));
        $this->entityManager->flush();

        $this->webhookSender->queue(PaymentEvent::forRefund($refund));

        return new RefundOutcome(201, $body, false);
    }

    private function replay(IdempotencyRecord $record, string $requestHash): RefundOutcome
    {
        if (!$record->matches($requestHash)) {
            throw ApiException::unprocessable('idempotency_key_reused', 'This Idempotency-Key was already used for a different request.');
        }

        return new RefundOutcome($record->getResponseStatus(), $record->getResponseBody(), true);
    }
}
