<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreAdminAccountRequest;
use App\Http\Requests\Admin\UpdateAdminAccountRequest;
use App\Models\Banquet;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class AdminAccountController extends Controller
{
    public function index(): View
    {
        $admins = User::query()
            ->where('role', UserRole::BanquetAdmin->value)
            ->with('banquet')
            ->orderBy('name')
            ->paginate(15);

        $superAdmins = User::query()
            ->where('role', UserRole::SuperAdmin->value)
            ->orderBy('name')
            ->get();

        return view('admin.admins.index', [
            'admins' => $admins,
            'superAdmins' => $superAdmins,
            'stats' => [
                'total_admins' => $admins->total(),
                'linked_venues' => User::query()
                    ->where('role', UserRole::BanquetAdmin->value)
                    ->whereNotNull('banquet_id')
                    ->count(),
                'unassigned_venues' => Banquet::query()->whereDoesntHave('admin')->count(),
                'super_admins' => $superAdmins->count(),
            ],
        ]);
    }

    public function create(): View
    {
        return view('admin.admins.create', [
            'admin' => new User(['role' => UserRole::BanquetAdmin]),
            'banquets' => $this->availableBanquets(),
        ]);
    }

    public function store(StoreAdminAccountRequest $request): RedirectResponse
    {
        $data = $request->validated();

        User::query()->create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => $data['password'],
            'role' => UserRole::BanquetAdmin,
            'banquet_id' => $data['banquet_id'],
            'email_verified_at' => now(),
        ]);

        return redirect()
            ->route('admin.admins.index')
            ->with('status', 'Banquet admin account created.');
    }

    public function edit(User $admin): View
    {
        abort_unless($admin->isBanquetAdmin(), 404);

        return view('admin.admins.edit', [
            'admin' => $admin,
            'banquets' => $this->availableBanquets($admin),
        ]);
    }

    public function update(UpdateAdminAccountRequest $request, User $admin): RedirectResponse
    {
        abort_unless($admin->isBanquetAdmin(), 404);

        $data = $request->validated();

        $attributes = [
            'name' => $data['name'],
            'email' => $data['email'],
            'banquet_id' => $data['banquet_id'],
        ];

        if (! blank($data['password'] ?? null)) {
            $attributes['password'] = $data['password'];
        }

        $admin->update($attributes);

        return redirect()
            ->route('admin.admins.index')
            ->with('status', 'Banquet admin account updated.');
    }

    public function destroy(User $admin): RedirectResponse
    {
        abort_unless($admin->isBanquetAdmin(), 404);

        $admin->delete();

        return redirect()
            ->route('admin.admins.index')
            ->with('status', 'Banquet admin account removed.');
    }

    /**
     * @return Collection<int, Banquet>
     */
    private function availableBanquets(?User $currentAdmin = null): Collection
    {
        return Banquet::query()
            ->where(function ($query) use ($currentAdmin): void {
                $query->whereDoesntHave('admin');

                if ($currentAdmin?->banquet_id) {
                    $query->orWhere('id', $currentAdmin->banquet_id);
                }
            })
            ->orderBy('name')
            ->get();
    }
}
