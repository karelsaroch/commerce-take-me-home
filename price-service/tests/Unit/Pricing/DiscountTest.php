<?php

declare(strict_types=1);

namespace App\Tests\Unit\Pricing;

use App\Pricing\Currency;
use App\Pricing\FixedDiscount;
use App\Pricing\PercentDiscount;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class DiscountTest extends TestCase
{
    public function testPercentOfTheBase(): void
    {
        self::assertSame(1000, (new PercentDiscount(10))->amountOff(10000, Currency::USD, Fixtures::rates()));
        self::assertSame(1, (new PercentDiscount(5))->amountOff(10, Currency::USD, Fixtures::rates())); // 0.5
    }

    public function testFixedInTheQuoteCurrency(): void
    {
        $discount = new FixedDiscount(1200, Currency::USD);

        self::assertSame(1200, $discount->amountOff(10000, Currency::USD, Fixtures::rates()));
    }

    public function testFixedInAnotherCurrencyIsConverted(): void
    {
        // 1200 USD in EUR is 1102.08.
        $discount = new FixedDiscount(1200, Currency::USD);

        self::assertSame(1102, $discount->amountOff(10000, Currency::EUR, Fixtures::rates()));
    }

    public function testAmountIsNotCappedHereThatIsAPricingRule(): void
    {
        self::assertSame(750, (new PercentDiscount(150))->amountOff(500, Currency::USD, Fixtures::rates()));
        $fixed = new FixedDiscount(1200, Currency::USD);
        self::assertSame(1200, $fixed->amountOff(500, Currency::USD, Fixtures::rates()));
    }

    public function testDescriptions(): void
    {
        self::assertSame('10 %', (new PercentDiscount(10))->describe());
        self::assertSame('12.00 USD', (new FixedDiscount(1200, Currency::USD))->describe());
        self::assertSame('50.05 CZK', (new FixedDiscount(5005, Currency::CZK))->describe());
        self::assertSame('0.07 EUR', (new FixedDiscount(7, Currency::EUR))->describe());
    }

    public function testNegativePercentIsRejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        new PercentDiscount(-1);
    }

    public function testNegativeAmountIsRejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        new FixedDiscount(-1, Currency::USD);
    }
}
