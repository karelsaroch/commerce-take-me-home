<?php

declare(strict_types=1);

namespace App\Domain\Repository;

use App\Domain\Entity\Payment;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Payment>
 */
final class PaymentRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Payment::class);
    }

    /**
     * @param list<string> $orderIds
     *
     * @return list<Payment>
     */
    public function findByOrderIds(array $orderIds): array
    {
        if ($orderIds === []) {
            return [];
        }

        /** @var list<Payment> $payments */
        $payments = $this->createQueryBuilder('payment')
            ->where('IDENTITY(payment.order) IN (:orderIds)')
            ->setParameter('orderIds', $orderIds)
            ->orderBy('payment.createdAt', 'ASC')
            ->addOrderBy('payment.attempt', 'ASC')
            ->getQuery()
            ->getResult();

        return $payments;
    }
}
