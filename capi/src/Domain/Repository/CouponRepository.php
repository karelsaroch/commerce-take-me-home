<?php

declare(strict_types=1);

namespace App\Domain\Repository;

use App\Domain\Entity\Coupon;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Coupon>
 */
final class CouponRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Coupon::class);
    }

    /**
     * @return list<Coupon>
     */
    public function findPage(int $page, int $limit): array
    {
        return $this->findBy([], ['code' => 'ASC'], $limit, ($page - 1) * $limit);
    }
}
