<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PaymentStatus;
use App\Http\Controllers\Controller;
use App\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PaymentController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Payment::class);

        $user = $request->user();
        $status = $request->filled('status')
            ? PaymentStatus::tryFrom((string) $request->query('status'))
            : null;

        $payments = Payment::query()
            ->with(['banquet', 'booking'])
            ->when(
                $user->isBanquetAdmin(),
                fn ($query) => $query->where('banquet_id', $user->banquet_id ?? 0),
            )
            ->when($status, fn ($query) => $query->where('status', $status))
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        $scopedPayments = Payment::query()->when(
            $user->isBanquetAdmin(),
            fn ($query) => $query->where('banquet_id', $user->banquet_id ?? 0),
        );

        return view('admin.payments.index', [
            'payments' => $payments,
            'statuses' => PaymentStatus::cases(),
            'status' => $status,
            'stats' => [
                'total' => (clone $scopedPayments)->count(),
                'successful_amount' => (string) (clone $scopedPayments)->where('status', PaymentStatus::Success)->sum('amount'),
                'pending' => (clone $scopedPayments)->whereIn('status', [PaymentStatus::Initiated, PaymentStatus::Pending])->count(),
            ],
        ]);
    }

    public function show(Payment $payment): View
    {
        $this->authorize('view', $payment);

        $payment->load(['banquet', 'booking']);

        return view('admin.payments.show', [
            'payment' => $payment,
        ]);
    }
}
