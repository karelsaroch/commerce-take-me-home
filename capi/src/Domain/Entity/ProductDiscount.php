<?php

declare(strict_types=1);

namespace App\Domain\Entity;

use App\Domain\Enum\Currency;
use App\Domain\Enum\DiscountKind;
use App\Domain\Repository\ProductDiscountRepository;
use DateTimeImmutable;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: ProductDiscountRepository::class)]
#[ORM\Table(name: 'product_discounts')]
#[ORM\Index(name: 'idx_product_discounts_product_id', columns: ['product_id'])]
class ProductDiscount
{
    public function __construct(
        #[ORM\Id]
        #[ORM\Column(length: 40)]
        private string $id,
        #[ORM\Column(length: 40)]
        private string $productId,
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
    ) {
    }

    public function getId(): string
    {
        return $this->id;
    }

    public function getProductId(): string
    {
        return $this->productId;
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
}
