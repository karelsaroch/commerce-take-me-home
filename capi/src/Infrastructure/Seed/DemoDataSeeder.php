<?php

declare(strict_types=1);

namespace App\Infrastructure\Seed;

use App\Domain\Entity\Customer;
use App\Domain\Entity\Order;
use App\Domain\Entity\Payment;
use App\Domain\Entity\Refund;
use App\Domain\Enum\Currency;
use App\Domain\Enum\OrderStatus;
use App\Domain\Enum\PaymentStatus;
use DateTimeImmutable;
use DateTimeZone;
use Doctrine\ORM\EntityManagerInterface;
use Random\Engine\Mt19937;
use Random\Randomizer;

/**
 * Deterministic demo data: the same seed yields the same ids, names, amounts and statuses on every run.
 * Timestamps are offsets from the seeding day so "last 7 days" queries always have data.
 */
final readonly class DemoDataSeeder
{
    public const int SEED = 20261103;
    private const int CUSTOMER_COUNT = 60;
    private const int ORDER_COUNT = 200;

    /** Customers whose orders are paid in a currency that does not belong to their country. */
    private const array MISMATCHED_CUSTOMERS = [4, 11, 19, 27, 38, 51];

    private const array COUNTRY_CURRENCIES = [
        'US' => Currency::USD, 'GB' => Currency::GBP, 'CZ' => Currency::CZK, 'SK' => Currency::EUR, 'DE' => Currency::EUR,
        'AT' => Currency::EUR, 'FR' => Currency::EUR, 'ES' => Currency::EUR, 'IT' => Currency::EUR, 'NL' => Currency::EUR,
    ];

    private const array FIRST_NAMES = [
        'Jan', 'Petra', 'Lukáš', 'Tereza', 'Martin', 'Kateřina', 'Tomáš', 'Eliška', 'Jakub', 'Zuzana', 'Oliver', 'Emma',
        'James', 'Sophie', 'Lucas', 'Mia', 'Matteo', 'Giulia', 'Pablo', 'Lucía', 'Noah', 'Hannah', 'Felix', 'Léa',
    ];

    private const array LAST_NAMES = [
        'Novák', 'Svobodová', 'Dvořák', 'Černá', 'Procházka', 'Kučerová', 'Horváth', 'Smith', 'Johnson', 'Brown',
        'Müller', 'Schneider', 'Dubois', 'Martin', 'García', 'Rossi', 'Bianchi', 'de Vries', 'Jansen', 'Wagner',
    ];

    /** Prices in minor units per product and currency. */
    private const array PRODUCTS = [
        'FTMO Challenge 10k' => ['USD' => 15500, 'EUR' => 15500, 'GBP' => 13500, 'CZK' => 399000],
        'FTMO Challenge 25k' => ['USD' => 25000, 'EUR' => 25000, 'GBP' => 21500, 'CZK' => 649000],
        'FTMO Challenge 50k' => ['USD' => 34500, 'EUR' => 34500, 'GBP' => 29900, 'CZK' => 899000],
        'FTMO Challenge 100k' => ['USD' => 54000, 'EUR' => 54000, 'GBP' => 46900, 'CZK' => 1399000],
        'FTMO Challenge 200k' => ['USD' => 108000, 'EUR' => 108000, 'GBP' => 93900, 'CZK' => 2799000],
    ];

    private const array PROVIDERS = ['card', 'card', 'card', 'revolut', 'wise', 'crypto'];
    private const array FAILURE_REASONS = ['insufficient_funds', 'card_declined', 'do_not_honor', '3ds_failed', 'expired_card'];
    private const array REFUND_REASONS = ['Customer request', 'Duplicate purchase', 'Wrong account size', 'Technical issue on platform', 'Chargeback prevention'];

    public function __construct(private EntityManagerInterface $entityManager)
    {
    }

    public function seed(): void
    {
        $random = new Randomizer(new Mt19937(self::SEED));
        $today = new DateTimeImmutable('today', new DateTimeZone('UTC'));
        $now = new DateTimeImmutable('now', new DateTimeZone('UTC'));

        $customers = $this->createCustomers($random, $today);
        $owners = $this->assignOrdersToCustomers($random);
        $statuses = $this->orderStatuses($random);

        foreach ($owners as $index => $customerIndex) {
            $this->createOrder($random, $customers[$customerIndex], $this->currencyFor($customerIndex, $customers[$customerIndex]), $statuses[$index], $today, $now);
        }

        $this->entityManager->flush();
        $this->entityManager->clear();
    }

    /**
     * @return list<Customer>
     */
    private function createCustomers(Randomizer $random, DateTimeImmutable $today): array
    {
        $countries = array_keys(self::COUNTRY_CURRENCIES);
        $customers = [];
        for ($index = 0; $index < self::CUSTOMER_COUNT; ++$index) {
            $name = self::FIRST_NAMES[$random->getInt(0, count(self::FIRST_NAMES) - 1)]
                . ' ' . self::LAST_NAMES[$random->getInt(0, count(self::LAST_NAMES) - 1)];
            $email = sprintf('%s.%02d@example.%s', $this->emailLocalPart($name), $index + 1, ['com', 'org', 'net'][$index % 3]);
            $customer = new Customer(
                $this->uuid($random),
                $name,
                $email,
                $countries[$random->getInt(0, count($countries) - 1)],
                $today->modify(sprintf('-%d days', $random->getInt(120, 720))),
            );
            $this->entityManager->persist($customer);
            $customers[] = $customer;
        }

        return $customers;
    }

    /**
     * Every customer gets one order, the rest are spread unevenly so a few customers clearly lead.
     *
     * @return list<int>
     */
    private function assignOrdersToCustomers(Randomizer $random): array
    {
        $owners = range(0, self::CUSTOMER_COUNT - 1);
        while (count($owners) < self::ORDER_COUNT) {
            $owners[] = min($random->getInt(0, self::CUSTOMER_COUNT - 1), $random->getInt(0, self::CUSTOMER_COUNT - 1));
        }

        return $random->shuffleArray($owners);
    }

    /**
     * @return list<OrderStatus>
     */
    private function orderStatuses(Randomizer $random): array
    {
        $counts = [
            OrderStatus::Paid->value => 137,
            OrderStatus::Pending->value => 16,
            OrderStatus::Failed->value => 20,
            OrderStatus::Refunded->value => 15,
            OrderStatus::PartiallyRefunded->value => 12,
        ];
        $statuses = [];
        foreach ($counts as $status => $count) {
            array_push($statuses, ...array_fill(0, $count, OrderStatus::from($status)));
        }

        return $random->shuffleArray($statuses);
    }

    private function currencyFor(int $customerIndex, Customer $customer): Currency
    {
        $home = self::COUNTRY_CURRENCIES[$customer->getCountry()];
        if (!in_array($customerIndex, self::MISMATCHED_CUSTOMERS, true)) {
            return $home;
        }

        return match ($home) {
            Currency::USD => Currency::EUR,
            Currency::EUR => Currency::CZK,
            Currency::CZK => Currency::GBP,
            Currency::GBP => Currency::USD,
        };
    }

    private function createOrder(
        Randomizer $random,
        Customer $customer,
        Currency $currency,
        OrderStatus $status,
        DateTimeImmutable $today,
        DateTimeImmutable $now,
    ): void {
        $products = array_keys(self::PRODUCTS);
        $product = $products[$random->getInt(0, count($products) - 1)];
        $amountMinor = self::PRODUCTS[$product][$currency->value];
        $createdAt = $today->modify(sprintf('-%d days', $random->getInt(0, 89)))->modify(sprintf('+%d seconds', $random->getInt(0, 86399)));
        if ($createdAt > $now) {
            $createdAt = $now->modify('-1 hour');
        }

        $order = new Order($this->uuid($random), $customer, $product, $amountMinor, $currency, OrderStatus::Pending, $createdAt);
        $this->entityManager->persist($order);

        $provider = self::PROVIDERS[$random->getInt(0, count(self::PROVIDERS) - 1)];
        $attemptAt = $createdAt->modify(sprintf('+%d seconds', $random->getInt(20, 300)));
        $attempt = 0;

        $failedAttempts = match ($status) {
            OrderStatus::Pending => 0,
            OrderStatus::Failed => $random->getInt(1, 3),
            default => $this->failedAttemptsBeforeSuccess($random),
        };

        for ($index = 0; $index < $failedAttempts; ++$index) {
            $reason = self::FAILURE_REASONS[$random->getInt(0, count(self::FAILURE_REASONS) - 1)];
            $this->addPayment($random, $order, ++$attempt, PaymentStatus::Failed, $provider, $reason, $attemptAt);
            $attemptAt = $attemptAt->modify(sprintf('+%d seconds', $random->getInt(60, 1800)));
        }

        if ($status === OrderStatus::Failed) {
            $order->changeStatus(OrderStatus::Failed, $attemptAt);

            return;
        }

        if ($status === OrderStatus::Pending) {
            if ($random->getInt(0, 1) === 1) {
                $this->addPayment($random, $order, ++$attempt, PaymentStatus::Pending, $provider, null, $attemptAt);
            }

            return;
        }

        $this->addPayment($random, $order, ++$attempt, PaymentStatus::Succeeded, $provider, null, $attemptAt);
        $order->changeStatus(OrderStatus::Paid, $attemptAt);

        $this->addRefunds($random, $order, $status, $attemptAt, $now);
    }

    private function failedAttemptsBeforeSuccess(Randomizer $random): int
    {
        $roll = $random->getInt(1, 100);

        return match (true) {
            $roll <= 70 => 0,
            $roll <= 85 => 1,
            $roll <= 95 => 2,
            default => 3,
        };
    }

    private function addPayment(
        Randomizer $random,
        Order $order,
        int $attempt,
        PaymentStatus $status,
        string $provider,
        ?string $failureReason,
        DateTimeImmutable $createdAt,
    ): void {
        $payment = new Payment(
            $this->uuid($random),
            $order,
            $attempt,
            $order->getAmountMinor(),
            $order->getCurrency(),
            $status,
            $provider,
            $failureReason,
            $createdAt,
        );
        $order->addPayment($payment);
        $this->entityManager->persist($payment);
    }

    private function addRefunds(Randomizer $random, Order $order, OrderStatus $status, DateTimeImmutable $paidAt, DateTimeImmutable $now): void
    {
        $paid = $order->getPaidTotalMinor();
        $amounts = match ($status) {
            OrderStatus::Refunded => $this->fullRefundParts($random, $paid),
            OrderStatus::PartiallyRefunded => [intdiv($paid * $random->getInt(15, 80), 100)],
            default => [],
        };

        $refundAt = $paidAt;
        foreach ($amounts as $amountMinor) {
            $refundAt = $refundAt->modify(sprintf('+%d minutes', $random->getInt(30, 4000)));
            if ($refundAt > $now) {
                $refundAt = $now->modify('-1 minute');
            }
            $reason = self::REFUND_REASONS[$random->getInt(0, count(self::REFUND_REASONS) - 1)];
            $refund = new Refund($this->uuid($random), $order, $amountMinor, $order->getCurrency(), $reason, $refundAt);
            $order->addRefund($refund);
            $this->entityManager->persist($refund);
        }
    }

    /**
     * @return list<int>
     */
    private function fullRefundParts(Randomizer $random, int $paid): array
    {
        if ($random->getInt(1, 3) !== 1) {
            return [$paid];
        }

        $first = intdiv($paid, 2);

        return [$first, $paid - $first];
    }

    private function uuid(Randomizer $random): string
    {
        $bytes = $random->getBytes(16);
        $bytes[6] = chr((ord($bytes[6]) & 0x0F) | 0x40);
        $bytes[8] = chr((ord($bytes[8]) & 0x3F) | 0x80);
        $hex = bin2hex($bytes);

        return sprintf('%s-%s-%s-%s-%s', substr($hex, 0, 8), substr($hex, 8, 4), substr($hex, 12, 4), substr($hex, 16, 4), substr($hex, 20));
    }

    private function emailLocalPart(string $name): string
    {
        $ascii = strtr($name, [
            'á' => 'a', 'č' => 'c', 'ď' => 'd', 'é' => 'e', 'ě' => 'e', 'í' => 'i', 'ň' => 'n', 'ó' => 'o', 'ř' => 'r',
            'š' => 's', 'ť' => 't', 'ú' => 'u', 'ů' => 'u', 'ý' => 'y', 'ž' => 'z', 'ü' => 'u', 'Č' => 'C', 'Š' => 'S',
            'Ř' => 'R', 'Ž' => 'Z', 'Ú' => 'U', 'É' => 'E',
        ]);

        return strtolower((string) preg_replace('/[^A-Za-z]+/', '.', $ascii));
    }
}
