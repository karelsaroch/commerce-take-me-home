<?php

declare(strict_types=1);

namespace App\Domain\Repository;

use App\Domain\Entity\Order;
use App\Domain\Enum\OrderStatus;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\Tools\Pagination\Paginator;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Order>
 */
final class OrderRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Order::class);
    }

    /**
     * @return Paginator<Order>
     */
    public function findFiltered(?OrderStatus $status, ?string $customerId, int $page, int $limit): Paginator
    {
        $queryBuilder = $this->createQueryBuilder('o')
            ->addSelect('refund')
            ->leftJoin('o.refunds', 'refund')
            ->orderBy('o.createdAt', 'DESC')
            ->addOrderBy('o.id', 'ASC')
            ->setFirstResult(($page - 1) * $limit)
            ->setMaxResults($limit);

        if ($status !== null) {
            $queryBuilder->andWhere('o.status = :status')->setParameter('status', $status);
        }

        if ($customerId !== null) {
            $queryBuilder->andWhere('IDENTITY(o.customer) = :customerId')->setParameter('customerId', $customerId);
        }

        return new Paginator($queryBuilder, fetchJoinCollection: true);
    }

    public function hasAny(): bool
    {
        return $this->createQueryBuilder('o')->select('1')->setMaxResults(1)->getQuery()->getOneOrNullResult() !== null;
    }
}
