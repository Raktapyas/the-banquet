<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreGalleryImageRequest;
use App\Http\Requests\Admin\UpdateGalleryImageRequest;
use App\Models\Banquet;
use App\Models\GalleryImage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

class GalleryImageController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', GalleryImage::class);

        $user = $request->user();

        $images = GalleryImage::query()
            ->with('banquet')
            ->when(
                $user->isBanquetAdmin(),
                fn ($query) => $query->where('banquet_id', $user->banquet_id ?? 0),
            )
            ->orderBy('banquet_id')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->paginate(20);

        return view('admin.gallery.index', [
            'images' => $images,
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

        $this->authorize('create', [GalleryImage::class, $selected]);

        return view('admin.gallery.create', [
            'image' => new GalleryImage([
                'banquet_id' => $selected->getKey(),
                'is_active' => true,
                'sort_order' => 0,
            ]),
            'banquets' => $banquets,
            'selectedBanquet' => $selected,
        ]);
    }

    public function store(StoreGalleryImageRequest $request): RedirectResponse
    {
        $banquet = $request->effectiveBanquet();
        $data = $request->validated();

        $path = $data['path'] ?? null;

        if ($request->hasFile('image')) {
            $path = '/storage/'.$request->file('image')->store('gallery', 'public');
        }

        GalleryImage::query()->create([
            'banquet_id' => $banquet->getKey(),
            'path' => $path,
            'alt_text' => $data['alt_text'] ?? null,
            'sort_order' => (int) ($data['sort_order'] ?? 0),
            'is_active' => $request->boolean('is_active'),
        ]);

        return redirect()
            ->route('admin.gallery.index')
            ->with('status', 'Gallery image added.');
    }

    public function edit(GalleryImage $galleryImage): View
    {
        $this->authorize('update', $galleryImage);

        $galleryImage->load('banquet');

        return view('admin.gallery.edit', [
            'image' => $galleryImage,
            'banquets' => collect([$galleryImage->banquet]),
            'selectedBanquet' => $galleryImage->banquet,
        ]);
    }

    public function update(UpdateGalleryImageRequest $request, GalleryImage $galleryImage): RedirectResponse
    {
        $data = $request->validated();
        $path = $galleryImage->path;

        if ($request->hasFile('image')) {
            $this->deleteStoredFile($galleryImage->path);
            $path = '/storage/'.$request->file('image')->store('gallery', 'public');
        } elseif (! blank($data['path'] ?? null)) {
            $path = $data['path'];
        }

        $galleryImage->update([
            'path' => $path,
            'alt_text' => $data['alt_text'] ?? null,
            'sort_order' => (int) ($data['sort_order'] ?? $galleryImage->sort_order),
            'is_active' => $request->boolean('is_active'),
        ]);

        return redirect()
            ->route('admin.gallery.index')
            ->with('status', 'Gallery image updated.');
    }

    public function destroy(GalleryImage $galleryImage): RedirectResponse
    {
        $this->authorize('delete', $galleryImage);

        $this->deleteStoredFile($galleryImage->path);
        $galleryImage->delete();

        return redirect()
            ->route('admin.gallery.index')
            ->with('status', 'Gallery image removed.');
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

    private function deleteStoredFile(?string $path): void
    {
        if ($path && str_starts_with($path, '/storage/')) {
            Storage::disk('public')->delete(Str::after($path, '/storage/'));
        }
    }
}
