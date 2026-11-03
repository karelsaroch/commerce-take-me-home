<?php

declare(strict_types=1);

namespace App\Domain\Entity;

use App\Domain\Enum\Currency;
use App\Domain\Enum\OrderStatus;
use App\Domain\Repository\OrderRepository;
use DateTimeImmutable;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: OrderRepository::class)]
#[ORM\Table(name: 'orders')]
#[ORM\Index(name: 'idx_orders_status_created_at', columns: ['status', 'created_at'])]
#[ORM\Index(name: 'idx_orders_customer_id', columns: ['customer_id'])]
class Order
{
    /**
     * @param list<array<string, mixed>> $lines the quote lines exactly as the price service returned them
     */
    public function __construct(
        #[ORM\Id]
        #[ORM\Column(type: Types::GUID)]
        private string $id,
        #[ORM\Column(length: 64)]
        private string $customerId,
        #[ORM\Column(length: 40)]
        private string $productId,
        #[ORM\Column(length: 3, enumType: Currency::class)]
        private Currency $currency,
        #[ORM\Column(length: 64, nullable: true)]
        private ?string $couponCode,
        #[ORM\Column(length: 64, nullable: true)]
        private ?string $quoteId,
        #[ORM\Column]
        private int $totalMinor,
        #[ORM\Column(type: Types::JSON)]
        private array $lines,
        #[ORM\Column(length: 20, enumType: OrderStatus::class)]
        private OrderStatus $status,
        #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
        private DateTimeImmutable $createdAt,
    ) {
    }

    public function getId(): string
    {
        return $this->id;
    }

    public function getCustomerId(): string
    {
        return $this->customerId;
    }

    public function getProductId(): string
    {
        return $this->productId;
    }

    public function getCurrency(): Currency
    {
        return $this->currency;
    }

    public function getCouponCode(): ?string
    {
        return $this->couponCode;
    }

    public function getQuoteId(): ?string
    {
        return $this->quoteId;
    }

    public function getTotalMinor(): int
    {
        return $this->totalMinor;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function getLines(): array
    {
        return $this->lines;
    }

    public function getStatus(): OrderStatus
    {
        return $this->status;
    }

    public function getCreatedAt(): DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function cancel(): void
    {
        $this->status = OrderStatus::Cancelled;
    }
}
