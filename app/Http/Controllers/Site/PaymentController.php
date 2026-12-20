<?php

namespace App\Http\Controllers\Site;

use App\Actions\Payments\ReconcileBookingPayments;
use App\Actions\Payments\ReconcilePayment;
use App\Actions\Payments\StartPayment;
use App\Actions\Payments\VerifyPayment;
use App\Enums\PaymentProvider;
use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Payment;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class PaymentController extends Controller
{
    public function start(Request $request, Booking $booking, PaymentProvider $provider, StartPayment $startPayment): View|RedirectResponse
    {
        $result = $startPayment->handle($booking, $provider);

        if (! $result->isReady()) {
            return redirect()
                ->route('bookings.show', ['booking' => $booking->booking_code])
                ->with('error', $result->message ?? 'Online payment is not available for this booking.');
        }

        $start = $result->start;

        if ($start->isRedirect()) {
            return redirect()->away((string) $start->redirectUrl);
        }

        return view('site.payments.redirect', [
            'booking' => $booking,
            'provider' => $provider,
            'action' => $start->formAction,
            'fields' => $start->formFields,
        ]);
    }

    public function esewaReturn(Request $request, VerifyPayment $verifyPayment, ReconcilePayment $reconcilePayment): RedirectResponse
    {
        $uuid = $request->query('transaction_uuid');
        abort_unless(is_string($uuid) && $uuid !== '', 404);

        $payment = Payment::query()
            ->where('provider', PaymentProvider::Esewa)
            ->where('transaction_uuid', $uuid)
            ->firstOrFail();

        $result = $request->query->has('data')
            ? $verifyPayment->handle($payment, $request->query())
            : $reconcilePayment->handle($payment);

        return $this->redirectToBooking($payment, $result->notice->key, $result->notice->message);
    }

    public function khaltiReturn(Request $request, VerifyPayment $verifyPayment): RedirectResponse
    {
        $pidx = $request->query('pidx');
        abort_unless(is_string($pidx) && $pidx !== '', 404);

        $payment = Payment::query()
            ->where('provider', PaymentProvider::Khalti)
            ->where('provider_pidx', $pidx)
            ->firstOrFail();

        $result = $verifyPayment->handle($payment, $request->query());

        return $this->redirectToBooking($payment, $result->notice->key, $result->notice->message);
    }

    public function checkPayment(Booking $booking, ReconcileBookingPayments $reconcileBookingPayments): RedirectResponse
    {
        $notice = $reconcileBookingPayments->handle($booking);

        return redirect()
            ->route('bookings.show', ['booking' => $booking->booking_code])
            ->with($notice->key, $notice->message);
    }

    private function redirectToBooking(Payment $payment, string $key, string $message): RedirectResponse
    {
        $booking = $payment->booking;
        abort_if($booking === null, 404);

        return redirect()
            ->route('bookings.show', ['booking' => $booking->booking_code])
            ->with($key, $message);
    }
}
