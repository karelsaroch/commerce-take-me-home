<?php

declare(strict_types=1);

namespace App\Tests\Unit\Pricing;

use App\Pricing\Currency;
use App\Pricing\Discount;
use App\Pricing\DiscountCalculator;
use PHPUnit\Framework\TestCase;

final class DiscountCalculatorTest extends TestCase
{
    public function testPercentOfTheBase(): void
    {
        self::assertSame(1000, $this->amount(Discount::percent(10), 10000, Currency::USD));
        self::assertSame(1, $this->amount(Discount::percent(5), 10, Currency::USD)); // 0.5 rounds up
    }

    public function testFixedInTheQuoteCurrency(): void
    {
        self::assertSame(1200, $this->amount(Discount::fixed(1200, Currency::USD), 10000, Currency::USD));
    }

    public function testFixedInAnotherCurrencyIsConverted(): void
    {
        // 1200 USD in EUR is 1102.08.
        self::assertSame(1102, $this->amount(Discount::fixed(1200, Currency::USD), 10000, Currency::EUR));
    }

    public function testNeverMoreThanTheBase(): void
    {
        self::assertSame(500, $this->amount(Discount::fixed(1200, Currency::USD), 500, Currency::USD));
        self::assertSame(500, $this->amount(Discount::percent(150), 500, Currency::USD));
    }

    private function amount(Discount $discount, int $base, Currency $quoteCurrency): int
    {
        return (new DiscountCalculator())->amount($discount, $base, $quoteCurrency, Fixtures::rates());
    }
}
