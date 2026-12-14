<?php

namespace Tests\Unit\Support;

use App\Support\Money;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class MoneyTest extends TestCase
{
    public function test_decimal_strings_round_to_minor_units_without_float_arithmetic(): void
    {
        $this->assertSame(123_456_789, Money::toMinorUnits('1234567.89'));
        $this->assertSame(10_001, Money::toMinorUnits('100.005'));
        $this->assertSame(-10_001, Money::toMinorUnits('-100.005'));
        $this->assertSame('1234567.89', Money::fromMinorUnits(123_456_789));
    }

    public function test_discounted_product_prices_round_to_nearest_thousand_vnd(): void
    {
        $this->assertSame(117_300_000, Money::finalProductUnitPrice('1234567.00', 5));
        $this->assertSame(123_456_700, Money::finalProductUnitPrice('1234567.00', 0));
        $this->assertSame(0, Money::finalProductUnitPrice('1234567.00', 100));
    }

    public function test_vnd_formatting_and_rounded_division_are_stable(): void
    {
        $this->assertSame('1.234.567', Money::formatVnd(123_456_789));
        $this->assertSame(3, Money::divideRounded(5, 2));
        $this->assertSame(2, Money::divideRounded(4, 2));
    }

    public function test_invalid_money_values_and_division_inputs_are_rejected(): void
    {
        try {
            Money::toMinorUnits('1,234.56');
            $this->fail('Expected invalid decimal amount to be rejected.');
        } catch (InvalidArgumentException) {
            $this->assertTrue(true);
        }

        $this->expectException(InvalidArgumentException::class);
        Money::divideRounded(-1, 0);
    }
}
