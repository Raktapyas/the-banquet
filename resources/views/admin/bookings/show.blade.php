@extends('layouts.admin')

@section('title', 'Booking '.$booking->booking_code)

@section('content')
    <div class="flex flex-col gap-6">
        <div class="flex flex-col gap-2 border-b border-gold-hairline/25 pb-6">
            <a href="{{ route('admin.bookings.index') }}" class="inline-flex min-h-9 items-center gap-1.5 self-start font-label text-label-md text-marigold-gold hover:underline">
                ← Back to bookings
            </a>
            <span class="font-eyebrow text-eyebrow uppercase text-marigold-gold">Reservation Ledger</span>
            <div class="flex flex-wrap items-center gap-3">
                <h1 class="font-headline text-headline-lg-mobile text-on-espresso tabular-nums md:text-headline-lg">{{ $booking->booking_code }}</h1>
                <x-admin.status-badge :status="$booking->status" />
            </div>
            <p class="font-body text-body-md text-on-espresso-muted">
                {{ $booking->banquet?->name }} · {{ $booking->event_date->format('M j, Y') }} · {{ $booking->slotLabel() }}
            </p>
        </div>

        <div class="grid grid-cols-1 items-start gap-6 lg:grid-cols-12">
            <div class="flex flex-col gap-6 lg:col-span-8">
                <section class="rounded-3xl border border-gold-hairline/25 bg-espresso-panel p-5 ledger-shadow sm:p-6" aria-labelledby="booking-details-heading">
                    <div class="flex flex-col gap-1 border-b border-gold-hairline/20 pb-4">
                        <span class="font-eyebrow text-eyebrow uppercase text-on-espresso-muted">Record</span>
                        <h2 id="booking-details-heading" class="font-headline text-headline-sm text-on-espresso">Booking details</h2>
                    </div>

                    <dl class="mt-4 grid gap-5 sm:grid-cols-2">
                        <div>
                            <dt class="font-eyebrow text-eyebrow uppercase text-on-espresso-muted">Venue</dt>
                            <dd class="mt-1.5 font-title text-title-md text-on-espresso">
                                <a href="{{ route('admin.banquets.edit', $booking->banquet) }}" class="hover:text-marigold-gold">{{ $booking->banquet?->name }}</a>
                            </dd>
                        </div>
                        <div>
                            <dt class="font-eyebrow text-eyebrow uppercase text-on-espresso-muted">Package snapshot</dt>
                            <dd class="mt-1.5 font-title text-title-md text-on-espresso">{{ $booking->package_name }}</dd>
                        </div>
                        <div>
                            <dt class="font-eyebrow text-eyebrow uppercase text-on-espresso-muted">Event</dt>
                            <dd class="mt-1.5 font-body text-body-md tabular-nums text-on-espresso">{{ $booking->event_date->format('l, M j, Y') }} · {{ $booking->slotLabel() }}</dd>
                        </div>
                        <div>
                            <dt class="font-eyebrow text-eyebrow uppercase text-on-espresso-muted">Guests</dt>
                            <dd class="mt-1.5 font-body text-body-md tabular-nums text-on-espresso">{{ number_format($booking->guest_count) }} guests</dd>
                        </div>
                        <div>
                            <dt class="font-eyebrow text-eyebrow uppercase text-on-espresso-muted">Slot ledger</dt>
                            <dd class="mt-1.5 font-body text-body-md text-on-espresso">
                                @if ($booking->slots->isNotEmpty())
                                    Reserved ({{ $booking->slots->map(fn ($slot) => $slot->event_date->format('M j, Y').' · '.$slot->time_slot->label())->implode(', ') }})
                                @else
                                    <span class="text-on-espresso-muted">No active slot reservation</span>
                                @endif
                            </dd>
                        </div>
                        <div>
                            <dt class="font-eyebrow text-eyebrow uppercase text-on-espresso-muted">Expires</dt>
                            <dd class="mt-1.5 font-body text-body-md tabular-nums text-on-espresso">{{ $booking->expires_at?->format('M j, Y g:i A') ?? '—' }}</dd>
                        </div>
                    </dl>

                    <div class="mt-6 rounded-2xl border border-gold-hairline/20 bg-espresso p-4">
                        <h3 class="font-eyebrow text-eyebrow uppercase text-marigold-gold">Pricing snapshot</h3>
                        <dl class="mt-3 space-y-2.5">
                            <div class="flex items-center justify-between gap-4">
                                <dt class="font-body text-body-sm text-on-espresso-muted">Package rate per plate</dt>
                                <dd class="font-label text-label-md tabular-nums text-on-espresso">NPR {{ number_format((float) $booking->package_rate, 2) }}</dd>
                            </div>
                            <div class="flex items-center justify-between gap-4">
                                <dt class="font-body text-body-sm text-on-espresso-muted">Guest count</dt>
                                <dd class="font-label text-label-md tabular-nums text-on-espresso">× {{ number_format($booking->guest_count) }}</dd>
                            </div>
                            <div class="flex items-center justify-between gap-4">
                                <dt class="font-body text-body-sm text-on-espresso-muted">Hall charge</dt>
                                <dd class="font-label text-label-md tabular-nums text-on-espresso">NPR {{ number_format((float) $booking->hall_charge, 2) }}</dd>
                            </div>
                            <div class="flex items-center justify-between gap-4 border-t border-gold-hairline/20 pt-3">
                                <dt class="font-title text-title-md text-on-espresso">Total</dt>
                                <dd class="font-headline text-headline-sm tabular-nums text-marigold-gold">NPR {{ number_format((float) $booking->total_amount, 2) }}</dd>
                            </div>
                        </dl>
                    </div>

                    <dl class="mt-5 grid gap-2 font-body text-body-sm text-on-espresso-muted sm:grid-cols-3">
                        <div><dt class="inline">Created:</dt> <dd class="inline tabular-nums">{{ $booking->created_at?->format('M j, Y g:i A') }}</dd></div>
                        <div><dt class="inline">Confirmed:</dt> <dd class="inline tabular-nums">{{ $booking->confirmed_at?->format('M j, Y g:i A') ?? '—' }}</dd></div>
                        <div><dt class="inline">Cancelled:</dt> <dd class="inline tabular-nums">{{ $booking->cancelled_at?->format('M j, Y g:i A') ?? '—' }}</dd></div>
                    </dl>
                </section>

                <section class="rounded-3xl border border-gold-hairline/25 bg-espresso-panel p-5 ledger-shadow sm:p-6" aria-labelledby="payment-records-heading">
                    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-gold-hairline/20 pb-4">
                        <h2 id="payment-records-heading" class="font-headline text-headline-sm text-on-espresso">Payment records</h2>
                        <a href="{{ route('admin.payments.index') }}" class="inline-flex min-h-9 items-center gap-1.5 font-label text-label-md text-marigold-gold hover:underline">
                            All payments
                            <x-icon name="arrow-right" class="h-4 w-4" />
                        </a>
                    </div>

                    @if ($booking->payments->isEmpty())
                        <p class="mt-4 font-body text-body-sm text-on-espresso-muted">No payment records for this booking.</p>
                    @else
                        <div class="mt-4 overflow-x-auto">
                            <table class="min-w-full border-collapse text-left">
                                <thead>
                                    <tr class="border-b border-gold-hairline/20">
                                        <th class="py-3 pr-3 font-eyebrow text-eyebrow uppercase text-on-espresso-muted">Provider</th>
                                        <th class="px-3 py-3 font-eyebrow text-eyebrow uppercase text-on-espresso-muted">Reference</th>
                                        <th class="px-3 py-3 font-eyebrow text-eyebrow uppercase text-on-espresso-muted">Amount</th>
                                        <th class="px-3 py-3 font-eyebrow text-eyebrow uppercase text-on-espresso-muted">Status</th>
                                        <th class="py-3 pl-3 text-right font-eyebrow text-eyebrow uppercase text-on-espresso-muted">View</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gold-hairline/15">
                                    @foreach ($booking->payments as $payment)
                                        <tr class="transition-colors duration-state-change hover:bg-espresso/50">
                                            <td class="py-3.5 pr-3 font-label text-label-md text-on-espresso">{{ $payment->provider->label() }}</td>
                                            <td class="px-3 py-3.5 font-body text-body-sm tabular-nums text-on-espresso-muted">{{ $payment->transaction_uuid ?: '—' }}</td>
                                            <td class="whitespace-nowrap px-3 py-3.5 font-label text-label-md tabular-nums text-on-espresso">NPR {{ number_format((float) $payment->amount) }}</td>
                                            <td class="px-3 py-3.5"><x-admin.status-badge :status="$payment->status" /></td>
                                            <td class="py-3.5 pl-3 text-right">
                                                <a href="{{ route('admin.payments.show', $payment) }}" class="inline-flex min-h-9 items-center rounded-full border border-gold-hairline/25 px-3 font-label text-label-md text-on-espresso transition-colors duration-state-change hover:border-gold-hairline/55">View</a>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </section>

                <section class="rounded-3xl border border-gold-hairline/25 bg-espresso-panel p-5 ledger-shadow sm:p-6" aria-labelledby="notes-heading">
                    <div class="flex flex-col gap-1 border-b border-gold-hairline/20 pb-4">
                        <span class="font-eyebrow text-eyebrow uppercase text-on-espresso-muted">Private</span>
                        <h2 id="notes-heading" class="font-headline text-headline-sm text-on-espresso">Internal notes</h2>
                        <p class="font-body text-body-sm text-on-espresso-muted">Only admins can see these notes.</p>
                    </div>

                    @if ($booking->notes)
                        <div class="mt-4 whitespace-pre-line rounded-2xl border border-gold-hairline/20 bg-espresso p-4 font-body text-body-sm text-on-espresso">{{ $booking->notes }}</div>
                    @endif

                    <form method="POST" action="{{ route('admin.bookings.notes.update', $booking) }}" class="mt-4 flex flex-col gap-3">
                        @csrf
                        @method('PATCH')
                        <label for="notes" class="block font-label text-label-md text-on-espresso-muted">Edit notes</label>
                        <textarea id="notes" name="notes" rows="5" class="block w-full rounded-2xl border-gold-hairline/25 bg-espresso text-sm text-on-espresso shadow-sm focus:border-marigold-gold focus:ring-marigold-gold/25">{{ old('notes', $booking->notes) }}</textarea>
                        <x-input-error :messages="$errors->get('notes')" class="mt-1 !text-terracotta" />
                        <button type="submit" class="inline-flex min-h-11 items-center justify-center self-start rounded-full bg-marigold-gold px-5 font-label text-label-md text-on-marigold-gold transition-transform duration-state-change hover:-translate-y-0.5 hover:brightness-105">
                            Save notes
                        </button>
                    </form>
                </section>
            </div>

            <aside class="flex flex-col gap-6 lg:col-span-4">
                <section class="rounded-3xl border border-gold-hairline/25 bg-espresso-panel p-5 ledger-shadow sm:p-6" aria-labelledby="customer-heading">
                    <div class="flex items-center gap-3 border-b border-gold-hairline/20 pb-4">
                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full border border-gold-hairline/40 bg-primary font-headline text-title-md text-marigold-gold">
                            {{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($booking->customer_name, 0, 1)) }}
                        </span>
                        <h2 id="customer-heading" class="font-headline text-headline-sm text-on-espresso">Customer</h2>
                    </div>
                    <dl class="mt-4 space-y-4">
                        <div>
                            <dt class="font-eyebrow text-eyebrow uppercase text-on-espresso-muted">Name</dt>
                            <dd class="mt-1.5 font-title text-title-md text-on-espresso">{{ $booking->customer_name }}</dd>
                        </div>
                        <div>
                            <dt class="font-eyebrow text-eyebrow uppercase text-on-espresso-muted">Phone</dt>
                            <dd class="mt-1.5">
                                <a href="tel:{{ preg_replace('/[^0-9+]/', '', $booking->customer_phone) }}" class="font-label text-label-lg tabular-nums text-marigold-gold hover:underline">{{ $booking->customer_phone }}</a>
                            </dd>
                        </div>
                        <div>
                            <dt class="font-eyebrow text-eyebrow uppercase text-on-espresso-muted">Email</dt>
                            <dd class="mt-1.5">
                                @if ($booking->customer_email)
                                    <a href="mailto:{{ $booking->customer_email }}" class="break-all font-body text-body-sm text-marigold-gold hover:underline">{{ $booking->customer_email }}</a>
                                @else
                                    <span class="font-body text-body-sm text-on-espresso-muted">Not provided</span>
                                @endif
                            </dd>
                        </div>
                    </dl>
                </section>

                <section class="rounded-3xl border border-gold-hairline/25 bg-espresso-panel p-5 ledger-shadow sm:p-6" aria-labelledby="booking-actions-heading">
                    <div class="flex flex-col gap-1 border-b border-gold-hairline/20 pb-4">
                        <span class="font-eyebrow text-eyebrow uppercase text-on-espresso-muted">Status</span>
                        <h2 id="booking-actions-heading" class="font-headline text-headline-sm text-on-espresso">Booking actions</h2>
                    </div>

                    <div class="mt-4 flex flex-col gap-4">
                        @if ($booking->status->canBeApproved())
                            <form method="POST" action="{{ route('admin.bookings.approve', $booking) }}">
                                @csrf
                                <button type="submit" class="inline-flex min-h-12 w-full items-center justify-center rounded-full bg-marigold-gold px-4 font-label text-label-md text-on-marigold-gold transition-transform duration-state-change hover:-translate-y-0.5 hover:brightness-105">
                                    Approve &amp; confirm
                                </button>
                            </form>
                        @endif

                        @if ($booking->status->canBeRejected())
                            <form method="POST" action="{{ route('admin.bookings.reject', $booking) }}" onsubmit="return confirm('Reject this booking and release its slot?');">
                                @csrf
                                <button type="submit" class="inline-flex min-h-12 w-full items-center justify-center rounded-full border border-terracotta/45 bg-espresso px-4 font-label text-label-md text-terracotta transition-colors duration-state-change hover:bg-terracotta/10">
                                    Reject &amp; release slot
                                </button>
                            </form>
                        @endif

                        @if ($booking->status->canBeCancelled())
                            <form method="POST" action="{{ route('admin.bookings.cancel', $booking) }}" class="flex flex-col gap-3 border-t border-gold-hairline/20 pt-4" onsubmit="return confirm('Cancel this booking and release its slot?');">
                                @csrf
                                <label for="reason" class="block font-label text-label-md text-on-espresso-muted">Cancellation reason <span class="text-terracotta">*</span></label>
                                <textarea id="reason" name="reason" rows="3" required class="block w-full rounded-2xl border-gold-hairline/25 bg-espresso text-sm text-on-espresso shadow-sm focus:border-marigold-gold focus:ring-marigold-gold/25">{{ old('reason') }}</textarea>
                                <x-input-error :messages="$errors->get('reason')" class="mt-1 !text-terracotta" />
                                <button type="submit" class="inline-flex min-h-12 w-full items-center justify-center rounded-full border border-gold-hairline/30 bg-espresso px-4 font-label text-label-md text-on-espresso transition-colors duration-state-change hover:border-gold-hairline/55">
                                    Cancel booking
                                </button>
                            </form>
                        @endif

                        @if (! $booking->status->canBeApproved() && ! $booking->status->canBeRejected() && ! $booking->status->canBeCancelled())
                            <p class="font-body text-body-sm text-on-espresso-muted">No status actions are available for this booking.</p>
                        @endif
                    </div>
                </section>
            </aside>
        </div>
    </div>
@endsection
