<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Bookings\ApproveBooking;
use App\Actions\Bookings\CancelBooking;
use App\Actions\Bookings\RejectBooking;
use App\Enums\BookingStatus;
use App\Exceptions\InvalidBookingStatusTransition;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CancelBookingRequest;
use App\Http\Requests\Admin\UpdateBookingNotesRequest;
use App\Models\Booking;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BookingController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Booking::class);

        $user = $request->user();
        $status = $request->filled('status')
            ? BookingStatus::tryFrom((string) $request->query('status'))
            : null;

        $bookings = Booking::query()
            ->with(['banquet', 'package'])
            ->when(
                $user->isBanquetAdmin(),
                fn ($query) => $query->where('banquet_id', $user->banquet_id ?? 0),
            )
            ->when($status, fn ($query) => $query->where('status', $status))
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        return view('admin.bookings.index', [
            'bookings' => $bookings,
            'statuses' => BookingStatus::cases(),
            'status' => $status,
        ]);
    }

    public function show(Booking $booking): View
    {
        $this->authorize('view', $booking);

        $booking->load(['banquet', 'package', 'payments', 'slots']);

        return view('admin.bookings.show', [
            'booking' => $booking,
        ]);
    }

    public function updateNotes(UpdateBookingNotesRequest $request, Booking $booking): RedirectResponse
    {
        $this->authorize('update', $booking);

        $booking->update([
            'notes' => $request->validated('notes'),
        ]);

        return back()->with('status', 'Booking notes saved.');
    }

    public function approve(Booking $booking, ApproveBooking $action): RedirectResponse
    {
        $this->authorize('approve', $booking);

        try {
            $action->handle($booking);
        } catch (InvalidBookingStatusTransition $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return back()->with('status', "Booking {$booking->booking_code} approved and confirmed.");
    }

    public function reject(Booking $booking, RejectBooking $action): RedirectResponse
    {
        $this->authorize('reject', $booking);

        try {
            $action->handle($booking);
        } catch (InvalidBookingStatusTransition $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return back()->with('status', "Booking {$booking->booking_code} rejected and its slot released.");
    }

    public function cancel(CancelBookingRequest $request, Booking $booking, CancelBooking $action): RedirectResponse
    {
        $this->authorize('cancel', $booking);

        try {
            $action->handle($booking, $request->validated('reason'));
        } catch (InvalidBookingStatusTransition $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return back()->with('status', "Booking {$booking->booking_code} cancelled.");
    }
}
