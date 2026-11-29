<?php

declare(strict_types=1);

namespace App\Tests\Unit\Pricing;

use App\Pricing\Coupon;
use App\Pricing\Currency;
use App\Pricing\DiscountInterface;
use App\Pricing\FixedDiscount;
use App\Pricing\PercentDiscount;
use App\Pricing\PriceCalculator;
use App\Pricing\PricingInput;
use App\Pricing\PricingResult;
use App\Pricing\QuoteLine;
use App\Pricing\Segment;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;

final class PriceCalculatorTest extends TestCase
{
    public function testWorkedExampleFromTheTask(): void
    {
        $result = $this->price(
            base: 10000,
            productDiscount: new PercentDiscount(10),
            coupon: self::coupon(new FixedDiscount(1200, Currency::USD)),
            segment: Segment::Vip,
        );

        self::assertSame([
            ['base', null, null, 'Base price', 10000, true],
            ['discount', 'product_discount', null, 'Product discount 10 %', -1000, false],
            ['discount', 'coupon', 'SAVE', 'Coupon SAVE (12.00 USD)', -1200, true],
            ['discount', 'segment', null, 'VIP 5 %', -440, true],
        ], self::lines($result));
        self::assertSame(8360, $result->totalMinor);
    }

    public function testOnATieTheProductDiscountWins(): void
    {
        $result = $this->price(
            base: 10000,
            productDiscount: new PercentDiscount(10),
            coupon: self::coupon(new FixedDiscount(1000, Currency::USD)),
        );

        self::assertSame([true, true, false], self::applied($result));
        self::assertSame(9000, $result->totalMinor);
    }

    public function testHigherProductDiscountWins(): void
    {
        $result = $this->price(
            base: 10000,
            productDiscount: new PercentDiscount(20),
            coupon: self::coupon(new PercentDiscount(15)),
        );

        self::assertSame([true, true, false], self::applied($result));
        self::assertSame(-1500, $result->lines[2]->amountMinor, 'the losing line keeps its amount');
        self::assertSame(8000, $result->totalMinor);
    }

    public function testOnlyAProductDiscount(): void
    {
        $result = $this->price(base: 10000, productDiscount: new PercentDiscount(10));

        self::assertSame([['base', null], ['discount', 'product_discount']], self::kinds($result));
        self::assertSame(9000, $result->totalMinor);
    }

    public function testOnlyACoupon(): void
    {
        $result = $this->price(base: 10000, coupon: self::coupon(new PercentDiscount(10)));

        self::assertSame([['base', null], ['discount', 'coupon']], self::kinds($result));
        self::assertSame([true, true], self::applied($result));
        self::assertSame(9000, $result->totalMinor);
    }

    public function testNoDiscountAtAll(): void
    {
        $result = $this->price(base: 10000);

        self::assertSame([['base', null]], self::kinds($result));
        self::assertSame(10000, $result->totalMinor);
    }

    public function testFixedDiscountInAnotherCurrencyIsConvertedAndRounded(): void
    {
        // 1200 USD is 1102.08 EUR.
        $coupon = self::coupon(new FixedDiscount(1200, Currency::USD));
        $result = $this->price(base: 10000, currency: Currency::EUR, coupon: $coupon);

        self::assertSame(-1102, $result->lines[1]->amountMinor);
        self::assertSame('Coupon SAVE (12.00 USD)', $result->lines[1]->label);
        self::assertSame(8898, $result->totalMinor);
    }

    public function testDiscountLargerThanTheBaseIsCappedAndTheTotalIsZeroWithoutAVipLine(): void
    {
        $coupon = self::coupon(new FixedDiscount(1200, Currency::USD));
        $result = $this->price(base: 500, coupon: $coupon, segment: Segment::Vip);

        self::assertSame([['base', null], ['discount', 'coupon']], self::kinds($result));
        self::assertSame(-500, $result->lines[1]->amountMinor);
        self::assertSame(0, $result->totalMinor);
    }

    public function testPercentAboveHundredIsCappedAtTheBase(): void
    {
        $result = $this->price(base: 500, productDiscount: new PercentDiscount(150));

        self::assertSame(-500, $result->lines[1]->amountMinor);
        self::assertSame(0, $result->totalMinor);
    }

    public function testVipDiscountThatRoundsToZeroIsLeftOut(): void
    {
        $result = $this->price(base: 9, segment: Segment::Vip); // 5 % of 9 is 0.45

        self::assertSame([['base', null]], self::kinds($result));
        self::assertSame(9, $result->totalMinor);
    }

    public function testVipDiscountOfExactlyHalfAMinorUnitRoundsUp(): void
    {
        $result = $this->price(base: 10, segment: Segment::Vip); // 5 % of 10 is 0.5

        self::assertSame(-1, $result->lines[1]->amountMinor);
        self::assertSame(9, $result->totalMinor);
    }

    public function testRegularCustomerHasNoSegmentLine(): void
    {
        $result = $this->price(base: 10000, productDiscount: new PercentDiscount(10), segment: Segment::Regular);

        self::assertSame([['base', null], ['discount', 'product_discount']], self::kinds($result));
    }

    public function testFixedProductDiscountLabel(): void
    {
        $discount = new FixedDiscount(5005, Currency::CZK);
        $result = $this->price(base: 100000, currency: Currency::CZK, productDiscount: $discount);

        self::assertSame('Product discount 50.05 CZK', $result->lines[1]->label);
    }

    private function price(
        int $base,
        Currency $currency = Currency::USD,
        ?DiscountInterface $productDiscount = null,
        ?Coupon $coupon = null,
        Segment $segment = Segment::Regular,
    ): PricingResult {
        $input = new PricingInput($currency, $base, $productDiscount, $coupon, $segment, Fixtures::rates());

        return (new PriceCalculator())->price($input);
    }

    private static function coupon(DiscountInterface $discount): Coupon
    {
        return new Coupon(
            'SAVE',
            $discount,
            new DateTimeImmutable('2026-01-01T00:00:00Z'),
            new DateTimeImmutable('2026-12-31T23:59:59Z'),
            [],
            null,
            null,
        );
    }

    /** @return list<array{string, ?string, ?string, string, int, bool}> */
    private static function lines(PricingResult $result): array
    {
        return array_map(
            static fn (QuoteLine $l) => [
                $l->type->value,
                $l->kind?->value,
                $l->code,
                $l->label,
                $l->amountMinor,
                $l->applied,
            ],
            $result->lines,
        );
    }

    /** @return list<array{string, ?string}> */
    private static function kinds(PricingResult $result): array
    {
        return array_map(static fn (QuoteLine $l) => [$l->type->value, $l->kind?->value], $result->lines);
    }

    /** @return list<bool> */
    private static function applied(PricingResult $result): array
    {
        return array_map(static fn (QuoteLine $l) => $l->applied, $result->lines);
    }
}
