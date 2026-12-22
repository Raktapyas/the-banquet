<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreBlockedDateRequest;
use App\Models\Banquet;
use App\Models\BlockedDate;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BlockedDateController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', BlockedDate::class);

        $user = $request->user();

        $blockedDates = BlockedDate::query()
            ->with($user->isSuperAdmin() ? ['banquet', 'createdBy'] : ['banquet'])
            ->when(
                $user->isBanquetAdmin(),
                fn ($query) => $query->where('banquet_id', $user->banquet_id ?? 0),
            )
            ->orderByDesc('date')
            ->orderByDesc('id')
            ->paginate(20);

        $banquets = $user->isSuperAdmin()
            ? Banquet::query()->orderBy('name')->get()
            : Banquet::query()->whereKey($user->banquet_id ?? 0)->get();

        return view('admin.blocked-dates.index', [
            'blockedDates' => $blockedDates,
            'banquets' => $banquets,
            'selectedBanquet' => $banquets->first(),
        ]);
    }

    public function store(StoreBlockedDateRequest $request): RedirectResponse
    {
        $banquet = $request->effectiveBanquet();
        $data = $request->validated();

        BlockedDate::query()->create([
            'banquet_id' => $banquet->getKey(),
            'date' => $data['date'],
            'time_slot' => $data['time_slot'] ?? null,
            'reason' => $data['reason'] ?? null,
            'created_by' => $request->user()->getKey(),
        ]);

        return back()->with('status', 'Date blocked.');
    }

    public function destroy(BlockedDate $blockedDate): RedirectResponse
    {
        $this->authorize('delete', $blockedDate);

        $blockedDate->delete();

        return back()->with('status', 'Blocked date removed.');
    }
}
