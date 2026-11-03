<?php

declare(strict_types=1);

namespace App\Domain\Repository;

use App\Domain\Entity\Customer;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Customer>
 */
final class CustomerRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Customer::class);
    }

    /**
     * @param list<string> $ids
     *
     * @return list<Customer>
     */
    public function findByIds(array $ids): array
    {
        if ($ids === []) {
            return [];
        }

        /** @var list<Customer> $customers */
        $customers = $this->createQueryBuilder('customer')
            ->where('customer.id IN (:ids)')
            ->setParameter('ids', $ids)
            ->orderBy('customer.name', 'ASC')
            ->getQuery()
            ->getResult();

        return $customers;
    }
}
