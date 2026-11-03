<?php

declare(strict_types=1);

namespace App\Infrastructure\Command;

use App\Domain\Repository\OrderRepository;
use App\Infrastructure\Seed\DemoDataSeeder;
use Doctrine\DBAL\Connection;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Attribute\Option;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(name: 'app:seed', description: 'Load the deterministic demo data (60 customers, 200 orders)')]
final readonly class SeedCommand
{
    public function __construct(
        private DemoDataSeeder $seeder,
        private OrderRepository $orderRepository,
        private Connection $connection,
    ) {
    }

    public function __invoke(
        SymfonyStyle $io,
        #[Option(description: 'Do nothing when orders already exist')]
        bool $ifEmpty = false,
        #[Option(description: 'Delete all data first, then seed')]
        bool $purge = false,
    ): int {
        if ($purge) {
            $this->connection->executeStatement('TRUNCATE refunds, payments, orders, customers, idempotency_keys');
        }

        if ($this->orderRepository->hasAny()) {
            if ($ifEmpty) {
                $io->writeln('Orders already present, skipping seed.');

                return Command::SUCCESS;
            }

            $io->error('Orders already present. Use --purge to reseed from scratch.');

            return Command::FAILURE;
        }

        $this->seeder->seed();
        $io->success(sprintf('Seeded with seed %d.', DemoDataSeeder::SEED));

        return Command::SUCCESS;
    }
}
