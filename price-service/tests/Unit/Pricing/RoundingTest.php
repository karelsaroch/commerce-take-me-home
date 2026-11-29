<?php

declare(strict_types=1);

namespace App\Tests\Unit\Pricing;

use App\Pricing\Rounding;
use DivisionByZeroError;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class RoundingTest extends TestCase
{
    /** @return iterable<string, array{numeric-string, numeric-string, int}> */
    public static function fractions(): iterable
    {
        yield 'exact' => ['30', '10', 3];
        yield 'below half' => ['14', '10', 1];
        yield 'exactly half rounds up' => ['15', '10', 2];
        yield 'above half' => ['16', '10', 2];
        yield 'zero point five' => ['5', '10', 1];
        yield 'negative exactly half rounds away from zero' => ['-15', '10', -2];
        yield 'negative below half' => ['-14', '10', -1];
        yield 'negative zero point five' => ['-5', '10', -1];
        yield 'zero' => ['0', '7', 0];
        yield 'just below half of an odd denominator' => ['1', '3', 0];
        yield 'just above half of an odd denominator' => ['2', '3', 1];
        yield 'decimal numerator' => ['1102.08', '1', 1102];
        yield 'decimal exactly half' => ['2.5', '1', 3];
        yield 'negative decimal exactly half' => ['-2.5', '1', -3];
        yield 'decimal denominator: 1000 / 0.9184 = 1088.85' => ['1000', '0.9184', 1089];
        yield 'half far beyond the first decimal: 0.4999999999' => ['4999999999', '10000000000', 0];
        yield 'just above half far beyond the first decimal' => ['5000000001', '10000000000', 1];
    }

    /**
     * @param numeric-string $numerator
     * @param numeric-string $denominator
     */
    #[DataProvider('fractions')]
    public function testDividesAndRoundsHalfAwayFromZero(string $numerator, string $denominator, int $expected): void
    {
        self::assertSame($expected, Rounding::divide($numerator, $denominator));
    }

    public function testPercentOf(): void
    {
        self::assertSame(440, Rounding::percentOf(8800, 5));
        self::assertSame(1, Rounding::percentOf(10, 5)); // 0.5
        self::assertSame(0, Rounding::percentOf(9, 5)); // 0.45
        self::assertSame(1000, Rounding::percentOf(10000, 10));
    }

    public function testRejectsADivisionByZero(): void
    {
        $this->expectException(DivisionByZeroError::class);
        Rounding::divide('10', '0');
    }

    public function testRejectsAnAmountThatDoesNotFitAnInteger(): void
    {
        $this->expectException(InvalidArgumentException::class);
        Rounding::divide(PHP_INT_MAX . '0', '1');
    }
}
