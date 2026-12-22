<?php

namespace App\Http\Controllers\Admin;

use App\Enums\BanquetStatus;
use App\Enums\District;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreBanquetRequest;
use App\Http\Requests\Admin\UpdateBanquetRequest;
use App\Models\Banquet;
use App\Support\PublicStorage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BanquetController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Banquet::class);

        $user = $request->user();
        $status = $request->filled('status')
            ? BanquetStatus::tryFrom((string) $request->query('status'))
            : null;

        $query = Banquet::query()->withCount(['packages', 'bookings', 'galleryImages']);

        if ($user->isBanquetAdmin()) {
            $query->whereKey($user->banquet_id ?? 0);
        }

        if ($status) {
            $query->where('status', $status);
        }

        $banquets = $query
            ->orderByRaw('CASE WHEN status = ? THEN 0 ELSE 1 END', [BanquetStatus::Pending->value])
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        return view('admin.banquets.index', [
            'banquets' => $banquets,
            'statuses' => BanquetStatus::cases(),
            'status' => $status,
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', Banquet::class);

        return view('admin.banquets.create', [
            'banquet' => new Banquet(['amenities' => []]),
            'districts' => District::cases(),
        ]);
    }

    public function store(StoreBanquetRequest $request): RedirectResponse
    {
        $data = $request->banquetData();
        $data['cover_image'] = $this->resolveCoverImage($request, $data['cover_image'] ?? null);

        $banquet = Banquet::query()->create($data);
        $banquet->refresh();

        return redirect()
            ->route('admin.banquets.edit', $banquet)
            ->with('status', 'Venue created. It stays pending until a super admin approves it.');
    }

    public function edit(Banquet $banquet): View
    {
        $this->authorize('update', $banquet);

        return view('admin.banquets.edit', [
            'banquet' => $banquet,
            'districts' => District::cases(),
        ]);
    }

    public function update(UpdateBanquetRequest $request, Banquet $banquet): RedirectResponse
    {
        $data = $request->banquetData();
        $data['cover_image'] = $this->resolveCoverImage($request, $data['cover_image'] ?? null, $banquet);

        $banquet->update($data);

        return redirect()
            ->route('admin.banquets.edit', $banquet)
            ->with('status', 'Venue updated.');
    }

    public function destroy(Banquet $banquet): RedirectResponse
    {
        $this->authorize('delete', $banquet);

        $banquet->delete();

        return redirect()
            ->route('admin.banquets.index')
            ->with('status', 'Venue deleted.');
    }

    public function approve(Banquet $banquet): RedirectResponse
    {
        $this->authorize('approve', $banquet);

        $banquet->update(['status' => BanquetStatus::Approved]);

        return back()->with('status', "{$banquet->name} is now approved and publicly visible.");
    }

    public function reject(Banquet $banquet): RedirectResponse
    {
        $this->authorize('reject', $banquet);

        $banquet->update(['status' => BanquetStatus::Rejected]);

        return back()->with('status', "{$banquet->name} has been rejected.");
    }

    private function resolveCoverImage(Request $request, ?string $current, ?Banquet $banquet = null): ?string
    {
        if ($request->hasFile('cover_image_file')) {
            PublicStorage::delete($banquet?->cover_image);

            return PublicStorage::store($request->file('cover_image_file'), 'gallery');
        }

        if ($banquet && $current !== $banquet->cover_image) {
            PublicStorage::delete($banquet->cover_image);
        }

        return $current;
    }
}
