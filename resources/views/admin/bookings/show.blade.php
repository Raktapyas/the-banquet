@extends('layouts.admin')

@section('title', 'Booking '.$booking->booking_code)

@section('content')
    <div class="space-y-6">
        <div>
            <a href="{{ route('admin.bookings.index') }}" class="inline-flex min-h-9 items-center gap-1.5 text-sm font-semibold text-brand-700">
                ← Back to bookings
            </a>
            <div class="mt-2 flex flex-wrap items-center gap-3">
                <h1 class="font-display text-3xl font-semibold tracking-tight text-stone-900">{{ $booking->booking_code }}</h1>
                <x-admin.status-badge :status="$booking->status" />
            </div>
            <p class="mt-1 text-sm text-stone-600">
                {{ $booking->banquet?->name }} · {{ $booking->event_date->format('M j, Y') }} · {{ $booking->slotLabel() }}
            </p>
        </div>

        <div class="grid gap-6 lg:grid-cols-3">
            <div class="space-y-6 lg:col-span-2">
                <section class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-stone-200 sm:p-6" aria-labelledby="booking-details-heading">
                    <h2 id="booking-details-heading" class="font-display text-xl font-semibold text-stone-900">Booking details</h2>

                    <dl class="mt-4 grid gap-4 text-sm sm:grid-cols-2">
                        <div>
                            <dt class="text-xs font-semibold uppercase tracking-wide text-stone-500">Venue</dt>
                            <dd class="mt-1 font-medium text-stone-900">
                                <a href="{{ route('admin.banquets.edit', $booking->banquet) }}" class="hover:text-brand-700">{{ $booking->banquet?->name }}</a>
                            </dd>
                        </div>
                        <div>
                            <dt class="text-xs font-semibold uppercase tracking-wide text-stone-500">Package snapshot</dt>
                            <dd class="mt-1 font-medium text-stone-900">{{ $booking->package_name }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs font-semibold uppercase tracking-wide text-stone-500">Event</dt>
                            <dd class="mt-1 font-medium text-stone-900">{{ $booking->event_date->format('l, M j, Y') }} · {{ $booking->slotLabel() }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs font-semibold uppercase tracking-wide text-stone-500">Guests</dt>
                            <dd class="mt-1 font-medium text-stone-900">{{ number_format($booking->guest_count) }} guests</dd>
                        </div>
                        <div>
                            <dt class="text-xs font-semibold uppercase tracking-wide text-stone-500">Slot ledger</dt>
                            <dd class="mt-1 font-medium text-stone-900">
                                @if ($booking->slots->isNotEmpty())
                                    Reserved ({{ $booking->slots->map(fn ($slot) => $slot->event_date->format('M j, Y').' · '.$slot->time_slot->label())->implode(', ') }})
                                @else
                                    <span class="text-stone-500">No active slot reservation</span>
                                @endif
                            </dd>
                        </div>
                        <div>
                            <dt class="text-xs font-semibold uppercase tracking-wide text-stone-500">Expires</dt>
                            <dd class="mt-1 font-medium text-stone-900">{{ $booking->expires_at?->format('M j, Y g:i A') ?? '—' }}</dd>
                        </div>
                    </dl>

                    <div class="mt-6 rounded-xl bg-stone-50 p-4 ring-1 ring-stone-200">
                        <h3 class="text-xs font-semibold uppercase tracking-wide text-stone-500">Pricing snapshot</h3>
                        <dl class="mt-3 space-y-2 text-sm">
                            <div class="flex items-center justify-between gap-4">
                                <dt class="text-stone-600">Package rate per plate</dt>
                                <dd class="font-medium text-stone-900">NPR {{ number_format((float) $booking->package_rate, 2) }}</dd>
                            </div>
                            <div class="flex items-center justify-between gap-4">
                                <dt class="text-stone-600">Guest count</dt>
                                <dd class="font-medium text-stone-900">× {{ number_format($booking->guest_count) }}</dd>
                            </div>
                            <div class="flex items-center justify-between gap-4">
                                <dt class="text-stone-600">Hall charge</dt>
                                <dd class="font-medium text-stone-900">NPR {{ number_format((float) $booking->hall_charge, 2) }}</dd>
                            </div>
                            <div class="flex items-center justify-between gap-4 border-t border-stone-200 pt-2">
                                <dt class="font-semibold text-stone-900">Total</dt>
                                <dd class="font-display text-lg font-semibold text-stone-900">NPR {{ number_format((float) $booking->total_amount, 2) }}</dd>
                            </div>
                        </dl>
                    </div>

                    <dl class="mt-5 grid gap-2 text-xs text-stone-500 sm:grid-cols-3">
                        <div><dt class="inline">Created:</dt> <dd class="inline">{{ $booking->created_at?->format('M j, Y g:i A') }}</dd></div>
                        <div><dt class="inline">Confirmed:</dt> <dd class="inline">{{ $booking->confirmed_at?->format('M j, Y g:i A') ?? '—' }}</dd></div>
                        <div><dt class="inline">Cancelled:</dt> <dd class="inline">{{ $booking->cancelled_at?->format('M j, Y g:i A') ?? '—' }}</dd></div>
                    </dl>
                </section>

                <section class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-stone-200 sm:p-6" aria-labelledby="payment-records-heading">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <h2 id="payment-records-heading" class="font-display text-xl font-semibold text-stone-900">Payment records</h2>
                        <a href="{{ route('admin.payments.index') }}" class="inline-flex min-h-9 items-center gap-1.5 text-sm font-semibold text-brand-700">
                            All payments
                            <x-icon name="arrow-right" class="h-4 w-4" />
                        </a>
                    </div>

                    @if ($booking->payments->isEmpty())
                        <p class="mt-4 text-sm text-stone-600">No payment records for this booking.</p>
                    @else
                        <div class="mt-4 overflow-x-auto">
                            <table class="min-w-full divide-y divide-stone-200 text-left text-sm">
                                <thead class="bg-stone-50 text-xs uppercase tracking-wide text-stone-500">
                                    <tr>
                                        <th class="px-3 py-2 font-semibold">Provider</th>
                                        <th class="px-3 py-2 font-semibold">Reference</th>
                                        <th class="px-3 py-2 font-semibold">Amount</th>
                                        <th class="px-3 py-2 font-semibold">Status</th>
                                        <th class="px-3 py-2 font-semibold text-right">View</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-stone-100">
                                    @foreach ($booking->payments as $payment)
                                        <tr>
                                            <td class="px-3 py-3 font-medium text-stone-900">{{ $payment->provider->label() }}</td>
                                            <td class="px-3 py-3 text-stone-600">{{ $payment->transaction_uuid ?: '—' }}</td>
                                            <td class="whitespace-nowrap px-3 py-3 text-stone-900">NPR {{ number_format((float) $payment->amount) }}</td>
                                            <td class="px-3 py-3"><x-admin.status-badge :status="$payment->status" /></td>
                                            <td class="px-3 py-3 text-right">
                                                <a href="{{ route('admin.payments.show', $payment) }}" class="inline-flex min-h-9 items-center rounded-lg px-2 text-sm font-semibold text-brand-700 hover:bg-brand-50">View</a>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </section>

                <section class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-stone-200 sm:p-6" aria-labelledby="notes-heading">
                    <h2 id="notes-heading" class="font-display text-xl font-semibold text-stone-900">Internal notes</h2>
                    <p class="mt-1 text-sm text-stone-600">Only admins can see these notes.</p>

                    @if ($booking->notes)
                        <div class="mt-4 whitespace-pre-line rounded-xl bg-stone-50 p-4 text-sm text-stone-700 ring-1 ring-stone-200">{{ $booking->notes }}</div>
                    @endif

                    <form method="POST" action="{{ route('admin.bookings.notes.update', $booking) }}" class="mt-4 space-y-3">
                        @csrf
                        @method('PATCH')
                        <label for="notes" class="block text-sm font-medium text-stone-700">Edit notes</label>
                        <textarea id="notes" name="notes" rows="5" class="block w-full rounded-lg border-stone-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">{{ old('notes', $booking->notes) }}</textarea>
                        <x-input-error :messages="$errors->get('notes')" />
                        <button type="submit" class="inline-flex min-h-11 items-center justify-center rounded-lg bg-brand-700 px-5 text-sm font-semibold text-white hover:bg-brand-800">
                            Save notes
                        </button>
                    </form>
                </section>
            </div>

            <div class="space-y-6">
                <section class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-stone-200" aria-labelledby="customer-heading">
                    <h2 id="customer-heading" class="font-display text-xl font-semibold text-stone-900">Customer</h2>
                    <dl class="mt-4 space-y-3 text-sm">
                        <div>
                            <dt class="text-xs font-semibold uppercase tracking-wide text-stone-500">Name</dt>
                            <dd class="mt-1 font-medium text-stone-900">{{ $booking->customer_name }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs font-semibold uppercase tracking-wide text-stone-500">Phone</dt>
                            <dd class="mt-1">
                                <a href="tel:{{ preg_replace('/[^0-9+]/', '', $booking->customer_phone) }}" class="font-medium text-brand-700">{{ $booking->customer_phone }}</a>
                            </dd>
                        </div>
                        <div>
                            <dt class="text-xs font-semibold uppercase tracking-wide text-stone-500">Email</dt>
                            <dd class="mt-1">
                                @if ($booking->customer_email)
                                    <a href="mailto:{{ $booking->customer_email }}" class="break-all font-medium text-brand-700">{{ $booking->customer_email }}</a>
                                @else
                                    <span class="text-stone-500">Not provided</span>
                                @endif
                            </dd>
                        </div>
                    </dl>
                </section>

                <section class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-stone-200" aria-labelledby="booking-actions-heading">
                    <h2 id="booking-actions-heading" class="font-display text-xl font-semibold text-stone-900">Booking actions</h2>

                    <div class="mt-4 space-y-4">
                        @if ($booking->status->canBeApproved())
                            <form method="POST" action="{{ route('admin.bookings.approve', $booking) }}">
                                @csrf
                                <button type="submit" class="inline-flex min-h-12 w-full items-center justify-center rounded-xl bg-emerald-600 px-4 text-sm font-semibold text-white hover:bg-emerald-700">
                                    Approve &amp; confirm
                                </button>
                            </form>
                        @endif

                        @if ($booking->status->canBeRejected())
                            <form method="POST" action="{{ route('admin.bookings.reject', $booking) }}" onsubmit="return confirm('Reject this booking and release its slot?');">
                                @csrf
                                <button type="submit" class="inline-flex min-h-12 w-full items-center justify-center rounded-xl bg-white px-4 text-sm font-semibold text-rose-700 ring-1 ring-rose-200 hover:bg-rose-50">
                                    Reject &amp; release slot
                                </button>
                            </form>
                        @endif

                        @if ($booking->status->canBeCancelled())
                            <form method="POST" action="{{ route('admin.bookings.cancel', $booking) }}" class="space-y-3 border-t border-stone-100 pt-4" onsubmit="return confirm('Cancel this booking and release its slot?');">
                                @csrf
                                <label for="reason" class="block text-sm font-medium text-stone-700">Cancellation reason <span class="text-rose-600">*</span></label>
                                <textarea id="reason" name="reason" rows="3" required class="block w-full rounded-lg border-stone-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">{{ old('reason') }}</textarea>
                                <x-input-error :messages="$errors->get('reason')" />
                                <button type="submit" class="inline-flex min-h-12 w-full items-center justify-center rounded-xl bg-white px-4 text-sm font-semibold text-stone-700 ring-1 ring-stone-300 hover:bg-stone-50">
                                    Cancel booking
                                </button>
                            </form>
                        @endif

                        @if (! $booking->status->canBeApproved() && ! $booking->status->canBeRejected() && ! $booking->status->canBeCancelled())
                            <p class="text-sm text-stone-600">No status actions are available for this booking.</p>
                        @endif
                    </div>
                </section>
            </div>
        </div>
    </div>
@endsection
