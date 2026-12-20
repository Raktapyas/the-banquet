<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PackageType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StorePackageRequest;
use App\Http\Requests\Admin\UpdatePackageRequest;
use App\Models\Banquet;
use App\Models\Package;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class PackageController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Package::class);

        $user = $request->user();

        $packages = Package::query()
            ->with('banquet')
            ->when(
                $user->isBanquetAdmin(),
                fn ($query) => $query->where('banquet_id', $user->banquet_id ?? 0),
            )
            ->orderBy('banquet_id')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->paginate(15);

        return view('admin.packages.index', [
            'packages' => $packages,
        ]);
    }

    public function create(Request $request): View
    {
        $user = $request->user();
        $banquets = $this->availableBanquets($request);

        if ($banquets->isEmpty()) {
            abort(403, 'No venue is assigned to your account.');
        }

        $selected = $user->isSuperAdmin() && $request->filled('banquet')
            ? $banquets->firstWhere('slug', (string) $request->query('banquet'))
            : null;
        $selected ??= $banquets->first();

        $this->authorize('create', [Package::class, $selected]);

        return view('admin.packages.create', [
            'package' => new Package([
                'banquet_id' => $selected->getKey(),
                'type' => PackageType::Wedding,
                'includes_hall' => false,
                'is_active' => true,
                'sort_order' => 0,
                'features' => [],
            ]),
            'banquets' => $banquets,
            'selectedBanquet' => $selected,
            'types' => PackageType::cases(),
        ]);
    }

    public function store(StorePackageRequest $request): RedirectResponse
    {
        $banquet = $request->effectiveBanquet();

        Package::query()->create($request->packageData($banquet));

        return redirect()
            ->route('admin.packages.index')
            ->with('status', 'Package created.');
    }

    public function edit(Package $package): View
    {
        $this->authorize('update', $package);

        $package->load('banquet');

        return view('admin.packages.edit', [
            'package' => $package,
            'banquets' => collect([$package->banquet]),
            'selectedBanquet' => $package->banquet,
            'types' => PackageType::cases(),
        ]);
    }

    public function update(UpdatePackageRequest $request, Package $package): RedirectResponse
    {
        $package->update($request->packageData($package));

        return redirect()
            ->route('admin.packages.index')
            ->with('status', 'Package updated.');
    }

    public function destroy(Package $package): RedirectResponse
    {
        $this->authorize('delete', $package);

        $package->delete();

        return redirect()
            ->route('admin.packages.index')
            ->with('status', 'Package deleted.');
    }

    /**
     * @return Collection<int, Banquet>
     */
    private function availableBanquets(Request $request): Collection
    {
        $user = $request->user();

        return $user->isSuperAdmin()
            ? Banquet::query()->orderBy('name')->get()
            : Banquet::query()->whereKey($user->banquet_id ?? 0)->get();
    }
}
