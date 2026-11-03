<?php

declare(strict_types=1);

namespace App\Domain\Entity;

use App\Domain\Enum\Currency;
use App\Domain\Enum\DiscountKind;
use App\Domain\Repository\CouponRepository;
use DateTimeImmutable;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: CouponRepository::class)]
#[ORM\Table(name: 'coupons')]
class Coupon
{
    /**
     * @param list<string> $productIds empty means the coupon applies to any product
     */
    public function __construct(
        #[ORM\Id]
        #[ORM\Column(length: 40)]
        private string $code,
        #[ORM\Column(length: 10, enumType: DiscountKind::class)]
        private DiscountKind $kind,
        #[ORM\Column]
        private int $value,
        #[ORM\Column(length: 3, nullable: true, enumType: Currency::class)]
        private ?Currency $currency,
        #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
        private DateTimeImmutable $validFrom,
        #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
        private DateTimeImmutable $validTo,
        #[ORM\Column(type: Types::JSON)]
        private array $productIds,
        #[ORM\Column(nullable: true)]
        private ?int $minOrderMinor,
    ) {
    }

    public function getCode(): string
    {
        return $this->code;
    }

    public function getKind(): DiscountKind
    {
        return $this->kind;
    }

    public function getValue(): int
    {
        return $this->value;
    }

    public function getCurrency(): ?Currency
    {
        return $this->currency;
    }

    public function getValidFrom(): DateTimeImmutable
    {
        return $this->validFrom;
    }

    public function getValidTo(): DateTimeImmutable
    {
        return $this->validTo;
    }

    /**
     * @return list<string>
     */
    public function getProductIds(): array
    {
        return $this->productIds;
    }

    public function getMinOrderMinor(): ?int
    {
        return $this->minOrderMinor;
    }
}
