<?php

namespace Tests\Unit;

use App\Models\Banquet;
use App\Models\Package;
use App\Services\PricingCalculator;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

class PricingCalculatorTest extends TestCase
{
    private function calculator(): PricingCalculator
    {
        return new PricingCalculator;
    }

    private function banquet(string $hallCharge = '150000'): Banquet
    {
        return new Banquet(['hall_charge' => $hallCharge]);
    }

    private function package(string $rate, bool $includesHall): Package
    {
        return new Package(['price_per_plate' => $rate, 'includes_hall' => $includesHall]);
    }

    #[Test]
    public function it_multiplies_the_rate_by_guests_when_the_package_includes_the_hall(): void
    {
        $quote = $this->calculator()->quote($this->banquet(), $this->package('2000', true), 100);

        $this->assertSame([
            'package_rate' => '2000.00',
            'hall_charge' => '0.00',
            'total_amount' => '200000.00',
        ], $quote);
    }

    #[Test]
    public function it_adds_the_banquet_hall_charge_when_the_package_excludes_the_hall(): void
    {
        $quote = $this->calculator()->quote($this->banquet(), $this->package('2000', false), 100);

        $this->assertSame('2000.00', $quote['package_rate']);
        $this->assertSame('150000.00', $quote['hall_charge']);
        $this->assertSame('350000.00', $quote['total_amount']);
    }

    #[Test]
    public function it_keeps_decimal_precision_in_the_total(): void
    {
        $quote = $this->calculator()->quote($this->banquet('1000.25'), $this->package('1999.50', false), 3);

        $this->assertSame('1999.50', $quote['package_rate']);
        $this->assertSame('1000.25', $quote['hall_charge']);
        $this->assertSame('6998.75', $quote['total_amount']);
    }

    #[Test]
    public function a_zero_hall_charge_adds_nothing(): void
    {
        $quote = $this->calculator()->quote($this->banquet('0'), $this->package('1200', false), 10);

        $this->assertSame('0.00', $quote['hall_charge']);
        $this->assertSame('12000.00', $quote['total_amount']);
    }
}
