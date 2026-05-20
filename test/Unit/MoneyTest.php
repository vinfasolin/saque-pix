<?php

declare(strict_types=1);

namespace HyperfTest\Unit;

use App\Support\Money;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class MoneyTest extends TestCase
{
    #[DataProvider('validMoneyProvider')]
    public function testNormalizeValidMoneyValues(string|int|float $value, string $expected): void
    {
        $this->assertSame($expected, Money::normalize($value));
    }

    public static function validMoneyProvider(): array
    {
        return [
            'integer string' => ['100', '100.00'],
            'integer number' => [100, '100.00'],
            'one decimal place' => ['100.5', '100.50'],
            'two decimal places' => ['100.55', '100.55'],
            'zero' => ['0', '0.00'],
            'zero with decimals' => ['0.01', '0.01'],
            'float with one decimal place' => [100.5, '100.50'],
            'value with spaces' => [' 150.75 ', '150.75'],
            'maximum integer digits' => ['9999999999999.99', '9999999999999.99'],
        ];
    }

    #[DataProvider('invalidMoneyProvider')]
    public function testNormalizeRejectsInvalidMoneyValues(string|int|float $value): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Valor monetário inválido.');

        Money::normalize($value);
    }

    public static function invalidMoneyProvider(): array
    {
        return [
            'negative value' => ['-1.00'],
            'comma decimal separator' => ['10,50'],
            'more than two decimal places' => ['10.999'],
            'empty string' => [''],
            'letters' => ['abc'],
            'mixed letters and numbers' => ['10abc'],
            'too many integer digits' => ['10000000000000.00'],
            'space between numbers' => ['10 00'],
        ];
    }

    public function testSubtractMoney(): void
    {
        $this->assertSame('50.25', Money::subtract('100.75', '50.50'));
    }

    public function testSubtractReturnsZeroWhenValuesAreEqual(): void
    {
        $this->assertSame('0.00', Money::subtract('100.00', '100.00'));
    }

    public function testSubtractNormalizesValuesBeforeCalculation(): void
    {
        $this->assertSame('49.50', Money::subtract('100', '50.5'));
    }

    public function testSubtractRejectsNegativeResult(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Resultado monetário não pode ser negativo.');

        Money::subtract('50.00', '100.00');
    }

    public function testGreaterThanOrEqual(): void
    {
        $this->assertTrue(Money::greaterThanOrEqual('100.00', '99.99'));
        $this->assertTrue(Money::greaterThanOrEqual('100.00', '100.00'));
        $this->assertFalse(Money::greaterThanOrEqual('99.99', '100.00'));
    }

    public function testGreaterThanOrEqualNormalizesValuesBeforeComparison(): void
    {
        $this->assertTrue(Money::greaterThanOrEqual('100', '99.99'));
        $this->assertTrue(Money::greaterThanOrEqual('100.5', '100.50'));
        $this->assertFalse(Money::greaterThanOrEqual('100.49', '100.50'));
    }
}