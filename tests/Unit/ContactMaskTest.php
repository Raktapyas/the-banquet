<?php

namespace Tests\Unit;

use App\Support\ContactMask;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

class ContactMaskTest extends TestCase
{
    #[Test]
    public function it_masks_the_middle_digits_of_a_phone_number(): void
    {
        $this->assertSame('98******67', ContactMask::phone('9801234567'));
    }

    #[Test]
    public function it_ignores_formatting_when_masking_a_phone_number(): void
    {
        $this->assertSame('97*********67', ContactMask::phone('+977-9801234567'));
    }

    #[Test]
    public function it_returns_a_placeholder_for_a_missing_phone_number(): void
    {
        $this->assertSame('—', ContactMask::phone(null));
        $this->assertSame('—', ContactMask::phone('   '));
    }

    #[Test]
    public function it_masks_the_local_part_of_an_email_address(): void
    {
        $this->assertSame('s***@example.com', ContactMask::email('sita.sharma@example.com'));
    }

    #[Test]
    public function it_returns_null_for_a_missing_email_address(): void
    {
        $this->assertNull(ContactMask::email(null));
        $this->assertNull(ContactMask::email('   '));
    }
}
