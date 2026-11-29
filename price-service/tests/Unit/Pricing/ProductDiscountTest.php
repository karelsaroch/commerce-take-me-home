<?php

declare(strict_types=1);

namespace App\Tests\Unit\Pricing;

use App\Pricing\PercentDiscount;
use App\Pricing\ProductDiscount;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;

final class ProductDiscountTest extends TestCase
{
    public function testBothBoundsAreInclusive(): void
    {
        $discount = self::discount('2026-11-01T00:00:00Z', '2026-11-30T23:59:59Z');

        self::assertTrue($discount->isActiveAt(new DateTimeImmutable('2026-11-01T00:00:00Z')));
        self::assertTrue($discount->isActiveAt(new DateTimeImmutable('2026-11-30T23:59:59Z')));
        self::assertFalse($discount->isActiveAt(new DateTimeImmutable('2026-10-31T23:59:59Z')));
        self::assertFalse($discount->isActiveAt(new DateTimeImmutable('2026-12-01T00:00:00Z')));
    }

    public function testComparesInstantsNotLocalTimes(): void
    {
        $discount = self::discount('2026-11-01T00:00:00Z', '2026-11-30T23:59:59Z');

        // 2026-11-30T20:00:00-05:00 is 2026-12-01T01:00:00Z.
        self::assertFalse($discount->isActiveAt(new DateTimeImmutable('2026-11-30T20:00:00-05:00')));
    }

    public function testPicksTheDiscountActiveAtQuoteTime(): void
    {
        $past = self::discount('2026-01-01T00:00:00Z', '2026-01-31T23:59:59Z');
        $current = self::discount('2026-11-01T00:00:00Z', '2026-11-30T23:59:59Z');
        $future = self::discount('2026-12-01T00:00:00Z', '2026-12-31T23:59:59Z');
        $at = new DateTimeImmutable('2026-11-15T12:00:00Z');

        self::assertSame($current, ProductDiscount::activeAt([$past, $current, $future], $at));
        self::assertNull(ProductDiscount::activeAt([$past, $future], $at));
        self::assertNull(ProductDiscount::activeAt([], $at));
    }

    private static function discount(string $from, string $to): ProductDiscount
    {
        return new ProductDiscount(new PercentDiscount(10), new DateTimeImmutable($from), new DateTimeImmutable($to));
    }
}
