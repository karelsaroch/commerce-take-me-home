<?php

declare(strict_types=1);

namespace App\Tests\Unit\Pricing;

use App\Pricing\Currency;
use App\Pricing\ExchangeRates;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ExchangeRatesTest extends TestCase
{
    /**
     * Expected values computed independently with exact fractions.
     *
     * @return iterable<string, array{int, Currency, Currency, int}>
     */
    public static function conversions(): iterable
    {
        yield 'same currency is untouched' => [1234, Currency::EUR, Currency::EUR, 1234];
        yield 'from USD: 1102.08' => [1200, Currency::USD, Currency::EUR, 1102];
        yield 'to USD: 1088.85' => [1000, Currency::EUR, Currency::USD, 1089];
        yield 'cross rate through USD: 25214.5035' => [1000, Currency::EUR, Currency::CZK, 25215];
        yield 'cross rate through USD: 14764.73' => [500, Currency::GBP, Currency::CZK, 14765];
        yield 'down to fewer units: 99.149' => [2500, Currency::CZK, Currency::EUR, 99];
        yield 'exact' => [5000, Currency::USD, Currency::CZK, 115785];
    }

    #[DataProvider('conversions')]
    public function testConvertsAndRounds(int $amount, Currency $from, Currency $to, int $expected): void
    {
        self::assertSame($expected, Fixtures::rates()->convert($amount, $from, $to));
    }

    public function testExactlyHalfAMinorUnitRoundsAwayFromZero(): void
    {
        $rates = new ExchangeRates(['EUR' => '1.5', 'CZK' => '25', 'GBP' => '0.5']);

        self::assertSame(2, $rates->convert(1, Currency::USD, Currency::EUR)); // 1.5
        self::assertSame(5, $rates->convert(3, Currency::USD, Currency::EUR)); // 4.5
        self::assertSame(-2, $rates->convert(-1, Currency::USD, Currency::EUR)); // -1.5
        self::assertSame(1, $rates->convert(1, Currency::USD, Currency::GBP)); // 0.5
    }

    /** @return iterable<string, array{array<string, string>}> */
    public static function invalidRates(): iterable
    {
        yield 'missing currency' => [['EUR' => '0.9', 'CZK' => '23']];
        yield 'zero' => [['EUR' => '0', 'CZK' => '23', 'GBP' => '0.8']];
        yield 'negative' => [['EUR' => '-0.9', 'CZK' => '23', 'GBP' => '0.8']];
        yield 'not a decimal' => [['EUR' => '1e3', 'CZK' => '23', 'GBP' => '0.8']];
        yield 'empty' => [['EUR' => '', 'CZK' => '23', 'GBP' => '0.8']];
    }

    /** @param array<string, string> $rates */
    #[DataProvider('invalidRates')]
    public function testRejectsInvalidRates(array $rates): void
    {
        $this->expectException(InvalidArgumentException::class);
        new ExchangeRates($rates);
    }

    public function testIgnoresUnknownCurrencies(): void
    {
        $rates = new ExchangeRates(['EUR' => '0.9184', 'CZK' => '23.157', 'GBP' => '0.7842', 'JPY' => '150']);

        self::assertSame(1102, $rates->convert(1200, Currency::USD, Currency::EUR));
    }
}
