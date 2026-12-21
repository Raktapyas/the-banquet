@extends('layouts.admin')

@section('title', 'Payment #'.$payment->getKey())

@section('content')
    <div class="flex flex-col gap-6">
        <div class="flex flex-col gap-2 border-b border-gold-hairline/25 pb-6">
            <a href="{{ route('admin.payments.index') }}" class="inline-flex min-h-9 items-center gap-1.5 self-start font-label text-label-md text-marigold-gold hover:underline">
                ← Back to payments
            </a>
            <span class="font-eyebrow text-eyebrow uppercase text-marigold-gold">Settlement Record</span>
            <div class="flex flex-wrap items-center gap-3">
                <h1 class="font-headline text-headline-lg-mobile text-on-espresso tabular-nums md:text-headline-lg">Payment #{{ $payment->getKey() }}</h1>
                <x-admin.status-badge :status="$payment->status" />
            </div>
            <p class="font-body text-body-md text-on-espresso-muted">
                {{ $payment->provider->label() }} · NPR {{ number_format((float) $payment->amount, 2) }} {{ $payment->currency }}
            </p>
        </div>

        <div class="grid grid-cols-1 items-start gap-6 lg:grid-cols-12">
            <section class="rounded-3xl border border-gold-hairline/25 bg-espresso-panel p-5 ledger-shadow sm:p-6 lg:col-span-8" aria-labelledby="payment-details-heading">
                <div class="flex flex-col gap-1 border-b border-gold-hairline/20 pb-4">
                    <span class="font-eyebrow text-eyebrow uppercase text-on-espresso-muted">Gateway</span>
                    <h2 id="payment-details-heading" class="font-headline text-headline-sm text-on-espresso">Payment details</h2>
                </div>

                <dl class="mt-4 grid gap-5 sm:grid-cols-2">
                    <div>
                        <dt class="font-eyebrow text-eyebrow uppercase text-on-espresso-muted">Provider</dt>
                        <dd class="mt-1.5 font-title text-title-md text-on-espresso">{{ $payment->provider->label() }}</dd>
                    </div>
                    <div>
                        <dt class="font-eyebrow text-eyebrow uppercase text-on-espresso-muted">Amount</dt>
                        <dd class="mt-1.5 font-title text-title-md tabular-nums text-on-espresso">NPR {{ number_format((float) $payment->amount, 2) }} {{ $payment->currency }}</dd>
                    </div>
                    <div>
                        <dt class="font-eyebrow text-eyebrow uppercase text-on-espresso-muted">Status</dt>
                        <dd class="mt-1.5"><x-admin.status-badge :status="$payment->status" /></dd>
                    </div>
                    <div>
                        <dt class="font-eyebrow text-eyebrow uppercase text-on-espresso-muted">Paid at</dt>
                        <dd class="mt-1.5 font-body text-body-md tabular-nums text-on-espresso">{{ $payment->paid_at?->format('M j, Y g:i A') ?? '—' }}</dd>
                    </div>
                    <div>
                        <dt class="font-eyebrow text-eyebrow uppercase text-on-espresso-muted">Transaction reference</dt>
                        <dd class="mt-1.5 break-all font-label text-label-md tabular-nums text-on-espresso">{{ $payment->transaction_uuid ?: '—' }}</dd>
                    </div>
                    <div>
                        <dt class="font-eyebrow text-eyebrow uppercase text-on-espresso-muted">Provider transaction ID</dt>
                        <dd class="mt-1.5 break-all font-label text-label-md tabular-nums text-on-espresso">{{ $payment->provider_transaction_id ?: '—' }}</dd>
                    </div>
                    <div>
                        <dt class="font-eyebrow text-eyebrow uppercase text-on-espresso-muted">Provider pidx</dt>
                        <dd class="mt-1.5 break-all font-label text-label-md tabular-nums text-on-espresso">{{ $payment->provider_pidx ?: '—' }}</dd>
                    </div>
                    <div>
                        <dt class="font-eyebrow text-eyebrow uppercase text-on-espresso-muted">Created</dt>
                        <dd class="mt-1.5 font-body text-body-md tabular-nums text-on-espresso">{{ $payment->created_at?->format('M j, Y g:i A') }}</dd>
                    </div>
                </dl>
            </section>

            <aside class="flex flex-col gap-6 lg:col-span-4">
                <section class="rounded-3xl border border-gold-hairline/25 bg-espresso-panel p-5 ledger-shadow sm:p-6" aria-labelledby="payment-booking-heading">
                    <div class="flex flex-col gap-1 border-b border-gold-hairline/20 pb-4">
                        <span class="font-eyebrow text-eyebrow uppercase text-on-espresso-muted">Linked</span>
                        <h2 id="payment-booking-heading" class="font-headline text-headline-sm text-on-espresso">Booking</h2>
                    </div>
                    @if ($payment->booking)
                        <dl class="mt-4 space-y-4">
                            <div>
                                <dt class="font-eyebrow text-eyebrow uppercase text-on-espresso-muted">Booking code</dt>
                                <dd class="mt-1.5">
                                    <a href="{{ route('admin.bookings.show', $payment->booking) }}" class="font-label text-label-md tabular-nums text-marigold-gold hover:underline">
                                        {{ $payment->booking->booking_code }}
                                    </a>
                                </dd>
                            </div>
                            <div>
                                <dt class="font-eyebrow text-eyebrow uppercase text-on-espresso-muted">Customer</dt>
                                <dd class="mt-1.5 font-title text-title-md text-on-espresso">{{ $payment->booking->customer_name }}</dd>
                            </div>
                            <div>
                                <dt class="font-eyebrow text-eyebrow uppercase text-on-espresso-muted">Event</dt>
                                <dd class="mt-1.5 font-body text-body-md tabular-nums text-on-espresso">
                                    {{ $payment->booking->event_date->format('M j, Y') }} · {{ $payment->booking->slotLabel() }}
                                </dd>
                            </div>
                        </dl>
                    @else
                        <p class="mt-4 font-body text-body-sm text-on-espresso-muted">This payment is not linked to a booking.</p>
                    @endif
                </section>

                <section class="rounded-3xl border border-gold-hairline/25 bg-espresso-panel p-5 ledger-shadow sm:p-6" aria-labelledby="payment-venue-heading">
                    <div class="flex flex-col gap-1 border-b border-gold-hairline/20 pb-4">
                        <span class="font-eyebrow text-eyebrow uppercase text-on-espresso-muted">Venue</span>
                        <h2 id="payment-venue-heading" class="font-headline text-headline-sm text-on-espresso">Venue</h2>
                    </div>
                    <p class="mt-3 font-title text-title-md text-on-espresso">{{ $payment->banquet?->name ?? '—' }}</p>
                </section>
            </aside>
        </div>

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
            <section class="rounded-3xl border border-gold-hairline/25 bg-espresso-panel p-5 ledger-shadow sm:p-6" aria-labelledby="request-payload-heading">
                <div class="flex flex-col gap-1 border-b border-gold-hairline/20 pb-4">
                    <span class="font-eyebrow text-eyebrow uppercase text-on-espresso-muted">Raw</span>
                    <h2 id="request-payload-heading" class="font-headline text-headline-sm text-on-espresso">Request payload</h2>
                </div>
                @if ($payment->request_payload)
                    <pre class="mt-4 overflow-x-auto rounded-2xl border border-gold-hairline/20 bg-espresso-deep p-4 text-xs leading-relaxed text-on-espresso">{{ json_encode($payment->request_payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}</pre>
                @else
                    <p class="mt-4 font-body text-body-sm text-on-espresso-muted">No request payload stored.</p>
                @endif
            </section>

            <section class="rounded-3xl border border-gold-hairline/25 bg-espresso-panel p-5 ledger-shadow sm:p-6" aria-labelledby="response-payload-heading">
                <div class="flex flex-col gap-1 border-b border-gold-hairline/20 pb-4">
                    <span class="font-eyebrow text-eyebrow uppercase text-on-espresso-muted">Raw</span>
                    <h2 id="response-payload-heading" class="font-headline text-headline-sm text-on-espresso">Response payload</h2>
                </div>
                @if ($payment->response_payload)
                    <pre class="mt-4 overflow-x-auto rounded-2xl border border-gold-hairline/20 bg-espresso-deep p-4 text-xs leading-relaxed text-on-espresso">{{ json_encode($payment->response_payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}</pre>
                @else
                    <p class="mt-4 font-body text-body-sm text-on-espresso-muted">No response payload stored.</p>
                @endif
            </section>
        </div>
    </div>
@endsection
