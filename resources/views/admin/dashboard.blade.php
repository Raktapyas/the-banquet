@extends('layouts.admin')

@section('title', 'Dashboard')

@section('content')
    @php
        $user = auth()->user();
        $hour = (int) now()->format('G');
        $greeting = $hour < 12 ? 'Good morning' : ($hour < 17 ? 'Good afternoon' : 'Good evening');
        $firstName = \Illuminate\Support\Str::before($user->name, ' ');
    @endphp

    @if ($isSuperAdmin)
        @php
            $approvedByDistrict = $stats['approved_by_district'] ?? collect();
            $pendingVenueCount = (int) $stats['pending_venues'];
            $pendingBookingCount = (int) $stats['pending_bookings'];
        @endphp

        <section class="flex flex-col justify-between gap-4 border-b border-gold-hairline/25 pb-6 md:flex-row md:items-end">
            <div class="flex flex-col gap-2">
                <span class="font-eyebrow text-eyebrow uppercase text-marigold-gold">Platform Overview</span>
                <h1 class="font-headline text-headline-lg-mobile text-on-espresso text-balance md:text-headline-lg">{{ $greeting }}, {{ $firstName }}.</h1>
                <p class="max-w-prose font-body text-body-md text-on-espresso-muted text-pretty">
                    {{ number_format($pendingVenueCount) }} {{ \Illuminate\Support\Str::plural('venue submission', $pendingVenueCount) }} awaiting verification and {{ number_format($pendingBookingCount) }} {{ \Illuminate\Support\Str::plural('booking', $pendingBookingCount) }} holding dates across Kathmandu, Lalitpur, and Bhaktapur.
                </p>
            </div>
            <div class="flex items-center gap-2.5 self-start rounded-full border border-gold-hairline/25 bg-espresso-panel px-4 py-2 md:self-auto">
                <span class="h-2 w-2 rounded-full bg-marigold-gold" aria-hidden="true"></span>
                <span class="font-label text-label-md tabular-nums text-on-espresso">{{ number_format($stats['approved_venues']) }} approved venues live</span>
            </div>
        </section>

        <section aria-label="Key performance metrics" class="grid grid-cols-1 items-stretch gap-5 md:grid-cols-2 xl:grid-cols-4">
            <a href="{{ route('admin.banquets.index', ['status' => 'pending']) }}" class="flex h-full flex-col justify-between gap-5 rounded-3xl border border-marigold-gold/60 bg-primary/35 p-6 ledger-shadow transition-transform duration-state-change hover:-translate-y-0.5">
                <div class="flex items-center justify-between gap-3">
                    <div class="flex items-center gap-2">
                        <span class="h-2 w-2 rounded-full bg-marigold-gold" aria-hidden="true"></span>
                        <span class="font-eyebrow text-eyebrow uppercase text-marigold-gold">Pending venues</span>
                    </div>
                    <x-icon name="clock" class="h-5 w-5 text-marigold-gold" />
                </div>
                <div class="flex flex-col gap-1.5">
                    <span class="font-headline text-display-lg tabular-nums text-on-espresso">{{ number_format($stats['pending_venues']) }}</span>
                    <span class="flex items-center gap-1.5 font-body text-body-sm text-on-espresso-muted">
                        Review approvals
                        <x-icon name="arrow-right" class="h-4 w-4 text-marigold-gold" />
                    </span>
                </div>
            </a>

            <a href="{{ route('admin.banquets.index', ['status' => 'approved']) }}" class="flex h-full flex-col justify-between gap-5 rounded-3xl border border-gold-hairline/25 bg-espresso-panel p-6 ledger-shadow transition-transform duration-state-change hover:-translate-y-0.5">
                <div class="flex items-center justify-between gap-3">
                    <span class="font-eyebrow text-eyebrow uppercase text-on-espresso-muted">Approved venues</span>
                    <x-icon name="shield-check" class="h-5 w-5 text-gold-hairline" />
                </div>
                <div class="flex flex-col gap-1.5">
                    <span class="font-headline text-display-lg tabular-nums text-on-espresso">{{ number_format($stats['approved_venues']) }}</span>
                    <span class="font-body text-body-sm tabular-nums text-on-espresso-muted">
                        {{ (int) ($approvedByDistrict['kathmandu'] ?? 0) }} KTM · {{ (int) ($approvedByDistrict['lalitpur'] ?? 0) }} Lalitpur · {{ (int) ($approvedByDistrict['bhaktapur'] ?? 0) }} Bhaktapur
                    </span>
                </div>
            </a>

            <a href="{{ route('admin.bookings.index') }}" class="flex h-full flex-col justify-between gap-5 rounded-3xl border border-gold-hairline/25 bg-espresso-panel p-6 ledger-shadow transition-transform duration-state-change hover:-translate-y-0.5">
                <div class="flex items-center justify-between gap-3">
                    <span class="font-eyebrow text-eyebrow uppercase text-on-espresso-muted">Pending bookings</span>
                    <x-icon name="calendar" class="h-5 w-5 text-gold-hairline" />
                </div>
                <div class="flex flex-col gap-1.5">
                    <span class="font-headline text-display-lg tabular-nums text-on-espresso">{{ number_format($stats['pending_bookings']) }}</span>
                    <span class="flex items-center gap-1.5 font-body text-body-sm text-on-espresso-muted">
                        Manage bookings
                        <x-icon name="arrow-right" class="h-4 w-4 text-marigold-gold" />
                    </span>
                </div>
            </a>

            <a href="{{ route('admin.payments.index', ['status' => 'success']) }}" class="flex h-full flex-col justify-between gap-5 rounded-3xl border border-gold-hairline/25 bg-espresso-panel p-6 ledger-shadow transition-transform duration-state-change hover:-translate-y-0.5">
                <div class="flex items-center justify-between gap-3">
                    <span class="font-eyebrow text-eyebrow uppercase text-on-espresso-muted">Successful payments</span>
                    <x-icon name="wallet" class="h-5 w-5 text-gold-hairline" />
                </div>
                <div class="flex flex-col gap-1.5">
                    <div class="flex flex-wrap items-baseline gap-2">
                        <span class="font-label text-label-md uppercase text-marigold-gold">NPR</span>
                        <span class="font-headline text-headline-md tabular-nums text-on-espresso">{{ number_format((float) $stats['successful_payments']) }}</span>
                    </div>
                    <span class="flex items-center gap-1.5 font-body text-body-sm text-on-espresso-muted">
                        Payment records
                        <x-icon name="arrow-right" class="h-4 w-4 text-marigold-gold" />
                    </span>
                </div>
            </a>
        </section>

        <div class="grid grid-cols-1 items-start gap-6 lg:grid-cols-12">
            <div class="flex flex-col gap-6 lg:col-span-8">
                <section id="approvals" class="flex flex-col gap-5 rounded-3xl border border-gold-hairline/25 bg-espresso-panel p-6 ledger-shadow" aria-labelledby="pending-venues-heading">
                    <div class="flex flex-col justify-between gap-3 border-b border-gold-hairline/20 pb-4 sm:flex-row sm:items-center">
                        <div class="flex flex-col gap-1">
                            <div class="flex items-center gap-2">
                                <span class="h-2 w-2 rounded-full bg-marigold-gold" aria-hidden="true"></span>
                                <span class="font-eyebrow text-eyebrow uppercase text-marigold-gold">Moderation Queue</span>
                            </div>
                            <h2 id="pending-venues-heading" class="font-headline text-headline-md text-on-espresso">Venue approvals</h2>
                        </div>
                        <a href="{{ route('admin.banquets.index', ['status' => 'pending']) }}" class="inline-flex min-h-11 items-center gap-1.5 font-label text-label-md text-marigold-gold hover:underline">
                            All pending venues
                            <x-icon name="arrow-right" class="h-4 w-4" />
                        </a>
                    </div>

                    @forelse ($pendingVenues as $venue)
                        @php
                            $cover = $venue->coverImageUrl();
                        @endphp
                        <article class="flex flex-col justify-between gap-4 rounded-2xl border border-gold-hairline/20 bg-espresso p-4 transition-transform duration-state-change hover:-translate-y-0.5 md:flex-row md:items-center">
                            <div class="flex items-center gap-4">
                                @if ($cover)
                                    <img src="{{ $cover }}" alt="Photo of {{ $venue->name }}" width="160" height="160" loading="lazy" decoding="async" class="h-20 w-20 shrink-0 rounded-2xl border border-gold-hairline/25 object-cover">
                                @else
                                    <span class="flex h-20 w-20 shrink-0 items-center justify-center rounded-2xl border border-gold-hairline/25 bg-gradient-to-br from-primary via-brand-800 to-terracotta font-headline text-headline-md text-white/90">
                                        {{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($venue->name, 0, 1)) }}
                                    </span>
                                @endif
                                <div class="flex min-w-0 flex-col gap-1">
                                    <a href="{{ route('admin.banquets.edit', $venue) }}" class="font-headline text-headline-sm text-on-espresso hover:text-marigold-gold">{{ $venue->name }}</a>
                                    <p class="font-body text-body-sm tabular-nums text-on-espresso-muted">
                                        {{ $venue->district->label() }} · Up to {{ number_format($venue->capacity) }} guests
                                        @if ($venue->created_at)
                                            · Submitted {{ $venue->created_at->format('j M Y') }}
                                        @endif
                                    </p>
                                    @if ($venue->min_price_per_plate !== null)
                                        <span class="font-label text-label-md tabular-nums text-marigold-gold">From NPR {{ number_format((float) $venue->min_price_per_plate) }} / plate</span>
                                    @endif
                                </div>
                            </div>

                            <div class="flex shrink-0 flex-wrap items-center gap-2.5">
                                <a href="{{ route('admin.banquets.edit', $venue) }}" class="inline-flex min-h-11 items-center rounded-full px-3.5 font-label text-label-md text-on-espresso-muted transition-colors duration-state-change hover:text-on-espresso">
                                    Edit
                                </a>
                                <form method="POST" action="{{ route('admin.banquets.reject', $venue) }}">
                                    @csrf
                                    <button type="submit" class="inline-flex min-h-11 items-center rounded-full border border-gold-hairline/35 px-4 font-label text-label-md text-on-espresso transition-colors duration-state-change hover:border-terracotta hover:text-terracotta">
                                        Reject
                                    </button>
                                </form>
                                <form method="POST" action="{{ route('admin.banquets.approve', $venue) }}">
                                    @csrf
                                    <button type="submit" class="inline-flex min-h-11 items-center rounded-full bg-marigold-gold px-5 font-label text-label-md text-on-marigold-gold transition-transform duration-state-change hover:-translate-y-0.5 hover:brightness-105">
                                        Approve
                                    </button>
                                </form>
                            </div>
                        </article>
                    @empty
                        <p class="rounded-2xl border border-dashed border-gold-hairline/30 bg-espresso px-4 py-6 text-center font-body text-body-sm text-on-espresso-muted">
                            No venues are waiting for approval.
                        </p>
                    @endforelse
                </section>

                <section class="flex flex-col gap-5 rounded-3xl border border-gold-hairline/25 bg-espresso-panel p-6 ledger-shadow" aria-labelledby="recent-bookings-heading">
                    <div class="flex flex-col justify-between gap-3 border-b border-gold-hairline/20 pb-4 sm:flex-row sm:items-center">
                        <div class="flex flex-col gap-1">
                            <span class="font-eyebrow text-eyebrow uppercase text-on-espresso-muted">Ledger</span>
                            <h2 id="recent-bookings-heading" class="font-headline text-headline-md text-on-espresso">Recent bookings</h2>
                        </div>
                        <a href="{{ route('admin.bookings.index') }}" class="inline-flex min-h-11 items-center gap-1.5 font-label text-label-md text-marigold-gold hover:underline">
                            View full ledger
                            <x-icon name="arrow-right" class="h-4 w-4" />
                        </a>
                    </div>

                    @if ($recentBookings->isEmpty())
                        <p class="font-body text-body-sm text-on-espresso-muted">No bookings yet.</p>
                    @else
                        <div class="hidden overflow-x-auto md:block">
                            <table class="w-full border-collapse text-left">
                                <thead>
                                    <tr class="border-b border-gold-hairline/20">
                                        <th class="py-3 pr-2 font-eyebrow text-eyebrow uppercase text-on-espresso-muted">Booking</th>
                                        <th class="px-2 py-3 font-eyebrow text-eyebrow uppercase text-on-espresso-muted">Venue</th>
                                        <th class="px-2 py-3 font-eyebrow text-eyebrow uppercase text-on-espresso-muted">Guest</th>
                                        <th class="px-2 py-3 font-eyebrow text-eyebrow uppercase text-on-espresso-muted">Event date</th>
                                        <th class="px-2 py-3 font-eyebrow text-eyebrow uppercase text-on-espresso-muted">Slot</th>
                                        <th class="px-2 py-3 font-eyebrow text-eyebrow uppercase text-on-espresso-muted">Status</th>
                                        <th class="py-3 pl-2 text-right font-eyebrow text-eyebrow uppercase text-on-espresso-muted">Total</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gold-hairline/15">
                                    @foreach ($recentBookings as $booking)
                                        <tr class="transition-colors duration-state-change hover:bg-espresso/60">
                                            <td class="whitespace-nowrap py-3.5 pr-2 font-label text-label-md tabular-nums text-on-espresso">
                                                <a href="{{ route('admin.bookings.show', $booking) }}" class="hover:text-marigold-gold">{{ $booking->booking_code }}</a>
                                            </td>
                                            <td class="px-2 py-3.5 font-body text-body-sm text-on-espresso">{{ $booking->banquet?->name }}</td>
                                            <td class="px-2 py-3.5 font-body text-body-sm text-on-espresso-muted">{{ $booking->customer_name }}</td>
                                            <td class="whitespace-nowrap px-2 py-3.5 font-body text-body-sm tabular-nums text-on-espresso-muted">{{ $booking->event_date->format('j M Y') }}</td>
                                            <td class="px-2 py-3.5 font-body text-body-sm text-on-espresso-muted">{{ $booking->slotLabel() }}</td>
                                            <td class="px-2 py-3.5"><x-admin.status-badge :status="$booking->status" /></td>
                                            <td class="whitespace-nowrap py-3.5 pl-2 text-right font-label text-label-md tabular-nums text-on-espresso">NPR {{ number_format((float) $booking->total_amount) }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                        <div class="flex flex-col gap-3 md:hidden">
                            @foreach ($recentBookings as $booking)
                                <a href="{{ route('admin.bookings.show', $booking) }}" class="flex flex-col gap-2 rounded-2xl border border-gold-hairline/20 bg-espresso p-4">
                                    <span class="flex items-center justify-between gap-2">
                                        <span class="font-label text-label-md tabular-nums text-on-espresso">{{ $booking->booking_code }}</span>
                                        <x-admin.status-badge :status="$booking->status" />
                                    </span>
                                    <span class="font-title text-title-md text-on-espresso">{{ $booking->banquet?->name }}</span>
                                    <span class="font-body text-body-sm tabular-nums text-on-espresso-muted">{{ $booking->customer_name }} · {{ $booking->event_date->format('j M Y') }} · {{ $booking->slotLabel() }}</span>
                                    <span class="font-label text-label-md tabular-nums text-marigold-gold">NPR {{ number_format((float) $booking->total_amount) }}</span>
                                </a>
                            @endforeach
                        </div>
                    @endif
                </section>
            </div>

            <aside class="flex flex-col gap-6 lg:col-span-4">
                <section aria-labelledby="share-site-heading" class="flex flex-col gap-4 rounded-3xl border border-gold-hairline/25 bg-espresso-panel p-6 ledger-shadow">
                    <div class="flex items-center justify-between gap-3">
                        <div class="flex flex-col gap-1">
                            <span class="font-eyebrow text-eyebrow uppercase text-on-espresso-muted">Share The Banquet</span>
                            <h2 id="share-site-heading" class="font-headline text-headline-sm text-on-espresso">Public site QR</h2>
                        </div>
                        <x-icon name="qr-code" class="h-5 w-5 text-gold-hairline" />
                    </div>

                    <div class="flex flex-col items-center justify-center gap-3 rounded-2xl border border-gold-hairline/40 bg-surface p-4">
                        <x-qr-code :text="route('home')" label="QR code for the public site" class="!h-32 !w-32 !rounded-none !bg-transparent !p-0 !ring-0" />
                        <span class="font-label text-label-md text-on-surface">{{ parse_url(route('home'), PHP_URL_HOST) }}</span>
                    </div>

                    <div class="flex items-center justify-between gap-3">
                        <p class="font-body text-body-sm text-on-espresso-muted">Add this code to flyers, cards, and venue signage.</p>
                        <a href="{{ route('home') }}" class="inline-flex min-h-11 shrink-0 items-center gap-1.5 font-label text-label-md text-marigold-gold hover:underline">
                            <x-icon name="arrow-up-right" class="h-4 w-4" />
                            Open site
                        </a>
                    </div>
                </section>

                <section class="flex flex-col gap-4 rounded-3xl border border-gold-hairline/25 bg-espresso-panel p-6 ledger-shadow" aria-labelledby="quick-actions-heading">
                    <div class="flex flex-col gap-1">
                        <span class="font-eyebrow text-eyebrow uppercase text-on-espresso-muted">Shortcuts</span>
                        <h2 id="quick-actions-heading" class="font-headline text-headline-sm text-on-espresso">Quick actions</h2>
                    </div>

                    <div class="flex flex-col gap-2.5">
                        <a href="{{ route('admin.banquets.create') }}" class="flex min-h-11 w-full items-center justify-between rounded-2xl bg-marigold-gold px-4 font-label text-label-md text-on-marigold-gold transition-transform duration-state-change hover:-translate-y-0.5 hover:brightness-105">
                            <span class="flex items-center gap-2.5">
                                <x-icon name="plus" class="h-4 w-4" />
                                <span>Add venue</span>
                            </span>
                            <x-icon name="chevron-right" class="h-4 w-4" />
                        </a>

                        <a href="{{ route('admin.bookings.index') }}" class="flex min-h-11 w-full items-center justify-between rounded-2xl border border-gold-hairline/25 bg-espresso px-4 font-label text-label-md text-on-espresso transition-colors duration-state-change hover:border-gold-hairline/55">
                            <span class="flex items-center gap-2.5">
                                <x-icon name="calendar" class="h-4 w-4 text-marigold-gold" />
                                <span>Review bookings</span>
                            </span>
                            <x-icon name="chevron-right" class="h-4 w-4 text-on-espresso-muted" />
                        </a>

                        <a href="{{ route('admin.blocked-dates.index') }}" class="flex min-h-11 w-full items-center justify-between rounded-2xl border border-gold-hairline/25 bg-espresso px-4 font-label text-label-md text-on-espresso transition-colors duration-state-change hover:border-gold-hairline/55">
                            <span class="flex items-center gap-2.5">
                                <x-icon name="calendar-x" class="h-4 w-4 text-terracotta" />
                                <span>Block a date</span>
                            </span>
                            <x-icon name="chevron-right" class="h-4 w-4 text-on-espresso-muted" />
                        </a>
                    </div>
                </section>

                <section class="flex flex-col gap-4 rounded-3xl border border-gold-hairline/25 bg-espresso-panel p-6 ledger-shadow" aria-labelledby="upcoming-blocked-heading">
                    <div class="flex items-center justify-between gap-3">
                        <div class="flex flex-col gap-1">
                            <span class="font-eyebrow text-eyebrow uppercase text-on-espresso-muted">Calendar Holds</span>
                            <h2 id="upcoming-blocked-heading" class="font-headline text-headline-sm text-on-espresso">Upcoming blocked dates</h2>
                        </div>
                        <x-icon name="calendar-x" class="h-5 w-5 text-terracotta" />
                    </div>

                    @if ($upcomingBlockedDates->isEmpty())
                        <p class="font-body text-body-sm text-on-espresso-muted">No upcoming dates are blocked.</p>
                    @else
                        <ul class="flex flex-col divide-y divide-gold-hairline/15">
                            @foreach ($upcomingBlockedDates as $blockedDate)
                                <li class="flex items-start justify-between gap-3 py-3 first:pt-0 last:pb-0">
                                    <div class="flex min-w-0 flex-col gap-0.5">
                                        <span class="font-title text-title-md text-on-espresso">{{ $blockedDate->banquet?->name }}</span>
                                        <span class="font-body text-body-sm text-on-espresso-muted">
                                            {{ $blockedDate->time_slot?->label() ?? 'Whole day' }}{{ $blockedDate->reason ? ' · '.$blockedDate->reason : '' }}
                                        </span>
                                    </div>
                                    <span class="shrink-0 font-label text-label-md tabular-nums text-marigold-gold">{{ $blockedDate->date->format('j M') }}</span>
                                </li>
                            @endforeach
                        </ul>
                    @endif

                    <a href="{{ route('admin.blocked-dates.index') }}" class="inline-flex min-h-11 items-center justify-between rounded-2xl border border-gold-hairline/25 px-3.5 font-label text-label-md text-on-espresso-muted transition-colors duration-state-change hover:border-gold-hairline/55 hover:text-on-espresso">
                        <span>Manage blocked dates</span>
                        <x-icon name="chevron-right" class="h-4 w-4 text-marigold-gold" />
                    </a>
                </section>
            </aside>
        </div>
    @elseif (! $banquet)
        <section class="flex flex-col justify-between gap-4 border-b border-gold-hairline/25 pb-6 md:flex-row md:items-end">
            <div class="flex flex-col gap-2">
                <span class="font-eyebrow text-eyebrow uppercase text-marigold-gold">My Venue</span>
                <h1 class="font-headline text-headline-lg-mobile text-on-espresso text-balance md:text-headline-lg">{{ $greeting }}, {{ $firstName }}.</h1>
            </div>
        </section>

        <div class="flex flex-col items-center gap-4 rounded-3xl border border-dashed border-gold-hairline/30 bg-espresso-panel p-8 text-center ledger-shadow sm:p-12">
            <span class="flex h-12 w-12 items-center justify-center rounded-full border border-gold-hairline/35 bg-espresso text-marigold-gold">
                <x-icon name="building" class="h-6 w-6" />
            </span>
            <div class="flex flex-col gap-2">
                <span class="font-eyebrow text-eyebrow uppercase text-on-espresso-muted">Unassigned account state</span>
                <h2 class="font-headline text-headline-md text-on-espresso">No venue linked yet</h2>
                <p class="mx-auto max-w-md font-body text-body-md text-on-espresso-muted">
                    Your account is not linked to a venue. Contact the platform owner to assign your banquet.
                </p>
            </div>
            <a href="{{ route('contact') }}" class="inline-flex min-h-11 items-center justify-center rounded-full bg-marigold-gold px-5 font-label text-label-md text-on-marigold-gold">
                Contact platform admin
            </a>
        </div>
    @else
        <section class="flex flex-col justify-between gap-4 border-b border-gold-hairline/25 pb-6 md:flex-row md:items-end">
            <div class="flex flex-col gap-2">
                <span class="font-eyebrow text-eyebrow uppercase text-marigold-gold">My Venue</span>
                <h1 class="font-headline text-headline-lg-mobile text-on-espresso text-balance md:text-headline-lg">{{ $greeting }}, {{ $firstName }}.</h1>
                <p class="max-w-prose font-body text-body-md text-on-espresso-muted text-pretty">
                    Manage your banquet profile, per-plate packages, date holds, and incoming guest bookings from one ledger.
                </p>
            </div>
            <div class="self-start md:self-auto">
                <x-admin.status-badge :status="$banquet->status" />
            </div>
        </section>

        @unless ($banquet->isApproved())
            <div class="flex flex-col justify-between gap-3 rounded-3xl border border-marigold-gold/40 bg-primary/30 p-4 sm:flex-row sm:items-center" role="status">
                <div class="flex items-start gap-3">
                    <span class="mt-0.5 flex h-9 w-9 shrink-0 items-center justify-center rounded-full border border-marigold-gold/40 bg-espresso text-marigold-gold">
                        <x-icon name="alert-triangle" class="h-4 w-4" />
                    </span>
                    <div class="flex flex-col gap-0.5">
                        <p class="font-title text-title-md text-on-espresso">Your venue is pending platform approval</p>
                        <p class="font-body text-body-sm text-on-espresso-muted">
                            {{ $banquet->name }} stays hidden from public search and booking results until approved by The Banquet team. You can still update packages and block dates below.
                        </p>
                    </div>
                </div>
                <span class="inline-flex shrink-0 items-center gap-2 self-start rounded-full border border-marigold-gold/40 bg-espresso-deep px-3.5 py-1.5 font-label text-label-md text-marigold-gold sm:self-auto">
                    <span class="h-1.5 w-1.5 rounded-full bg-marigold-gold" aria-hidden="true"></span>
                    In review
                </span>
            </div>
        @endunless

        <section class="flex flex-col gap-5 rounded-3xl border border-gold-hairline/25 bg-espresso-panel p-5 ledger-shadow sm:p-6" aria-labelledby="venue-summary-heading">
            <div class="flex flex-col justify-between gap-5 lg:flex-row lg:items-center">
                <div class="flex items-center gap-4">
                    @php $cover = $banquet->coverImageUrl(); @endphp
                    @if ($cover)
                        <img src="{{ $cover }}" alt="Photo of {{ $banquet->name }}" width="192" height="192" loading="lazy" decoding="async" class="h-20 w-20 shrink-0 rounded-2xl border border-gold-hairline/25 object-cover sm:h-24 sm:w-24">
                    @else
                        <span class="flex h-20 w-20 shrink-0 items-center justify-center rounded-2xl border border-gold-hairline/25 bg-gradient-to-br from-primary via-brand-800 to-terracotta font-headline text-headline-md text-white/90 sm:h-24 sm:w-24">
                            {{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($banquet->name, 0, 1)) }}
                        </span>
                    @endif
                    <div class="flex min-w-0 flex-col gap-2">
                        <div class="flex flex-wrap items-center gap-2">
                            <h2 id="venue-summary-heading" class="font-headline text-headline-md text-on-espresso">{{ $banquet->name }}</h2>
                            <x-admin.status-badge :status="$banquet->status" />
                        </div>
                        <div class="flex flex-wrap items-center gap-3 font-body text-body-sm text-on-espresso-muted">
                            <x-admin.district-badge :district="$banquet->district" />
                            <span class="inline-flex items-center gap-1.5">
                                <x-icon name="map-pin" class="h-4 w-4 text-marigold-gold" />
                                {{ $banquet->area ?: $banquet->district->label() }}
                            </span>
                            <span class="inline-flex items-center gap-1.5">
                                <x-icon name="users" class="h-4 w-4 text-marigold-gold" />
                                Up to {{ number_format($banquet->capacity) }} guests
                            </span>
                        </div>
                    </div>
                </div>

                <div class="flex flex-wrap gap-2.5">
                    @if ($banquet->isApproved())
                        <a href="{{ route('banquets.show', $banquet) }}" class="inline-flex min-h-11 items-center gap-2 rounded-full border border-gold-hairline/30 bg-espresso px-4 font-label text-label-md text-on-espresso transition-colors duration-state-change hover:border-gold-hairline/55">
                            View public page
                            <x-icon name="arrow-up-right" class="h-4 w-4 text-marigold-gold" />
                        </a>
                    @endif
                    <a href="{{ route('admin.banquets.edit', $banquet) }}" class="inline-flex min-h-11 items-center gap-2 rounded-full bg-marigold-gold px-5 font-label text-label-md text-on-marigold-gold transition-transform duration-state-change hover:-translate-y-0.5 hover:brightness-105">
                        <x-icon name="edit" class="h-4 w-4" />
                        Edit venue
                    </a>
                </div>
            </div>
        </section>

        <section aria-labelledby="venue-stats-heading">
            <h2 id="venue-stats-heading" class="sr-only">Venue overview</h2>
            <div class="grid grid-cols-1 items-stretch gap-5 md:grid-cols-2 xl:grid-cols-3">
                <a href="{{ route('admin.bookings.index') }}" class="flex h-full flex-col justify-between gap-5 rounded-3xl border border-marigold-gold/60 bg-primary/35 p-6 ledger-shadow transition-transform duration-state-change hover:-translate-y-0.5">
                    <div class="flex items-center justify-between gap-3">
                        <div class="flex items-center gap-2">
                            <span class="h-2 w-2 rounded-full bg-marigold-gold" aria-hidden="true"></span>
                            <span class="font-eyebrow text-eyebrow uppercase text-marigold-gold">Pending bookings</span>
                        </div>
                        <x-icon name="calendar" class="h-5 w-5 text-marigold-gold" />
                    </div>
                    <div class="flex flex-col gap-1.5">
                        <span class="font-headline text-display-lg tabular-nums text-on-espresso">{{ number_format($stats['pending_bookings']) }}</span>
                        <span class="font-body text-body-sm text-on-espresso-muted">Awaiting your confirmation</span>
                    </div>
                </a>

                <a href="{{ route('admin.bookings.index') }}" class="flex h-full flex-col justify-between gap-5 rounded-3xl border border-gold-hairline/25 bg-espresso-panel p-6 ledger-shadow transition-transform duration-state-change hover:-translate-y-0.5">
                    <div class="flex items-center justify-between gap-3">
                        <span class="font-eyebrow text-eyebrow uppercase text-on-espresso-muted">Total bookings</span>
                        <x-icon name="calendar" class="h-5 w-5 text-gold-hairline" />
                    </div>
                    <div class="flex flex-col gap-1.5">
                        <span class="font-headline text-display-lg tabular-nums text-on-espresso">{{ number_format($stats['bookings']) }}</span>
                        <span class="font-body text-body-sm text-on-espresso-muted">All-time reservations</span>
                    </div>
                </a>

                <a href="{{ route('admin.payments.index') }}" class="flex h-full flex-col justify-between gap-5 rounded-3xl border border-gold-hairline/25 bg-espresso-panel p-6 ledger-shadow transition-transform duration-state-change hover:-translate-y-0.5">
                    <div class="flex items-center justify-between gap-3">
                        <span class="font-eyebrow text-eyebrow uppercase text-on-espresso-muted">Successful payments</span>
                        <x-icon name="wallet" class="h-5 w-5 text-gold-hairline" />
                    </div>
                    <div class="flex flex-col gap-1.5">
                        <div class="flex flex-wrap items-baseline gap-2">
                            <span class="font-label text-label-md uppercase text-marigold-gold">NPR</span>
                            <span class="font-headline text-headline-md tabular-nums text-on-espresso">{{ number_format((float) $stats['successful_payments']) }}</span>
                        </div>
                        <span class="font-body text-body-sm text-on-espresso-muted">Settled venue payments</span>
                    </div>
                </a>

                <a href="{{ route('admin.packages.index') }}" class="flex h-full flex-col justify-between gap-5 rounded-3xl border border-gold-hairline/25 bg-espresso-panel p-6 ledger-shadow transition-transform duration-state-change hover:-translate-y-0.5">
                    <div class="flex items-center justify-between gap-3">
                        <span class="font-eyebrow text-eyebrow uppercase text-on-espresso-muted">Active packages</span>
                        <x-icon name="package" class="h-5 w-5 text-gold-hairline" />
                    </div>
                    <div class="flex flex-col gap-1.5">
                        <span class="font-headline text-display-lg tabular-nums text-on-espresso">{{ number_format($stats['active_packages']) }}</span>
                        <span class="font-body text-body-sm text-on-espresso-muted">{{ number_format($stats['packages']) }} total packages</span>
                    </div>
                </a>

                <a href="{{ route('admin.gallery.index') }}" class="flex h-full flex-col justify-between gap-5 rounded-3xl border border-gold-hairline/25 bg-espresso-panel p-6 ledger-shadow transition-transform duration-state-change hover:-translate-y-0.5">
                    <div class="flex items-center justify-between gap-3">
                        <span class="font-eyebrow text-eyebrow uppercase text-on-espresso-muted">Gallery images</span>
                        <x-icon name="photo" class="h-5 w-5 text-gold-hairline" />
                    </div>
                    <div class="flex flex-col gap-1.5">
                        <span class="font-headline text-display-lg tabular-nums text-on-espresso">{{ number_format($stats['gallery']) }}</span>
                        <span class="font-body text-body-sm text-on-espresso-muted">Hall and catering photos</span>
                    </div>
                </a>

                <a href="{{ route('admin.blocked-dates.index') }}" class="flex h-full flex-col justify-between gap-5 rounded-3xl border border-gold-hairline/25 bg-espresso-panel p-6 ledger-shadow transition-transform duration-state-change hover:-translate-y-0.5">
                    <div class="flex items-center justify-between gap-3">
                        <span class="font-eyebrow text-eyebrow uppercase text-on-espresso-muted">Upcoming blocked dates</span>
                        <x-icon name="calendar-x" class="h-5 w-5 text-gold-hairline" />
                    </div>
                    <div class="flex flex-col gap-1.5">
                        <span class="font-headline text-display-lg tabular-nums text-on-espresso">{{ number_format($stats['upcoming_blocked_dates']) }}</span>
                        <span class="font-body text-body-sm text-on-espresso-muted">Holds from today onward</span>
                    </div>
                </a>
            </div>
        </section>

        <div class="grid grid-cols-1 items-start gap-6 lg:grid-cols-12">
            <section class="flex flex-col gap-5 rounded-3xl border border-gold-hairline/25 bg-espresso-panel p-6 ledger-shadow lg:col-span-8" aria-labelledby="own-recent-bookings-heading">
                <div class="flex flex-col justify-between gap-3 border-b border-gold-hairline/20 pb-4 sm:flex-row sm:items-center">
                    <div class="flex flex-col gap-1">
                        <span class="font-eyebrow text-eyebrow uppercase text-on-espresso-muted">{{ $banquet->name }} ledger</span>
                        <h2 id="own-recent-bookings-heading" class="font-headline text-headline-md text-on-espresso">Recent bookings</h2>
                    </div>
                    <a href="{{ route('admin.bookings.index') }}" class="inline-flex min-h-11 items-center gap-1.5 font-label text-label-md text-marigold-gold hover:underline">
                        Manage all bookings
                        <x-icon name="arrow-right" class="h-4 w-4" />
                    </a>
                </div>

                @if ($recentBookings->isEmpty())
                    <p class="font-body text-body-sm text-on-espresso-muted">No bookings for this venue yet.</p>
                @else
                    <div class="hidden overflow-x-auto md:block">
                        <table class="w-full border-collapse text-left">
                            <thead>
                                <tr class="border-b border-gold-hairline/20">
                                    <th class="py-3 pr-2 font-eyebrow text-eyebrow uppercase text-on-espresso-muted">Booking</th>
                                    <th class="px-2 py-3 font-eyebrow text-eyebrow uppercase text-on-espresso-muted">Guest</th>
                                    <th class="px-2 py-3 font-eyebrow text-eyebrow uppercase text-on-espresso-muted">Event date</th>
                                    <th class="px-2 py-3 font-eyebrow text-eyebrow uppercase text-on-espresso-muted">Slot</th>
                                    <th class="px-2 py-3 font-eyebrow text-eyebrow uppercase text-on-espresso-muted">Status</th>
                                    <th class="py-3 pl-2 text-right font-eyebrow text-eyebrow uppercase text-on-espresso-muted">Total</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gold-hairline/15">
                                @foreach ($recentBookings as $booking)
                                    <tr class="transition-colors duration-state-change hover:bg-espresso/60">
                                        <td class="whitespace-nowrap py-3.5 pr-2 font-label text-label-md tabular-nums text-on-espresso">
                                            <a href="{{ route('admin.bookings.show', $booking) }}" class="hover:text-marigold-gold">{{ $booking->booking_code }}</a>
                                        </td>
                                        <td class="px-2 py-3.5 font-body text-body-sm text-on-espresso-muted">{{ $booking->customer_name }}</td>
                                        <td class="whitespace-nowrap px-2 py-3.5 font-body text-body-sm tabular-nums text-on-espresso-muted">{{ $booking->event_date->format('j M Y') }}</td>
                                        <td class="px-2 py-3.5 font-body text-body-sm text-on-espresso-muted">{{ $booking->slotLabel() }}</td>
                                        <td class="px-2 py-3.5"><x-admin.status-badge :status="$booking->status" /></td>
                                        <td class="whitespace-nowrap py-3.5 pl-2 text-right font-label text-label-md tabular-nums text-on-espresso">NPR {{ number_format((float) $booking->total_amount) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <div class="flex flex-col gap-3 md:hidden">
                        @foreach ($recentBookings as $booking)
                            <a href="{{ route('admin.bookings.show', $booking) }}" class="flex flex-col gap-2 rounded-2xl border border-gold-hairline/20 bg-espresso p-4">
                                <span class="flex items-center justify-between gap-2">
                                    <span class="font-label text-label-md tabular-nums text-on-espresso">{{ $booking->booking_code }}</span>
                                    <x-admin.status-badge :status="$booking->status" />
                                </span>
                                <span class="font-body text-body-sm tabular-nums text-on-espresso-muted">{{ $booking->customer_name }} · {{ $booking->event_date->format('j M Y') }} · {{ $booking->slotLabel() }}</span>
                                <span class="font-label text-label-md tabular-nums text-marigold-gold">NPR {{ number_format((float) $booking->total_amount) }}</span>
                            </a>
                        @endforeach
                    </div>
                @endif
            </section>

            <aside class="flex flex-col gap-6 lg:col-span-4">
                <section class="flex flex-col gap-4 rounded-3xl border border-gold-hairline/25 bg-espresso-panel p-6 ledger-shadow" aria-labelledby="own-upcoming-blocked-heading">
                    <div class="flex items-center justify-between gap-3">
                        <div class="flex flex-col gap-1">
                            <span class="font-eyebrow text-eyebrow uppercase text-on-espresso-muted">Calendar Holds</span>
                            <h2 id="own-upcoming-blocked-heading" class="font-headline text-headline-sm text-on-espresso">Upcoming blocked dates</h2>
                        </div>
                        <x-icon name="calendar-x" class="h-5 w-5 text-terracotta" />
                    </div>

                    @if ($upcomingBlockedDates->isEmpty())
                        <p class="font-body text-body-sm text-on-espresso-muted">No upcoming dates are blocked.</p>
                    @else
                        <ul class="flex flex-col divide-y divide-gold-hairline/15">
                            @foreach ($upcomingBlockedDates as $blockedDate)
                                <li class="flex items-start justify-between gap-3 py-3 first:pt-0 last:pb-0">
                                    <div class="flex min-w-0 flex-col gap-0.5">
                                        <span class="font-title text-title-md text-on-espresso">{{ $blockedDate->time_slot?->label() ?? 'Whole day' }}</span>
                                        <span class="font-body text-body-sm text-on-espresso-muted">{{ $blockedDate->reason ?: 'No reason provided' }}</span>
                                    </div>
                                    <span class="shrink-0 font-label text-label-md tabular-nums text-marigold-gold">{{ $blockedDate->date->format('j M') }}</span>
                                </li>
                            @endforeach
                        </ul>
                    @endif

                    <a href="{{ route('admin.blocked-dates.index') }}" class="flex min-h-11 items-center justify-center gap-2 rounded-full border border-gold-hairline/25 px-4 font-label text-label-md text-on-espresso-muted transition-colors duration-state-change hover:border-gold-hairline/55 hover:text-on-espresso">
                        <x-icon name="calendar-x" class="h-4 w-4 text-terracotta" />
                        Block a date
                    </a>
                </section>
            </aside>
        </div>
    @endif
@endsection
