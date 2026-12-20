<?php

namespace App\Http\Controllers\Site;

use App\Enums\District;
use App\Http\Controllers\Controller;
use App\Http\Requests\Public\BanquetIndexRequest;
use App\Models\Banquet;
use App\Services\AvailabilityService;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;

class BanquetController extends Controller
{
    public function index(BanquetIndexRequest $request): View
    {
        $filters = $request->filters();

        $banquets = Banquet::query()
            ->approved()
            ->withCount('activePackages')
            ->withMin('activePackages', 'price_per_plate')
            ->when(
                $filters['district'],
                fn (Builder $query, District $district) => $query->where('district', $district),
            )
            ->when(
                $filters['min_capacity'],
                fn (Builder $query, int $capacity) => $query->where('capacity', '>=', $capacity),
            )
            ->when(
                $filters['max_price'],
                fn (Builder $query, int $price) => $query->whereHas(
                    'activePackages',
                    fn (Builder $packageQuery) => $packageQuery->where('price_per_plate', '<=', $price),
                ),
            )
            ->orderBy('name')
            ->paginate(12)
            ->withQueryString();

        return view('site.banquets.index', [
            'banquets' => $banquets,
            'filters' => $filters,
            'districts' => District::cases(),
            'capacityOptions' => [200, 400, 600, 800],
            'priceOptions' => [1500, 2000, 3000],
        ]);
    }

    public function show(Banquet $banquet, AvailabilityService $availability): View
    {
        abort_unless($banquet->isApproved(), 404);

        $banquet->load([
            'activePackages',
            'activeGalleryImages',
        ]);

        return view('site.banquets.show', [
            'banquet' => $banquet,
            'minPrice' => $banquet->activePackages->min('price_per_plate'),
            'calendar' => $availability->calendar($banquet, Carbon::today(), 14),
        ]);
    }
}
