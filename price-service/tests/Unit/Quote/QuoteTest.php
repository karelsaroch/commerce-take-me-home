<?php

declare(strict_types=1);

namespace App\Tests\Unit\Quote;

use App\Pricing\CouponRejectionReason;
use App\Pricing\Currency;
use App\Pricing\PricingResult;
use App\Pricing\QuoteLine;
use App\Quote\CouponRejection;
use App\Quote\Quote;
use DateTimeImmutable;
use DateTimeZone;
use PHPUnit\Framework\TestCase;

final class QuoteTest extends TestCase
{
    public function testCreatedAtIsUtcWhateverTheTimezone(): void
    {
        // What the clock answers in a container with TZ=America/New_York.
        $local = new DateTimeImmutable('2026-11-15 05:00:00', new DateTimeZone('America/New_York'));

        self::assertSame('2026-11-15T10:00:00Z', self::quote($local)->toArray()['createdAt']);
    }

    public function testCouponRejectionIsPresentOnlyWhenThereIsOne(): void
    {
        $at = new DateTimeImmutable('2026-11-15T10:00:00Z');

        self::assertArrayNotHasKey('couponRejection', self::quote($at)->toArray());
        $rejected = self::quote($at, new CouponRejection('OLD', CouponRejectionReason::Expired));
        self::assertSame(['code' => 'OLD', 'reason' => 'EXPIRED'], $rejected->toArray()['couponRejection']);
    }

    private static function quote(DateTimeImmutable $at, ?CouponRejection $rejection = null): Quote
    {
        $pricing = new PricingResult([QuoteLine::base(10000)]);

        return new Quote('q_1', 'cus_001', 'prod_001', Currency::USD, $at, $pricing, $rejection);
    }
}
