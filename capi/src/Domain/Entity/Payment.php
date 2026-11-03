<?php

declare(strict_types=1);

namespace App\Domain\Entity;

use App\Domain\Enum\Currency;
use App\Domain\Enum\PaymentStatus;
use App\Domain\Repository\PaymentRepository;
use DateTimeImmutable;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: PaymentRepository::class)]
#[ORM\Table(name: 'payments')]
#[ORM\Index(name: 'idx_payments_order_id', columns: ['order_id'])]
class Payment
{
    public function __construct(
        #[ORM\Id]
        #[ORM\Column(type: Types::GUID)]
        private string $id,
        #[ORM\ManyToOne(targetEntity: Order::class, inversedBy: 'payments')]
        #[ORM\JoinColumn(nullable: false)]
        private Order $order,
        #[ORM\Column]
        private int $attempt,
        #[ORM\Column]
        private int $amountMinor,
        #[ORM\Column(length: 3, enumType: Currency::class)]
        private Currency $currency,
        #[ORM\Column(length: 20, enumType: PaymentStatus::class)]
        private PaymentStatus $status,
        #[ORM\Column(length: 40)]
        private string $provider,
        #[ORM\Column(length: 60, nullable: true)]
        private ?string $failureReason,
        #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
        private DateTimeImmutable $createdAt,
    ) {
    }

    public function getId(): string
    {
        return $this->id;
    }

    public function getOrder(): Order
    {
        return $this->order;
    }

    public function getAttempt(): int
    {
        return $this->attempt;
    }

    public function getAmountMinor(): int
    {
        return $this->amountMinor;
    }

    public function getCurrency(): Currency
    {
        return $this->currency;
    }

    public function getStatus(): PaymentStatus
    {
        return $this->status;
    }

    public function getProvider(): string
    {
        return $this->provider;
    }

    public function getFailureReason(): ?string
    {
        return $this->failureReason;
    }

    public function getCreatedAt(): DateTimeImmutable
    {
        return $this->createdAt;
    }
}
