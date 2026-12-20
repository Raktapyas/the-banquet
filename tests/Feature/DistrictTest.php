<?php

namespace Tests\Feature;

use App\Enums\District;
use Illuminate\Support\Facades\Validator;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class DistrictTest extends TestCase
{
    #[Test]
    public function district_enum_has_exactly_the_three_valley_districts(): void
    {
        $this->assertCount(3, District::cases());
        $this->assertSame(['kathmandu', 'bhaktapur', 'lalitpur'], District::values());
    }

    #[Test]
    public function district_labels_are_human_readable(): void
    {
        $this->assertSame('Kathmandu', District::Kathmandu->label());
        $this->assertSame('Bhaktapur', District::Bhaktapur->label());
        $this->assertSame('Lalitpur', District::Lalitpur->label());
    }

    #[Test]
    public function district_validation_accepts_only_the_three_allowed_values(): void
    {
        foreach (District::cases() as $district) {
            $validator = Validator::make(
                ['district' => $district->value],
                ['district' => District::validationRule()],
            );

            $this->assertTrue($validator->passes(), "Expected {$district->value} to be valid.");
        }

        $validator = Validator::make(
            ['district' => 'pokhara'],
            ['district' => District::validationRule()],
        );

        $this->assertTrue($validator->fails());
    }
}
