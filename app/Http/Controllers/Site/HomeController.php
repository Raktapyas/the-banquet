<?php

namespace App\Http\Controllers\Site;

use App\Enums\District;
use App\Http\Controllers\Controller;
use App\Models\Banquet;
use App\Models\GalleryImage;
use App\Models\Package;
use Illuminate\Contracts\View\View;

class HomeController extends Controller
{
    public function __invoke(): View
    {
        $approvedCounts = Banquet::query()
            ->approved()
            ->selectRaw('district, COUNT(*) as total')
            ->groupBy('district')
            ->pluck('total', 'district');

        $districtCards = collect(District::cases())
            ->map(fn (District $district): array => [
                'district' => $district,
                'count' => (int) ($approvedCounts[$district->value] ?? 0),
            ]);

        $featuredBanquets = Banquet::query()
            ->approved()
            ->withCount('activePackages')
            ->withMin('activePackages', 'price_per_plate')
            ->latest()
            ->limit(6)
            ->get();

        $packages = Package::query()
            ->active()
            ->whereHas('banquet', fn ($query) => $query->approved())
            ->with('banquet')
            ->orderBy('sort_order')
            ->limit(6)
            ->get();

        $gallery = GalleryImage::query()
            ->where('is_active', true)
            ->whereHas('banquet', fn ($query) => $query->approved())
            ->with('banquet')
            ->orderBy('sort_order')
            ->limit(6)
            ->get();

        return view('site.home', [
            'districtCards' => $districtCards,
            'featuredBanquets' => $featuredBanquets,
            'packages' => $packages,
            'gallery' => $gallery,
        ]);
    }
}
