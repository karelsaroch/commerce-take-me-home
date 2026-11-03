<?php

declare(strict_types=1);

namespace App\Domain\Repository;

use App\Domain\Entity\ProductDiscount;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<ProductDiscount>
 */
final class ProductDiscountRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, ProductDiscount::class);
    }

    /**
     * @return list<ProductDiscount>
     */
    public function findByProduct(?string $productId): array
    {
        $criteria = [];
        if ($productId !== null) {
            $criteria['productId'] = $productId;
        }

        return $this->findBy($criteria, ['id' => 'ASC']);
    }
}
