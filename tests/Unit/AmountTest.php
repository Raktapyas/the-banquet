<?php

namespace Tests\Unit;

use App\Payments\Amount;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

class AmountTest extends TestCase
{
    #[Test]
    public function comma_formatted_esewa_amount_equals_stored_decimal(): void
    {
        // Arrange
        $expected = '290000.00';
        $actual = '290,000.0';

        // Act
        $equals = Amount::equals($expected, $actual);

        // Assert
        $this->assertTrue($equals);
    }

    #[Test]
    public function integer_and_decimal_scale_are_equal(): void
    {
        $this->assertTrue(Amount::equals('290000.00', '290000'));
        $this->assertTrue(Amount::equals('290000.00', 290000));
    }

    #[Test]
    public function different_amounts_are_not_equal(): void
    {
        $this->assertFalse(Amount::equals('290000.00', '290000.01'));
    }

    #[Test]
    public function non_numeric_values_are_never_equal(): void
    {
        $this->assertFalse(Amount::equals('290000.00', 'abc'));
        $this->assertFalse(Amount::equals('290000.00', ''));
        $this->assertFalse(Amount::equals('290000.00', null));
        $this->assertFalse(Amount::equals('abc', '290000.00'));
    }

    #[Test]
    public function normalize_strips_commas_and_spaces(): void
    {
        $this->assertSame('290000.0', Amount::normalize(' 290,000.0 '));
        $this->assertSame('1999.50', Amount::normalize('1 999.50'));
        $this->assertSame('290000', Amount::normalize(290000));
    }

    #[Test]
    #[DataProvider('invalidAmounts')]
    public function normalize_rejects_invalid_values(mixed $value): void
    {
        $this->expectException(InvalidArgumentException::class);

        Amount::normalize($value);
    }

    public static function invalidAmounts(): array
    {
        return [
            'non-numeric string' => ['abc'],
            'empty string' => [''],
            'null' => [null],
            'boolean' => [true],
            'array' => [['290000']],
        ];
    }

    #[Test]
    public function to_paisa_converts_rupees_to_integer_paisa(): void
    {
        $this->assertSame(29000000, Amount::toPaisa('290000.00'));
        $this->assertSame(199950, Amount::toPaisa('1999.50'));
        $this->assertSame(1, Amount::toPaisa('0.01'));
    }

    #[Test]
    public function to_paisa_throws_for_fractional_paisa(): void
    {
        $this->expectException(InvalidArgumentException::class);

        Amount::toPaisa('1.005');
    }
}
