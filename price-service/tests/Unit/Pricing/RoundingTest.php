<?php

declare(strict_types=1);

namespace App\Tests\Unit\Pricing;

use App\Pricing\Rounding;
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

    public function testRejectsANonPositiveDenominator(): void
    {
        $this->expectException(InvalidArgumentException::class);
        Rounding::divide('10', '0');
    }

    public function testRejectsDecimals(): void
    {
        $this->expectException(InvalidArgumentException::class);
        Rounding::divide('1.5', '1');
    }
}
