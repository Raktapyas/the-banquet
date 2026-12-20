<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Banquet;
use App\Models\User;
use Database\Seeders\BanquetSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class RoleAndPolicyTest extends TestCase
{
    use RefreshDatabase;

    private Banquet $banquet;

    private Banquet $otherBanquet;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(BanquetSeeder::class);
        $this->banquet = Banquet::query()->firstOrFail();
        $this->otherBanquet = Banquet::query()->whereKeyNot($this->banquet->getKey())->firstOrFail();
    }

    private function makeSuperAdmin(): User
    {
        return User::factory()->create([
            'role' => UserRole::SuperAdmin,
            'banquet_id' => null,
        ]);
    }

    private function makeBanquetAdmin(Banquet $banquet): User
    {
        return User::factory()->create([
            'role' => UserRole::BanquetAdmin,
            'banquet_id' => $banquet->getKey(),
        ]);
    }

    #[Test]
    public function super_admin_can_manage_any_banquet_and_approve_it(): void
    {
        $superAdmin = $this->makeSuperAdmin();

        $this->assertTrue(Gate::forUser($superAdmin)->allows('update', $this->banquet));
        $this->assertTrue(Gate::forUser($superAdmin)->allows('delete', $this->banquet));
        $this->assertTrue(Gate::forUser($superAdmin)->allows('approve', $this->banquet));
        $this->assertTrue(Gate::forUser($superAdmin)->allows('create', Banquet::class));
    }

    #[Test]
    public function banquet_admin_can_only_manage_their_own_banquet(): void
    {
        $owner = $this->makeBanquetAdmin($this->banquet);
        $otherOwner = $this->makeBanquetAdmin($this->otherBanquet);

        $this->assertTrue(Gate::forUser($owner)->allows('view', $this->banquet));
        $this->assertTrue(Gate::forUser($owner)->allows('update', $this->banquet));
        $this->assertFalse(Gate::forUser($owner)->allows('delete', $this->banquet));
        $this->assertFalse(Gate::forUser($owner)->allows('approve', $this->banquet));
        $this->assertFalse(Gate::forUser($owner)->allows('create', Banquet::class));
        $this->assertFalse(Gate::forUser($otherOwner)->allows('view', $this->banquet));
        $this->assertFalse(Gate::forUser($otherOwner)->allows('update', $this->banquet));
    }

    #[Test]
    public function role_middleware_allows_matching_roles_and_blocks_others(): void
    {
        Route::middleware(['web', 'role:super_admin'])
            ->get('/_test/super-only', fn () => 'allowed');

        $superAdmin = $this->makeSuperAdmin();
        $banquetAdmin = $this->makeBanquetAdmin($this->banquet);

        $this->actingAs($superAdmin)
            ->get('/_test/super-only')
            ->assertOk()
            ->assertSee('allowed');

        $this->actingAs($banquetAdmin)
            ->get('/_test/super-only')
            ->assertForbidden();

        $this->get('/_test/super-only')->assertForbidden();
    }
}
