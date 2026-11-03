<?php

declare(strict_types=1);

namespace App\Domain\Entity;

use App\Domain\Repository\ProductRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: ProductRepository::class)]
#[ORM\Table(name: 'products')]
class Product
{
    /**
     * @param array<string, int> $prices minor units per ISO 4217 code, one entry per supported currency
     */
    public function __construct(
        #[ORM\Id]
        #[ORM\Column(length: 40)]
        private string $id,
        #[ORM\Column(length: 120)]
        private string $name,
        #[ORM\Column(type: Types::JSON)]
        private array $prices,
    ) {
    }

    public function getId(): string
    {
        return $this->id;
    }

    public function getName(): string
    {
        return $this->name;
    }

    /**
     * @return array<string, int>
     */
    public function getPrices(): array
    {
        return $this->prices;
    }
}
