<?php

namespace Tests\Feature\Admin;

use App\Enums\TimeSlot;
use App\Models\BlockedDate;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class AdminBlockedDateTest extends TestCase
{
    use InteractsWithAdminFixtures;
    use RefreshDatabase;

    #[Test]
    public function banquet_admin_can_block_a_whole_day_for_their_own_venue(): void
    {
        $banquet = $this->makeBanquet();
        $admin = $this->makeBanquetAdmin($banquet);
        $date = now()->addDays(7)->toDateString();

        $response = $this->actingAs($admin)->post(route('admin.blocked-dates.store'), [
            'date' => $date,
            'time_slot' => '',
            'reason' => 'Private event',
        ]);

        $response->assertSessionHasNoErrors();
        $blocked = BlockedDate::query()->firstOrFail();
        $this->assertSame($banquet->getKey(), $blocked->banquet_id);
        $this->assertSame($date, $blocked->date->toDateString());
        $this->assertNull($blocked->time_slot);
        $this->assertSame($admin->getKey(), $blocked->created_by);
        $this->assertSame('Private event', $blocked->reason);
    }

    #[Test]
    public function banquet_admin_can_block_a_single_time_slot(): void
    {
        $banquet = $this->makeBanquet();
        $admin = $this->makeBanquetAdmin($banquet);

        $response = $this->actingAs($admin)->post(route('admin.blocked-dates.store'), [
            'date' => now()->addDays(8)->toDateString(),
            'time_slot' => TimeSlot::Evening->value,
            'reason' => 'Evening maintenance',
        ]);

        $response->assertSessionHasNoErrors();
        $this->assertSame(TimeSlot::Evening, BlockedDate::query()->firstOrFail()->time_slot);
    }

    #[Test]
    public function banquet_admin_cannot_block_a_date_for_another_venue(): void
    {
        $ownBanquet = $this->makeBanquet();
        $otherBanquet = $this->makeBanquet();
        $admin = $this->makeBanquetAdmin($ownBanquet);

        $response = $this->actingAs($admin)->post(route('admin.blocked-dates.store'), [
            'banquet_id' => $otherBanquet->getKey(),
            'date' => now()->addDays(9)->toDateString(),
        ]);

        $response->assertSessionHasNoErrors();
        $this->assertDatabaseHas('blocked_dates', ['banquet_id' => $ownBanquet->getKey()]);
        $this->assertDatabaseMissing('blocked_dates', ['banquet_id' => $otherBanquet->getKey()]);
    }

    #[Test]
    public function blocking_the_same_date_twice_for_one_venue_fails_validation(): void
    {
        $banquet = $this->makeBanquet();
        $admin = $this->makeBanquetAdmin($banquet);
        $date = now()->addDays(10)->toDateString();
        $this->makeBlockedDate($banquet, ['date' => $date]);

        $response = $this->actingAs($admin)->post(route('admin.blocked-dates.store'), [
            'date' => $date,
        ]);

        $response->assertSessionHasErrors('date');
        $this->assertSame(1, BlockedDate::query()->where('banquet_id', $banquet->getKey())->count());
    }

    #[Test]
    public function blocking_a_past_date_fails_validation(): void
    {
        $banquet = $this->makeBanquet();
        $admin = $this->makeBanquetAdmin($banquet);

        $response = $this->actingAs($admin)->post(route('admin.blocked-dates.store'), [
            'date' => now()->subDay()->toDateString(),
        ]);

        $response->assertSessionHasErrors('date');
        $this->assertSame(0, BlockedDate::query()->count());
    }

    #[Test]
    public function super_admin_can_block_a_date_for_a_chosen_venue(): void
    {
        $superAdmin = $this->makeSuperAdmin();
        $banquet = $this->makeBanquet();

        $response = $this->actingAs($superAdmin)->post(route('admin.blocked-dates.store'), [
            'banquet_id' => $banquet->getKey(),
            'date' => now()->addDays(11)->toDateString(),
        ]);

        $response->assertSessionHasNoErrors();
        $this->assertDatabaseHas('blocked_dates', ['banquet_id' => $banquet->getKey()]);
    }

    #[Test]
    public function banquet_admin_sees_only_their_own_venues_blocked_dates(): void
    {
        $ownBanquet = $this->makeBanquet(['name' => 'Own Venue']);
        $otherBanquet = $this->makeBanquet(['name' => 'Other Venue']);
        $this->makeBlockedDate($ownBanquet, ['reason' => 'Own Reason']);
        $this->makeBlockedDate($otherBanquet, ['reason' => 'Other Reason']);
        $admin = $this->makeBanquetAdmin($ownBanquet);

        $response = $this->actingAs($admin)->get(route('admin.blocked-dates.index'));

        $response->assertOk();
        $response->assertSee('Own Reason');
        $response->assertDontSee('Other Reason');
    }

    #[Test]
    public function banquet_admin_cannot_delete_another_venues_blocked_date(): void
    {
        $ownBanquet = $this->makeBanquet();
        $otherBanquet = $this->makeBanquet();
        $otherBlocked = $this->makeBlockedDate($otherBanquet);
        $admin = $this->makeBanquetAdmin($ownBanquet);

        $this->actingAs($admin)
            ->delete(route('admin.blocked-dates.destroy', $otherBlocked))
            ->assertForbidden();

        $this->assertDatabaseHas('blocked_dates', ['id' => $otherBlocked->getKey()]);
    }

    #[Test]
    public function banquet_admin_does_not_see_a_super_admins_name_on_blocked_dates(): void
    {
        $superAdmin = $this->makeSuperAdmin(['name' => 'Hidden Boss']);
        $banquet = $this->makeBanquet();
        $admin = $this->makeBanquetAdmin($banquet);
        $this->makeBlockedDate($banquet, [
            'created_by' => $superAdmin->getKey(),
            'reason' => 'Platform hold',
        ]);

        $response = $this->actingAs($admin)->get(route('admin.blocked-dates.index'));

        $response->assertOk();
        $response->assertDontSee('Hidden Boss');
        $response->assertSee('The Banquet Team');
    }

    #[Test]
    public function banquet_admin_sees_you_for_their_own_blocked_date(): void
    {
        $banquet = $this->makeBanquet();
        $admin = $this->makeBanquetAdmin($banquet);
        $this->makeBlockedDate($banquet, ['created_by' => $admin->getKey()]);

        $response = $this->actingAs($admin)->get(route('admin.blocked-dates.index'));

        $response->assertOk();
        $response->assertSee('You');
    }

    #[Test]
    public function super_admin_sees_the_real_creator_name_on_blocked_dates(): void
    {
        $superAdmin = $this->makeSuperAdmin(['name' => 'Visible Boss']);
        $banquet = $this->makeBanquet();
        $this->makeBlockedDate($banquet, ['created_by' => $superAdmin->getKey()]);

        $response = $this->actingAs($superAdmin)->get(route('admin.blocked-dates.index'));

        $response->assertOk();
        $response->assertSee('Visible Boss');
    }
}
