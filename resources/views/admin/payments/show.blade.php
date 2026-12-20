@extends('layouts.admin')

@section('title', 'Payment #'.$payment->getKey())

@section('content')
    <div class="space-y-6">
        <div>
            <a href="{{ route('admin.payments.index') }}" class="inline-flex min-h-9 items-center gap-1.5 text-sm font-semibold text-brand-700">
                ← Back to payments
            </a>
            <div class="mt-2 flex flex-wrap items-center gap-3">
                <h1 class="font-display text-3xl font-semibold tracking-tight text-stone-900">Payment #{{ $payment->getKey() }}</h1>
                <x-admin.status-badge :status="$payment->status" />
            </div>
            <p class="mt-1 text-sm text-stone-600">
                {{ $payment->provider->label() }} · NPR {{ number_format((float) $payment->amount, 2) }} {{ $payment->currency }}
            </p>
        </div>

        <div class="grid gap-6 lg:grid-cols-3">
            <section class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-stone-200 sm:p-6 lg:col-span-2" aria-labelledby="payment-details-heading">
                <h2 id="payment-details-heading" class="font-display text-xl font-semibold text-stone-900">Payment details</h2>

                <dl class="mt-4 grid gap-4 text-sm sm:grid-cols-2">
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wide text-stone-500">Provider</dt>
                        <dd class="mt-1 font-medium text-stone-900">{{ $payment->provider->label() }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wide text-stone-500">Amount</dt>
                        <dd class="mt-1 font-medium text-stone-900">NPR {{ number_format((float) $payment->amount, 2) }} {{ $payment->currency }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wide text-stone-500">Status</dt>
                        <dd class="mt-1"><x-admin.status-badge :status="$payment->status" /></dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wide text-stone-500">Paid at</dt>
                        <dd class="mt-1 font-medium text-stone-900">{{ $payment->paid_at?->format('M j, Y g:i A') ?? '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wide text-stone-500">Transaction reference</dt>
                        <dd class="mt-1 break-all font-medium text-stone-900">{{ $payment->transaction_uuid ?: '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wide text-stone-500">Provider transaction ID</dt>
                        <dd class="mt-1 break-all font-medium text-stone-900">{{ $payment->provider_transaction_id ?: '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wide text-stone-500">Provider pidx</dt>
                        <dd class="mt-1 break-all font-medium text-stone-900">{{ $payment->provider_pidx ?: '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wide text-stone-500">Created</dt>
                        <dd class="mt-1 font-medium text-stone-900">{{ $payment->created_at?->format('M j, Y g:i A') }}</dd>
                    </div>
                </dl>
            </section>

            <div class="space-y-6">
                <section class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-stone-200" aria-labelledby="payment-booking-heading">
                    <h2 id="payment-booking-heading" class="font-display text-xl font-semibold text-stone-900">Booking</h2>
                    @if ($payment->booking)
                        <dl class="mt-4 space-y-3 text-sm">
                            <div>
                                <dt class="text-xs font-semibold uppercase tracking-wide text-stone-500">Booking code</dt>
                                <dd class="mt-1">
                                    <a href="{{ route('admin.bookings.show', $payment->booking) }}" class="font-semibold text-brand-700 hover:text-brand-800">
                                        {{ $payment->booking->booking_code }}
                                    </a>
                                </dd>
                            </div>
                            <div>
                                <dt class="text-xs font-semibold uppercase tracking-wide text-stone-500">Customer</dt>
                                <dd class="mt-1 font-medium text-stone-900">{{ $payment->booking->customer_name }}</dd>
                            </div>
                            <div>
                                <dt class="text-xs font-semibold uppercase tracking-wide text-stone-500">Event</dt>
                                <dd class="mt-1 font-medium text-stone-900">
                                    {{ $payment->booking->event_date->format('M j, Y') }} · {{ $payment->booking->slotLabel() }}
                                </dd>
                            </div>
                        </dl>
                    @else
                        <p class="mt-4 text-sm text-stone-600">This payment is not linked to a booking.</p>
                    @endif
                </section>

                <section class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-stone-200" aria-labelledby="payment-venue-heading">
                    <h2 id="payment-venue-heading" class="font-display text-xl font-semibold text-stone-900">Venue</h2>
                    <p class="mt-3 text-sm font-medium text-stone-900">{{ $payment->banquet?->name ?? '—' }}</p>
                </section>
            </div>
        </div>

        <div class="grid gap-6 lg:grid-cols-2">
            <section class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-stone-200 sm:p-6" aria-labelledby="request-payload-heading">
                <h2 id="request-payload-heading" class="font-display text-xl font-semibold text-stone-900">Request payload</h2>
                @if ($payment->request_payload)
                    <pre class="mt-4 overflow-x-auto rounded-xl bg-stone-950 p-4 text-xs leading-relaxed text-stone-100">{{ json_encode($payment->request_payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}</pre>
                @else
                    <p class="mt-4 text-sm text-stone-600">No request payload stored.</p>
                @endif
            </section>

            <section class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-stone-200 sm:p-6" aria-labelledby="response-payload-heading">
                <h2 id="response-payload-heading" class="font-display text-xl font-semibold text-stone-900">Response payload</h2>
                @if ($payment->response_payload)
                    <pre class="mt-4 overflow-x-auto rounded-xl bg-stone-950 p-4 text-xs leading-relaxed text-stone-100">{{ json_encode($payment->response_payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}</pre>
                @else
                    <p class="mt-4 text-sm text-stone-600">No response payload stored.</p>
                @endif
            </section>
        </div>
    </div>
@endsection
