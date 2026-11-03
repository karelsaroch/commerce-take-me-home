<?php

declare(strict_types=1);

namespace App\Domain\Entity;

use App\Domain\Enum\Currency;
use App\Domain\Enum\OrderStatus;
use App\Domain\Enum\PaymentStatus;
use App\Domain\Repository\OrderRepository;
use DateTimeImmutable;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: OrderRepository::class)]
#[ORM\Table(name: 'orders')]
#[ORM\Index(name: 'idx_orders_status_created_at', columns: ['status', 'created_at'])]
#[ORM\Index(name: 'idx_orders_customer_id', columns: ['customer_id'])]
class Order
{
    /** @var Collection<int, Payment> */
    #[ORM\OneToMany(targetEntity: Payment::class, mappedBy: 'order', cascade: ['persist'])]
    #[ORM\OrderBy(['attempt' => 'ASC'])]
    private Collection $payments;

    /** @var Collection<int, Refund> */
    #[ORM\OneToMany(targetEntity: Refund::class, mappedBy: 'order', cascade: ['persist'])]
    #[ORM\OrderBy(['createdAt' => 'ASC'])]
    private Collection $refunds;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private DateTimeImmutable $updatedAt;

    public function __construct(
        #[ORM\Id]
        #[ORM\Column(type: Types::GUID)]
        private string $id,
        #[ORM\ManyToOne(targetEntity: Customer::class)]
        #[ORM\JoinColumn(nullable: false)]
        private Customer $customer,
        #[ORM\Column(length: 120)]
        private string $product,
        #[ORM\Column]
        private int $amountMinor,
        #[ORM\Column(length: 3, enumType: Currency::class)]
        private Currency $currency,
        #[ORM\Column(length: 20, enumType: OrderStatus::class)]
        private OrderStatus $status,
        #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
        private DateTimeImmutable $createdAt,
    ) {
        $this->payments = new ArrayCollection();
        $this->refunds = new ArrayCollection();
        $this->updatedAt = $createdAt;
    }

    public function getId(): string
    {
        return $this->id;
    }

    public function getCustomer(): Customer
    {
        return $this->customer;
    }

    public function getProduct(): string
    {
        return $this->product;
    }

    public function getAmountMinor(): int
    {
        return $this->amountMinor;
    }

    public function getCurrency(): Currency
    {
        return $this->currency;
    }

    public function getStatus(): OrderStatus
    {
        return $this->status;
    }

    public function getCreatedAt(): DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function getUpdatedAt(): DateTimeImmutable
    {
        return $this->updatedAt;
    }

    /**
     * @return list<Payment>
     */
    public function getPayments(): array
    {
        return array_values($this->payments->toArray());
    }

    /**
     * @return list<Refund>
     */
    public function getRefunds(): array
    {
        return array_values($this->refunds->toArray());
    }

    public function addPayment(Payment $payment): void
    {
        $this->payments->add($payment);
        $this->touch($payment->getCreatedAt());
    }

    public function addRefund(Refund $refund): void
    {
        $this->refunds->add($refund);
        $this->status = OrderStatus::PartiallyRefunded;
        if ($this->getRefundedTotalMinor() >= $this->getPaidTotalMinor()) {
            $this->status = OrderStatus::Refunded;
        }
        $this->touch($refund->getCreatedAt());
    }

    public function changeStatus(OrderStatus $status, DateTimeImmutable $at): void
    {
        $this->status = $status;
        $this->touch($at);
    }

    public function getPaidTotalMinor(): int
    {
        $total = 0;
        foreach ($this->payments as $payment) {
            if ($payment->getStatus() === PaymentStatus::Succeeded) {
                $total += $payment->getAmountMinor();
            }
        }

        return $total;
    }

    public function getRefundedTotalMinor(): int
    {
        $total = 0;
        foreach ($this->refunds as $refund) {
            $total += $refund->getAmountMinor();
        }

        return $total;
    }

    public function getRefundableMinor(): int
    {
        return max(0, $this->getPaidTotalMinor() - $this->getRefundedTotalMinor());
    }

    private function touch(DateTimeImmutable $at): void
    {
        if ($at > $this->updatedAt) {
            $this->updatedAt = $at;
        }
    }
}
