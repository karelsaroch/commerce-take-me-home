<?php

declare(strict_types=1);

namespace App\Infrastructure\Seed;

use App\Domain\Entity\Coupon;
use App\Domain\Entity\Order;
use App\Domain\Entity\Product;
use App\Domain\Entity\ProductDiscount;
use App\Domain\Enum\Currency;
use App\Domain\Enum\DiscountKind;
use App\Domain\Enum\OrderStatus;
use DateTimeImmutable;
use DateTimeZone;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Deterministic demo data: every run yields the same products, discounts, coupons and orders. Validity windows are
 * absolute dates; order timestamps are offsets from the seeding day so recent history always exists.
 */
final readonly class DemoDataSeeder
{
    private const string ACTIVE_FROM = '2026-01-01T00:00:00Z';
    private const string ACTIVE_TO = '2030-12-31T23:59:59Z';
    private const string ORDERS_FILE = __DIR__.'/orders.json';

    /** id => [name, [USD, EUR, CZK, GBP] in minor units]. Prices are set per currency, not converted. */
    private const array PRODUCTS = [
        'prod_001' => ['Starter plan', [4900, 4500, 119000, 3900]],
        'prod_002' => ['Standard plan', [9900, 8999, 239900, 7999]],
        'prod_003' => ['Professional plan', [19900, 18499, 479000, 15999]],
        'prod_004' => ['Business plan', [49900, 45999, 1199000, 39999]],
        'prod_005' => ['Enterprise plan', [129900, 119900, 2999000, 104900]],
        'prod_006' => ['Extra seats pack', [2999, 2799, 69900, 2399]],
        'prod_007' => ['Priority support', [7450, 6850, 172500, 5950]],
        'prod_008' => ['Onboarding workshop', [35000, 32500, 849000, 27900]],
    ];

    /**
     * id => [productId, kind, value, currency, validFrom, validTo]. At most one is valid per product at any moment.
     * pd_004 and pd_005 are expired.
     */
    private const array PRODUCT_DISCOUNTS = [
        'pd_001' => ['prod_002', 'percent', 10, null, self::ACTIVE_FROM, self::ACTIVE_TO],
        'pd_002' => ['prod_003', 'fixed', 1000, 'EUR', self::ACTIVE_FROM, self::ACTIVE_TO],
        'pd_003' => ['prod_005', 'percent', 15, null, self::ACTIVE_FROM, self::ACTIVE_TO],
        'pd_004' => ['prod_001', 'percent', 20, null, '2025-01-01T00:00:00Z', '2025-12-31T23:59:59Z'],
        'pd_005' => ['prod_003', 'percent', 30, null, '2025-06-01T00:00:00Z', '2025-08-31T23:59:59Z'],
        'pd_006' => ['prod_007', 'fixed', 750, 'USD', self::ACTIVE_FROM, self::ACTIVE_TO],
    ];

    /**
     * code => [kind, value, currency, validFrom, validTo, productIds, minOrderMinor]. Null validity means the default
     * active window. Coupons have no usage limits and can be used any number of times.
     */
    private const array COUPONS = [
        // Plain percent, any product.
        'SAVE15' => ['percent', 15, null, null, null, [], null],
        'WELCOME10' => ['percent', 10, null, null, null, [], null],
        'LOYAL7' => ['percent', 7, null, null, null, [], null],
        'BIGSALE25' => ['percent', 25, null, null, null, [], null],
        // Fixed, any product, in each currency.
        'FLAT5USD' => ['fixed', 500, 'USD', null, null, [], null],
        'FLAT10EUR' => ['fixed', 1000, 'EUR', null, null, [], null],
        'FLAT20EUR' => ['fixed', 2000, 'EUR', null, null, [], null],
        'CZK250' => ['fixed', 25000, 'CZK', null, null, [], null],
        'GBP8' => ['fixed', 800, 'GBP', null, null, [], null],
        // Product-bound.
        'PRO20' => ['percent', 20, null, null, null, ['prod_003'], null],
        'PROFLAT15' => ['fixed', 1500, 'USD', null, null, ['prod_003'], null],
        'SCALE5' => ['percent', 5, null, null, null, ['prod_004', 'prod_005'], null],
        'ADDON30' => ['percent', 30, null, null, null, ['prod_006', 'prod_007'], null],
        'WORKSHOP12' => ['percent', 12, null, null, null, ['prod_008'], null],
        // Minimum order.
        'MIN100USD' => ['percent', 10, 'USD', null, null, [], 10000],
        'MIN500EUR' => ['fixed', 3000, 'EUR', null, null, [], 50000],
        'BIG50USD' => ['fixed', 5000, 'USD', null, null, [], 20000],
        // Outside the validity window: expired and not yet valid.
        'SUMMER2025' => ['percent', 20, null, '2025-06-01T00:00:00Z', '2025-08-31T23:59:59Z', [], null],
        'BLACKFRIDAY25' => ['fixed', 1000, 'USD', '2025-11-28T00:00:00Z', '2025-12-01T23:59:59Z', [], null],
        'SPRING2031' => ['percent', 15, null, '2031-03-01T00:00:00Z', '2031-05-31T23:59:59Z', [], null],
        // Larger than any price.
        'HUGE5000' => ['fixed', 500000, 'USD', null, null, [], null],
        // Product-bound to products that also have a product discount.
        'PLUS11' => ['percent', 11, null, null, null, ['prod_002'], null],
        'PRO6' => ['percent', 6, null, null, null, ['prod_003'], null],
        'ENT15' => ['percent', 15, null, null, null, ['prod_005'], null],
        'EQUAL900EUR' => ['fixed', 900, 'EUR', null, null, ['prod_002'], null],
    ];

    public function __construct(private EntityManagerInterface $entityManager)
    {
    }

    public function seed(): void
    {
        $this->createProducts();
        $this->createProductDiscounts();
        $this->createCoupons();
        $this->createOrders();

        $this->entityManager->flush();
        $this->entityManager->clear();
    }

    private function createProducts(): void
    {
        foreach (self::PRODUCTS as $id => [$name, $prices]) {
            $this->entityManager->persist(new Product($id, $name, array_combine(self::currencyCodes(), $prices)));
        }
    }

    private function createProductDiscounts(): void
    {
        foreach (self::PRODUCT_DISCOUNTS as $id => [$productId, $kind, $value, $currency, $validFrom, $validTo]) {
            $this->entityManager->persist(new ProductDiscount(
                $id,
                $productId,
                DiscountKind::from($kind),
                $value,
                $currency === null ? null : Currency::from($currency),
                self::date($validFrom),
                self::date($validTo),
            ));
        }
    }

    private function createCoupons(): void
    {
        foreach (self::COUPONS as $code => [$kind, $value, $currency, $validFrom, $validTo, $productIds, $minOrder]) {
            $this->entityManager->persist(new Coupon(
                $code,
                DiscountKind::from($kind),
                $value,
                $currency === null ? null : Currency::from($currency),
                self::date($validFrom ?? self::ACTIVE_FROM),
                self::date($validTo ?? self::ACTIVE_TO),
                $productIds,
                $minOrder,
            ));
        }

        // Relative to the seeding day, so it is valid until the end of today UTC.
        $today = new DateTimeImmutable('today', new DateTimeZone('UTC'));
        $this->entityManager->persist(new Coupon(
            'TODAY10',
            DiscountKind::Percent,
            10,
            null,
            $today->modify('-30 days'),
            $today->setTime(23, 59, 59),
            [],
            null,
        ));
    }

    /**
     * Historical orders come from orders.json as recorded: ids, lines, totals and statuses are inserted unchanged.
     * The file stores the day offset and the UTC time of day instead of a timestamp, so reseeding on another day
     * keeps recent history.
     */
    private function createOrders(): void
    {
        /** @var list<array{id: string, customerId: string, productId: string, currency: string, couponCode: ?string, quoteId: ?string, totalMinor: int, lines: list<array<string, mixed>>, status: string, createdDaysAgo: int, createdTime: string}> $rows */
        $rows = json_decode((string) file_get_contents(self::ORDERS_FILE), true, flags: JSON_THROW_ON_ERROR);

        $today = new DateTimeImmutable('today', new DateTimeZone('UTC'));
        $now = new DateTimeImmutable('now', new DateTimeZone('UTC'));
        foreach ($rows as $row) {
            [$hour, $minute, $second] = array_map(intval(...), explode(':', $row['createdTime']));
            $createdAt = $today->modify(sprintf('-%d days', $row['createdDaysAgo']))->setTime($hour, $minute, $second);
            if ($createdAt > $now) {
                $createdAt = $now->modify('-1 hour');
            }

            $this->entityManager->persist(new Order(
                $row['id'],
                $row['customerId'],
                $row['productId'],
                Currency::from($row['currency']),
                $row['couponCode'],
                $row['quoteId'],
                $row['totalMinor'],
                $row['lines'],
                OrderStatus::from($row['status']),
                $createdAt,
            ));
        }
    }

    /**
     * @return list<string>
     */
    private static function currencyCodes(): array
    {
        return array_map(static fn (Currency $currency): string => $currency->value, Currency::cases());
    }

    private static function date(string $value): DateTimeImmutable
    {
        return new DateTimeImmutable($value)->setTimezone(new DateTimeZone('UTC'));
    }
}
