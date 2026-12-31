<?php

namespace Tests\Unit;

use App\Support\MoneyInput;
use PHPUnit\Framework\TestCase;

class MoneyInputTest extends TestCase
{
    public function test_parses_colombian_and_decimal_money_formats(): void
    {
        $this->assertSame('100000.00', MoneyInput::parse('100.000'));
        $this->assertSame('100000.00', MoneyInput::parse('100.000,00'));
        $this->assertSame('1250000.50', MoneyInput::parse('1.250.000,50'));
        $this->assertSame('1000000.00', MoneyInput::parse('1.000.000'));
        $this->assertSame('99500.25', MoneyInput::parse('99.500,25'));
        $this->assertSame('100000.50', MoneyInput::parse('100000.50'));
        $this->assertSame('100000.00', MoneyInput::parse(100000));
        $this->assertNull(MoneyInput::parse(''));
        $this->assertNull(MoneyInput::parse(null));
    }

    public function test_formats_decimal_into_colombian_mask(): void
    {
        $this->assertSame('100.000,00', MoneyInput::format('100000.00'));
        $this->assertSame('1.250.000,50', MoneyInput::format(1250000.5));
        $this->assertNull(MoneyInput::format(null));
    }
}
