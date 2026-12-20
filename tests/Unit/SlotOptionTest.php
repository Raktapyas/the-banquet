<?php

namespace Tests\Unit;

use App\Enums\SlotOption;
use App\Enums\TimeSlot;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

class SlotOptionTest extends TestCase
{
    #[Test]
    public function each_option_has_a_human_label(): void
    {
        $this->assertSame('Day', SlotOption::Day->label());
        $this->assertSame('Evening', SlotOption::Evening->label());
        $this->assertSame('Full day', SlotOption::FullDay->label());
    }

    #[Test]
    public function day_and_evening_map_to_their_single_ledger_slot(): void
    {
        $this->assertSame([TimeSlot::Day], SlotOption::Day->slots());
        $this->assertSame([TimeSlot::Evening], SlotOption::Evening->slots());
    }

    #[Test]
    public function full_day_maps_to_both_ledger_slots(): void
    {
        $this->assertSame([TimeSlot::Day, TimeSlot::Evening], SlotOption::FullDay->slots());
    }

    #[Test]
    public function only_the_full_day_option_is_flagged_as_full_day(): void
    {
        $this->assertTrue(SlotOption::FullDay->isFullDay());
        $this->assertFalse(SlotOption::Day->isFullDay());
        $this->assertFalse(SlotOption::Evening->isFullDay());
    }
}
