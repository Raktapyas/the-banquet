@extends('layouts.public')

@use('App\Enums\BookingStatus')
@use('App\Enums\PaymentProvider')

@section('title', 'Booking '.$booking->booking_code)
@section('meta_description', 'Your booking request with The Banquet.')

@push('meta')
    <meta name="robots" content="noindex,nofollow">
@endpush

@section('content')
    @php
        $venuePhone = $banquet?->phone ?: ($site['phone'] ?? null);
        $venueTel = \App\Support\ContactLinks::tel($venuePhone);
        $maskedPhone = \App\Support\ContactMask::phone($booking->customer_phone);
        $maskedEmail = \App\Support\ContactMask::email($booking->customer_email);
        $subtotal = (string) \Brick\Math\BigDecimal::of($booking->package_rate)
            ->multipliedBy($booking->guest_count)
            ->toScale(2);
    @endphp

    <div class="mx-auto max-w-3xl px-4 py-8 sm:px-6 lg:px-8">
        @if (session('status'))
            <div class="mb-6 rounded-xl bg-emerald-50 p-4 text-sm text-emerald-800 ring-1 ring-emerald-200" role="status">
                {{ session('status') }}
            </div>
        @endif

        @if (session('error'))
            <div class="mb-6 rounded-xl bg-amber-50 p-4 text-sm text-amber-900 ring-1 ring-amber-200" role="alert">
                {{ session('error') }}
            </div>
        @endif

        <div class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-stone-200 sm:p-6">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-widest text-brand-700">Booking request</p>
                    <h1 class="mt-1 font-display text-3xl font-semibold tracking-tight text-stone-900">{{ $booking->booking_code }}</h1>
                </div>

                <span class="inline-flex items-center rounded-full bg-amber-50 px-3 py-1 text-xs font-semibold text-amber-900 ring-1 ring-inset ring-amber-200">
                    {{ $booking->status->label() }}
                </span>
            </div>

            <dl class="mt-6 grid gap-4 border-t border-stone-100 pt-5 text-sm sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <dt class="text-xs font-semibold uppercase tracking-wide text-stone-500">Venue</dt>
                    <dd class="mt-1 flex flex-wrap items-center gap-2">
                        @if ($banquet)
                            <a href="{{ route('banquets.show', $banquet) }}" class="font-display text-lg font-semibold text-stone-900 hover:text-brand-700">{{ $banquet->name }}</a>
                            <x-district-badge :district="$banquet->district" />
                        @else
                            <span class="font-medium text-stone-900">Venue no longer listed</span>
                        @endif
                    </dd>
                </div>

                <div>
                    <dt class="text-xs font-semibold uppercase tracking-wide text-stone-500">Event date</dt>
                    <dd class="mt-1 font-medium text-stone-900">{{ $booking->event_date->format('l, M j, Y') }}</dd>
                </div>

                <div>
                    <dt class="text-xs font-semibold uppercase tracking-wide text-stone-500">Time slot</dt>
                    <dd class="mt-1 font-medium text-stone-900">{{ $booking->slotLabel() }}</dd>
                </div>

                <div>
                    <dt class="text-xs font-semibold uppercase tracking-wide text-stone-500">Package</dt>
                    <dd class="mt-1 font-medium text-stone-900">{{ $booking->package_name }}</dd>
                </div>

                <div>
                    <dt class="text-xs font-semibold uppercase tracking-wide text-stone-500">Guests</dt>
                    <dd class="mt-1 font-medium text-stone-900">{{ number_format($booking->guest_count) }}</dd>
                </div>
            </dl>

            <div class="mt-6 border-t border-stone-100 pt-5">
                <h2 class="font-display text-xl font-semibold text-stone-900">Price summary</h2>
                <dl class="mt-3 space-y-2 text-sm">
                    <div class="flex justify-between gap-4">
                        <dt class="text-stone-600">
                            Package rate (NPR {{ number_format((float) $booking->package_rate, 2) }} × {{ number_format($booking->guest_count) }} guests)
                        </dt>
                        <dd class="font-medium text-stone-900">NPR {{ number_format((float) $subtotal, 2) }}</dd>
                    </div>
                    <div class="flex justify-between gap-4">
                        <dt class="text-stone-600">Hall charge</dt>
                        <dd class="font-medium text-stone-900">NPR {{ number_format((float) $booking->hall_charge, 2) }}</dd>
                    </div>
                    <div class="flex justify-between gap-4 border-t border-stone-100 pt-2">
                        <dt class="font-semibold text-stone-900">Total</dt>
                        <dd class="font-display text-xl font-semibold text-stone-900">NPR {{ number_format((float) $booking->total_amount, 2) }}</dd>
                    </div>
                </dl>
            </div>

            <div class="mt-6 border-t border-stone-100 pt-5">
                <h2 class="font-display text-xl font-semibold text-stone-900">Your details</h2>
                <dl class="mt-3 space-y-2 text-sm">
                    <div class="flex justify-between gap-4">
                        <dt class="text-stone-600">Name</dt>
                        <dd class="font-medium text-stone-900">{{ $booking->customer_name }}</dd>
                    </div>
                    <div class="flex justify-between gap-4">
                        <dt class="text-stone-600">Phone</dt>
                        <dd class="font-medium text-stone-900">{{ $maskedPhone }}</dd>
                    </div>
                    @if ($maskedEmail)
                        <div class="flex justify-between gap-4">
                            <dt class="text-stone-600">Email</dt>
                            <dd class="font-medium text-stone-900">{{ $maskedEmail }}</dd>
                        </div>
                    @endif
                </dl>
            </div>
        </div>

        @php
            $status = $booking->status;
            $gateways = $gateways ?? [];
            $anyGatewayConfigured = in_array(true, $gateways, true);
            $rebookUrl = $banquet ? route('bookings.create', $banquet) : route('banquets.index');
        @endphp

        @if ($status === BookingStatus::PendingPayment && $booking->holdHasLapsed())
            <div class="mt-6 rounded-2xl bg-amber-50 p-5 ring-1 ring-amber-200">
                <div class="flex items-start gap-3">
                    <span class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-amber-100 text-amber-800">
                        <x-icon name="clock" class="h-5 w-5" />
                    </span>
                    <div>
                        <h2 class="font-display text-xl font-semibold text-stone-900">This hold expired</h2>
                        <p class="mt-2 text-sm leading-relaxed text-stone-700">
                            This hold expired and the slot was released. If you believe you paid, contact the venue.
                        </p>
                    </div>
                </div>

                <div class="mt-4 flex flex-col gap-2.5 sm:flex-row sm:flex-wrap">
                    <a href="{{ $rebookUrl }}" class="inline-flex min-h-12 items-center justify-center gap-2 rounded-xl bg-brand-700 px-5 text-sm font-semibold text-white hover:bg-brand-800">
                        Book this venue again
                    </a>
                    @if ($venueTel)
                        <a href="{{ $venueTel }}" class="inline-flex min-h-12 items-center justify-center gap-2 rounded-xl bg-white px-5 text-sm font-semibold text-brand-700 ring-1 ring-brand-200 hover:bg-brand-100">
                            <x-icon name="phone" class="h-5 w-5" />
                            Call the venue
                        </a>
                    @endif
                    <a href="{{ route('contact') }}" class="inline-flex min-h-12 items-center justify-center gap-2 rounded-xl px-5 text-sm font-semibold text-stone-700 hover:bg-white">
                        Contact The Banquet
                    </a>
                </div>
            </div>
        @elseif ($status === BookingStatus::PendingPayment && $booking->holdIsActive() && $booking->hasNeedsReviewPayment())
            <div class="mt-6 rounded-2xl bg-amber-50 p-5 ring-1 ring-amber-200">
                <div class="flex items-start gap-3">
                    <span class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-amber-100 text-amber-800">
                        <x-icon name="shield-check" class="h-5 w-5" />
                    </span>
                    <div>
                        <h2 class="font-display text-xl font-semibold text-stone-900">Payment under review</h2>
                        <p class="mt-2 text-sm leading-relaxed text-stone-700">
                            We received your payment response, but it needs manual review. The venue will contact you; please do not pay again.
                        </p>
                    </div>
                </div>

                <div class="mt-4 flex flex-col gap-2.5 sm:flex-row sm:flex-wrap">
                    @if ($venueTel)
                        <a href="{{ $venueTel }}" class="inline-flex min-h-12 items-center justify-center gap-2 rounded-xl bg-brand-700 px-5 text-sm font-semibold text-white hover:bg-brand-800">
                            <x-icon name="phone" class="h-5 w-5" />
                            Call the venue
                        </a>
                    @endif
                    <a href="{{ route('contact') }}" class="inline-flex min-h-12 items-center justify-center gap-2 rounded-xl bg-white px-5 text-sm font-semibold text-brand-700 ring-1 ring-brand-200 hover:bg-brand-100">
                        Contact The Banquet
                    </a>
                </div>
            </div>
        @elseif ($status === BookingStatus::PendingPayment && $booking->holdIsActive())
            <div class="mt-6 rounded-2xl bg-white p-5 shadow-sm ring-1 ring-stone-200 sm:p-6">
                <div class="flex items-start gap-3">
                    <span class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-brand-50 text-brand-700">
                        <x-icon name="currency" class="h-5 w-5" />
                    </span>
                    <div>
                        <h2 class="font-display text-xl font-semibold text-stone-900">Complete your payment</h2>
                        <p class="mt-1 text-sm leading-relaxed text-stone-700">
                            Pay online to confirm your booking. Your slot is held until the time shown below.
                        </p>
                    </div>
                </div>

                <dl class="mt-5 grid gap-3 rounded-xl bg-stone-50 p-4 text-sm sm:grid-cols-2">
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wide text-stone-500">Amount due</dt>
                        <dd class="mt-1 font-display text-2xl font-semibold text-stone-900">NPR {{ number_format((float) $booking->total_amount, 2) }}</dd>
                    </div>
                    @if ($booking->expires_at)
                        <div>
                            <dt class="text-xs font-semibold uppercase tracking-wide text-stone-500">Hold expiry</dt>
                            <dd class="mt-1 flex items-center gap-1.5 font-medium text-stone-900">
                                <x-icon name="clock" class="h-4 w-4 text-stone-500" />
                                <span>Hold expires at {{ $booking->expires_at->format('M j, Y g:i A') }}</span>
                            </dd>
                        </div>
                    @endif
                </dl>

                <div class="mt-5 space-y-3">
                    @foreach (PaymentProvider::cases() as $provider)
                        @if ($gateways[$provider->value] ?? false)
                            <form method="POST" action="{{ route('bookings.pay', ['booking' => $booking->booking_code, 'provider' => $provider->value]) }}">
                                @csrf
                                <button type="submit" class="inline-flex min-h-12 w-full items-center justify-center gap-2 rounded-xl bg-brand-700 px-5 text-sm font-semibold text-white hover:bg-brand-800">
                                    <x-icon name="shield-check" class="h-5 w-5" />
                                    Pay NPR {{ number_format((float) $booking->total_amount, 2) }} with {{ $provider->label() }}
                                </button>
                            </form>
                        @else
                            <p class="rounded-xl bg-amber-50 p-3 text-sm text-amber-900 ring-1 ring-amber-200">
                                {{ $provider->label() }} payment is currently unavailable.
                            </p>
                        @endif
                    @endforeach

                    @unless ($anyGatewayConfigured)
                        <p class="rounded-xl bg-stone-100 p-3 text-sm text-stone-700">
                            Online payment is currently unavailable. Please contact the venue to arrange payment.
                        </p>
                    @endunless
                </div>

                @if ($booking->hasOutstandingPayment())
                    <div class="mt-5 rounded-xl bg-stone-50 p-4 ring-1 ring-stone-200">
                        <p class="text-sm text-stone-700">If you already paid, do not pay again.</p>
                        <form method="POST" action="{{ route('bookings.check-payment', ['booking' => $booking->booking_code]) }}" class="mt-3">
                            @csrf
                            <button type="submit" class="inline-flex min-h-11 items-center justify-center gap-2 rounded-xl bg-white px-5 text-sm font-semibold text-stone-800 ring-1 ring-stone-300 hover:bg-stone-100">
                                <x-icon name="clock" class="h-4 w-4" />
                                Check payment status
                            </button>
                        </form>
                    </div>
                @endif

                <div class="mt-5 flex flex-col gap-2.5 border-t border-stone-100 pt-5 sm:flex-row sm:flex-wrap">
                    @if ($venueTel)
                        <a href="{{ $venueTel }}" class="inline-flex min-h-12 items-center justify-center gap-2 rounded-xl bg-white px-5 text-sm font-semibold text-brand-700 ring-1 ring-brand-200 hover:bg-brand-100">
                            <x-icon name="phone" class="h-5 w-5" />
                            Call the venue
                        </a>
                    @endif
                    <a href="{{ route('contact') }}" class="inline-flex min-h-12 items-center justify-center gap-2 rounded-xl px-5 text-sm font-semibold text-stone-700 hover:bg-stone-100">
                        Contact The Banquet
                    </a>
                    <a href="{{ route('banquets.index') }}" class="inline-flex min-h-12 items-center justify-center gap-2 rounded-xl px-5 text-sm font-semibold text-stone-700 hover:bg-stone-100">
                        Browse more venues
                        <x-icon name="arrow-right" class="h-4 w-4" />
                    </a>
                </div>
            </div>
        @elseif ($status === BookingStatus::Confirmed)
            <div class="mt-6 rounded-2xl bg-emerald-50 p-5 ring-1 ring-emerald-200">
                <div class="flex items-start gap-3">
                    <span class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-emerald-100 text-emerald-800">
                        <x-icon name="check" class="h-5 w-5" />
                    </span>
                    <div>
                        <h2 class="font-display text-xl font-semibold text-stone-900">Payment received — booking confirmed</h2>
                        <p class="mt-2 text-sm leading-relaxed text-stone-700">
                            Your date and slot are confirmed. The venue will contact you with the next steps.
                        </p>
                    </div>
                </div>

                <div class="mt-4 flex flex-col gap-2.5 sm:flex-row sm:flex-wrap">
                    @if ($venueTel)
                        <a href="{{ $venueTel }}" class="inline-flex min-h-12 items-center justify-center gap-2 rounded-xl bg-brand-700 px-5 text-sm font-semibold text-white hover:bg-brand-800">
                            <x-icon name="phone" class="h-5 w-5" />
                            Call the venue
                        </a>
                    @endif
                    <a href="{{ route('contact') }}" class="inline-flex min-h-12 items-center justify-center gap-2 rounded-xl bg-white px-5 text-sm font-semibold text-brand-700 ring-1 ring-brand-200 hover:bg-brand-100">
                        Contact The Banquet
                    </a>
                </div>
            </div>
        @elseif ($status === BookingStatus::Expired)
            <div class="mt-6 rounded-2xl bg-amber-50 p-5 ring-1 ring-amber-200">
                <div class="flex items-start gap-3">
                    <span class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-amber-100 text-amber-800">
                        <x-icon name="clock" class="h-5 w-5" />
                    </span>
                    <div>
                        <h2 class="font-display text-xl font-semibold text-stone-900">Booking expired</h2>
                        <p class="mt-2 text-sm leading-relaxed text-stone-700">
                            This booking has expired and the slot was released. If you believe you paid, contact the venue.
                        </p>
                    </div>
                </div>

                <div class="mt-4 flex flex-col gap-2.5 sm:flex-row sm:flex-wrap">
                    <a href="{{ $rebookUrl }}" class="inline-flex min-h-12 items-center justify-center gap-2 rounded-xl bg-brand-700 px-5 text-sm font-semibold text-white hover:bg-brand-800">
                        Book this venue again
                    </a>
                    @if ($venueTel)
                        <a href="{{ $venueTel }}" class="inline-flex min-h-12 items-center justify-center gap-2 rounded-xl bg-white px-5 text-sm font-semibold text-brand-700 ring-1 ring-brand-200 hover:bg-brand-100">
                            <x-icon name="phone" class="h-5 w-5" />
                            Call the venue
                        </a>
                    @endif
                    <a href="{{ route('contact') }}" class="inline-flex min-h-12 items-center justify-center gap-2 rounded-xl px-5 text-sm font-semibold text-stone-700 hover:bg-white">
                        Contact The Banquet
                    </a>
                </div>
            </div>
        @elseif ($status === BookingStatus::PendingApproval)
            <div class="mt-6 rounded-2xl bg-brand-50 p-5 ring-1 ring-brand-200">
                <div class="flex items-start gap-3">
                    <span class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-brand-100 text-brand-800">
                        <x-icon name="calendar" class="h-5 w-5" />
                    </span>
                    <div>
                        <h2 class="font-display text-xl font-semibold text-stone-900">Awaiting venue approval</h2>
                        <p class="mt-2 text-sm leading-relaxed text-stone-700">
                            This booking is awaiting venue approval. The venue will contact you to confirm the date and slot.
                        </p>
                    </div>
                </div>

                <div class="mt-4 flex flex-col gap-2.5 sm:flex-row sm:flex-wrap">
                    @if ($venueTel)
                        <a href="{{ $venueTel }}" class="inline-flex min-h-12 items-center justify-center gap-2 rounded-xl bg-brand-700 px-5 text-sm font-semibold text-white hover:bg-brand-800">
                            <x-icon name="phone" class="h-5 w-5" />
                            Call the venue
                        </a>
                    @endif
                    <a href="{{ route('contact') }}" class="inline-flex min-h-12 items-center justify-center gap-2 rounded-xl bg-white px-5 text-sm font-semibold text-brand-700 ring-1 ring-brand-200 hover:bg-brand-100">
                        Contact The Banquet
                    </a>
                    <a href="{{ route('banquets.index') }}" class="inline-flex min-h-12 items-center justify-center gap-2 rounded-xl px-5 text-sm font-semibold text-stone-700 hover:bg-white">
                        Browse more venues
                        <x-icon name="arrow-right" class="h-4 w-4" />
                    </a>
                </div>
            </div>
        @elseif ($status === BookingStatus::Rejected || $status === BookingStatus::Cancelled)
            <div class="mt-6 rounded-2xl bg-stone-100 p-5 ring-1 ring-stone-200">
                <h2 class="font-display text-xl font-semibold text-stone-900">
                    {{ $status === BookingStatus::Cancelled ? 'Booking cancelled' : 'Booking closed' }}
                </h2>
                <p class="mt-2 text-sm leading-relaxed text-stone-700">
                    {{ $status === BookingStatus::Cancelled ? 'This booking was cancelled.' : 'This booking is no longer active.' }}
                </p>

                <div class="mt-4 flex flex-col gap-2.5 sm:flex-row sm:flex-wrap">
                    @if ($venueTel)
                        <a href="{{ $venueTel }}" class="inline-flex min-h-12 items-center justify-center gap-2 rounded-xl bg-brand-700 px-5 text-sm font-semibold text-white hover:bg-brand-800">
                            <x-icon name="phone" class="h-5 w-5" />
                            Call the venue
                        </a>
                    @endif
                    <a href="{{ route('contact') }}" class="inline-flex min-h-12 items-center justify-center gap-2 rounded-xl bg-white px-5 text-sm font-semibold text-brand-700 ring-1 ring-brand-200 hover:bg-brand-100">
                        Contact The Banquet
                    </a>
                    <a href="{{ route('banquets.index') }}" class="inline-flex min-h-12 items-center justify-center gap-2 rounded-xl px-5 text-sm font-semibold text-stone-700 hover:bg-white">
                        Browse more venues
                        <x-icon name="arrow-right" class="h-4 w-4" />
                    </a>
                </div>
            </div>
        @endif
    </div>
@endsection
