<?php

namespace App\Http\Controllers\Site;

use App\Actions\Bookings\CreateBooking;
use App\Enums\PaymentProvider;
use App\Enums\SlotOption;
use App\Exceptions\SlotUnavailableException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Public\StoreBookingRequest;
use App\Models\Banquet;
use App\Models\Booking;
use App\Payments\PaymentGatewayManager;
use App\Services\AvailabilityService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Throwable;

class BookingController extends Controller
{
    public function create(Request $request, Banquet $banquet, AvailabilityService $availability): View
    {
        abort_unless($banquet->isApproved(), 404);

        $today = Carbon::today();
        $maxDate = $today->copy()->addYears(2);

        $date = $this->parseDate($request->query('date'), $today, $maxDate)
            ?? $today->copy()->addDay()->startOfDay();

        $slot = SlotOption::tryFrom((string) $request->query('slot'));

        $packages = $banquet->activePackages()->get();

        $selectedPackage = $request->filled('package')
            ? $packages->firstWhere('id', (int) $request->query('package'))
            : null;

        return view('site.bookings.create', [
            'banquet' => $banquet,
            'packages' => $packages,
            'selectedDate' => $date,
            'selectedSlot' => $slot,
            'selectedPackageId' => $selectedPackage?->getKey(),
            'availability' => $availability->forDate($banquet, $date),
            'minDate' => $today->toDateString(),
            'maxDate' => $maxDate->toDateString(),
        ]);
    }

    public function store(StoreBookingRequest $request, Banquet $banquet, CreateBooking $createBooking): RedirectResponse
    {
        abort_unless($banquet->isApproved(), 404);

        $validated = $request->validated();

        $package = $banquet->activePackages()->whereKey($validated['package_id'])->firstOrFail();

        try {
            $booking = $createBooking->handle($banquet, $package, [
                'event_date' => $validated['event_date'],
                'slot' => $validated['slot'],
                'guest_count' => (int) $validated['guest_count'],
                'customer_name' => $validated['customer_name'],
                'customer_phone' => $validated['customer_phone'],
                'customer_email' => $validated['customer_email'] ?? null,
            ]);
        } catch (SlotUnavailableException $exception) {
            return back()->withInput()->withErrors(['slot' => $exception->getMessage()]);
        }

        return redirect()
            ->route('bookings.show', ['booking' => $booking->booking_code])
            ->with('status', 'Your slot is held for '.config('booking.hold_minutes', 30).' minutes. Complete payment to confirm your booking.');
    }

    public function show(Booking $booking): View
    {
        $booking->load(['banquet', 'package', 'slots', 'payments']);

        $gateways = [];

        foreach (PaymentProvider::cases() as $provider) {
            $gateways[$provider->value] = app(PaymentGatewayManager::class)
                ->for($provider)
                ->isConfigured();
        }

        return view('site.bookings.show', [
            'booking' => $booking,
            'banquet' => $booking->banquet,
            'gateways' => $gateways,
        ]);
    }

    private function parseDate(mixed $value, Carbon $today, Carbon $maxDate): ?Carbon
    {
        if (! is_string($value) || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            return null;
        }

        try {
            $date = Carbon::createFromFormat('Y-m-d', $value)->startOfDay();
        } catch (Throwable) {
            return null;
        }

        if (! $date instanceof Carbon || $date->toDateString() !== $value) {
            return null;
        }

        if ($date->lt($today) || $date->gt($maxDate)) {
            return null;
        }

        return $date;
    }
}
