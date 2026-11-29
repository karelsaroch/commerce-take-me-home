<?php

declare(strict_types=1);

namespace App\Tests\Unit\Pricing;

use App\Pricing\Coupon;
use App\Pricing\CouponRejectionReason;
use App\Pricing\CouponValidator;
use App\Pricing\Currency;
use App\Pricing\PercentDiscount;
use DateTimeImmutable;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class CouponValidatorTest extends TestCase
{
    private const string FROM = '2026-11-01T00:00:00Z';
    private const string TO = '2026-11-30T23:59:59Z';
    private const string INSIDE = '2026-11-15T12:00:00Z';

    public function testValidCoupon(): void
    {
        self::assertNull($this->validate(self::coupon()));
    }

    public function testUnknownCode(): void
    {
        self::assertSame(CouponRejectionReason::Unknown, $this->validate(null));
    }

    public function testValidityWindowIsInclusive(): void
    {
        self::assertNull($this->validate(self::coupon(), at: self::FROM));
        self::assertNull($this->validate(self::coupon(), at: self::TO));
        self::assertSame(
            CouponRejectionReason::NotYetValid,
            $this->validate(self::coupon(), at: '2026-10-31T23:59:59Z'),
        );
        self::assertSame(CouponRejectionReason::Expired, $this->validate(self::coupon(), at: '2026-12-01T00:00:00Z'));
    }

    public function testProductMismatch(): void
    {
        self::assertSame(
            CouponRejectionReason::ProductMismatch,
            $this->validate(self::coupon(productIds: ['prod_002', 'prod_003'])),
        );
        self::assertNull($this->validate(self::coupon(productIds: ['prod_002', 'prod_001'])));
    }

    public function testEmptyProductIdsMeanAnyProduct(): void
    {
        self::assertNull($this->validate(self::coupon(productIds: [])));
    }

    public function testMinimumOrderInTheQuoteCurrency(): void
    {
        $coupon = self::coupon(minOrderMinor: 5000, minOrderCurrency: Currency::USD);

        self::assertNull($this->validate($coupon, base: 5000)); // exactly the minimum passes
        self::assertSame(CouponRejectionReason::MinOrder, $this->validate($coupon, base: 4999));
    }

    public function testMinimumOrderIsConvertedFromTheCouponCurrency(): void
    {
        // 1000 EUR is 1088.85 USD, so the minimum in USD is 1089.
        $coupon = self::coupon(minOrderMinor: 1000, minOrderCurrency: Currency::EUR);

        self::assertNull($this->validate($coupon, base: 1089));
        self::assertSame(CouponRejectionReason::MinOrder, $this->validate($coupon, base: 1088));
    }

    public function testFirstFailingCheckWins(): void
    {
        $wrong = self::coupon(productIds: ['prod_999'], minOrderMinor: 999999, minOrderCurrency: Currency::USD);

        self::assertSame(CouponRejectionReason::Expired, $this->validate($wrong, at: '2026-12-01T00:00:00Z'));
        self::assertSame(CouponRejectionReason::NotYetValid, $this->validate($wrong, at: '2026-10-01T00:00:00Z'));
        self::assertSame(CouponRejectionReason::ProductMismatch, $this->validate($wrong));
    }

    public function testMinimumOrderWithoutACurrencyIsBadData(): void
    {
        $this->expectException(InvalidArgumentException::class);
        self::coupon(minOrderMinor: 1000, minOrderCurrency: null);
    }

    private function validate(
        ?Coupon $coupon,
        int $base = 10000,
        string $at = self::INSIDE,
    ): ?CouponRejectionReason {
        return (new CouponValidator())->validate(
            $coupon,
            'prod_001',
            $base,
            Currency::USD,
            new DateTimeImmutable($at),
            Fixtures::rates(),
        );
    }

    /** @param list<string> $productIds */
    private static function coupon(
        array $productIds = [],
        ?int $minOrderMinor = null,
        ?Currency $minOrderCurrency = null,
    ): Coupon {
        return new Coupon(
            'SAVE10',
            new PercentDiscount(10),
            new DateTimeImmutable(self::FROM),
            new DateTimeImmutable(self::TO),
            $productIds,
            $minOrderMinor,
            $minOrderCurrency,
        );
    }
}
