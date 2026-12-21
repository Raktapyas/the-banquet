@extends('layouts.admin')

@section('title', 'Dashboard')

@section('content')
    <div class="space-y-8">
        <div>
            <h1 class="font-display text-3xl font-semibold tracking-tight text-stone-900">Dashboard</h1>
            <p class="mt-1 text-sm text-stone-600">Welcome back, {{ auth()->user()->name }}.</p>
        </div>

        @if ($isSuperAdmin)
            <section aria-labelledby="platform-stats-heading">
                <h2 id="platform-stats-heading" class="sr-only">Platform overview</h2>
                <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    <div class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-stone-200">
                        <p class="text-xs font-semibold uppercase tracking-wide text-stone-500">Pending venues</p>
                        <p class="mt-2 font-display text-3xl font-semibold text-amber-700">{{ number_format($stats['pending_venues']) }}</p>
                        <a href="{{ route('admin.banquets.index', ['status' => 'pending']) }}" class="mt-3 inline-flex min-h-9 items-center gap-1 text-sm font-semibold text-brand-700">
                            Review approvals
                            <x-icon name="arrow-right" class="h-4 w-4" />
                        </a>
                    </div>
                    <div class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-stone-200">
                        <p class="text-xs font-semibold uppercase tracking-wide text-stone-500">Approved venues</p>
                        <p class="mt-2 font-display text-3xl font-semibold text-emerald-700">{{ number_format($stats['approved_venues']) }}</p>
                        <a href="{{ route('admin.banquets.index', ['status' => 'approved']) }}" class="mt-3 inline-flex min-h-9 items-center gap-1 text-sm font-semibold text-brand-700">
                            View venues
                            <x-icon name="arrow-right" class="h-4 w-4" />
                        </a>
                    </div>
                    <div class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-stone-200">
                        <p class="text-xs font-semibold uppercase tracking-wide text-stone-500">Pending bookings</p>
                        <p class="mt-2 font-display text-3xl font-semibold text-sky-700">{{ number_format($stats['pending_bookings']) }}</p>
                        <a href="{{ route('admin.bookings.index') }}" class="mt-3 inline-flex min-h-9 items-center gap-1 text-sm font-semibold text-brand-700">
                            Manage bookings
                            <x-icon name="arrow-right" class="h-4 w-4" />
                        </a>
                    </div>
                    <div class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-stone-200">
                        <p class="text-xs font-semibold uppercase tracking-wide text-stone-500">Successful payments</p>
                        <p class="mt-2 font-display text-2xl font-semibold text-stone-900">NPR {{ number_format((float) $stats['successful_payments']) }}</p>
                        <a href="{{ route('admin.payments.index', ['status' => 'success']) }}" class="mt-3 inline-flex min-h-9 items-center gap-1 text-sm font-semibold text-brand-700">
                            Payment records
                            <x-icon name="arrow-right" class="h-4 w-4" />
                        </a>
                    </div>
                </div>
            </section>

            <section aria-labelledby="share-site-heading" class="flex flex-col gap-5 rounded-2xl bg-white p-5 shadow-sm ring-1 ring-stone-200 sm:flex-row sm:items-center sm:p-6">
                <x-qr-code :text="route('home')" label="QR code for the public site" class="h-40 w-40 shrink-0" />
                <div>
                    <p class="text-xs font-semibold uppercase tracking-widest text-brand-700">Share The Banquet</p>
                    <h2 id="share-site-heading" class="mt-1 font-display text-xl font-semibold text-stone-900">QR code for the public site</h2>
                    <p class="mt-2 max-w-xl text-sm leading-relaxed text-stone-600">
                        Add this code to flyers, cards, and venue signage so guests can open The Banquet on their phones.
                    </p>
                    <p class="mt-2 text-sm font-semibold text-stone-700">{{ route('home') }}</p>
                </div>
            </section>

            <section aria-labelledby="pending-venues-heading" class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-stone-200 sm:p-6">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h2 id="pending-venues-heading" class="font-display text-xl font-semibold text-stone-900">Venue approvals</h2>
                        <p class="mt-1 text-sm text-stone-600">New venues stay hidden from the public site until approved.</p>
                    </div>
                    <a href="{{ route('admin.banquets.index', ['status' => 'pending']) }}" class="inline-flex min-h-11 items-center gap-1.5 rounded-lg px-3 text-sm font-semibold text-brand-700 hover:bg-brand-50">
                        All pending venues
                        <x-icon name="arrow-right" class="h-4 w-4" />
                    </a>
                </div>

                @forelse ($pendingVenues as $venue)
                    <div class="mt-4 flex flex-col gap-4 rounded-xl border border-stone-200 p-4 sm:flex-row sm:items-center sm:justify-between">
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <a href="{{ route('admin.banquets.edit', $venue) }}" class="font-semibold text-stone-900 hover:text-brand-700">{{ $venue->name }}</a>
                                <x-district-badge :district="$venue->district" />
                            </div>
                            <p class="mt-1 text-sm text-stone-600">
                                {{ $venue->area ? $venue->area.', ' : '' }}{{ $venue->district->label() }} · Up to {{ number_format($venue->capacity) }} guests
                            </p>
                        </div>
                        <div class="flex flex-wrap items-center gap-2">
                            <a href="{{ route('admin.banquets.edit', $venue) }}" class="inline-flex min-h-11 items-center justify-center rounded-lg bg-white px-4 text-sm font-semibold text-stone-700 ring-1 ring-stone-300 hover:bg-stone-50">
                                Edit
                            </a>
                            <form method="POST" action="{{ route('admin.banquets.approve', $venue) }}">
                                @csrf
                                <button type="submit" class="inline-flex min-h-11 items-center justify-center rounded-lg bg-emerald-600 px-4 text-sm font-semibold text-white hover:bg-emerald-700">
                                    Approve
                                </button>
                            </form>
                            <form method="POST" action="{{ route('admin.banquets.reject', $venue) }}">
                                @csrf
                                <button type="submit" class="inline-flex min-h-11 items-center justify-center rounded-lg bg-white px-4 text-sm font-semibold text-rose-700 ring-1 ring-rose-200 hover:bg-rose-50">
                                    Reject
                                </button>
                            </form>
                        </div>
                    </div>
                @empty
                    <p class="mt-4 rounded-xl border border-dashed border-stone-300 bg-stone-50 p-6 text-center text-sm text-stone-600">
                        No venues are waiting for approval.
                    </p>
                @endforelse
            </section>

            <section aria-labelledby="recent-bookings-heading" class="rounded-2xl bg-white shadow-sm ring-1 ring-stone-200">
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-stone-100 p-5 sm:p-6">
                    <h2 id="recent-bookings-heading" class="font-display text-xl font-semibold text-stone-900">Recent bookings</h2>
                    <a href="{{ route('admin.bookings.index') }}" class="inline-flex min-h-11 items-center gap-1.5 rounded-lg px-3 text-sm font-semibold text-brand-700 hover:bg-brand-50">
                        All bookings
                        <x-icon name="arrow-right" class="h-4 w-4" />
                    </a>
                </div>

                @if ($recentBookings->isEmpty())
                    <p class="p-6 text-sm text-stone-600">No bookings yet.</p>
                @else
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-stone-200 text-left text-sm">
                            <thead class="bg-stone-50 text-xs uppercase tracking-wide text-stone-500">
                                <tr>
                                    <th class="px-4 py-3 font-semibold">Booking</th>
                                    <th class="px-4 py-3 font-semibold">Venue</th>
                                    <th class="px-4 py-3 font-semibold">Customer</th>
                                    <th class="px-4 py-3 font-semibold">Event</th>
                                    <th class="px-4 py-3 font-semibold">Status</th>
                                    <th class="px-4 py-3 font-semibold">Total</th>
                                    <th class="px-4 py-3 font-semibold"><span class="sr-only">View</span></th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-stone-100">
                                @foreach ($recentBookings as $booking)
                                    <tr>
                                        <td class="whitespace-nowrap px-4 py-3 font-semibold text-stone-900">{{ $booking->booking_code }}</td>
                                        <td class="px-4 py-3 text-stone-700">{{ $booking->banquet?->name }}</td>
                                        <td class="px-4 py-3 text-stone-700">{{ $booking->customer_name }}</td>
                                        <td class="whitespace-nowrap px-4 py-3 text-stone-700">
                                            {{ $booking->event_date->format('M j, Y') }} · {{ $booking->slotLabel() }}
                                        </td>
                                        <td class="px-4 py-3"><x-admin.status-badge :status="$booking->status" /></td>
                                        <td class="whitespace-nowrap px-4 py-3 font-medium text-stone-900">NPR {{ number_format((float) $booking->total_amount) }}</td>
                                        <td class="px-4 py-3 text-right">
                                            <a href="{{ route('admin.bookings.show', $booking) }}" class="inline-flex min-h-9 items-center rounded-lg px-2 text-sm font-semibold text-brand-700 hover:bg-brand-50">View</a>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </section>
        @elseif (! $banquet)
            <div class="rounded-2xl border border-dashed border-stone-300 bg-white p-8 text-center">
                <span class="mx-auto inline-flex h-12 w-12 items-center justify-center rounded-full bg-amber-50 text-amber-700 ring-1 ring-amber-200">
                    <x-icon name="shield-check" class="h-6 w-6" />
                </span>
                <h2 class="mt-4 font-display text-xl font-semibold text-stone-900">No venue linked yet</h2>
                <p class="mx-auto mt-2 max-w-md text-sm text-stone-600">
                    Your account is not linked to a venue. Contact the platform owner to assign your banquet.
                </p>
            </div>
        @else
            <section class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-stone-200 sm:p-6" aria-labelledby="venue-summary-heading">
                <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-widest text-brand-700">Your venue</p>
                        <div class="mt-1 flex flex-wrap items-center gap-2">
                            <h2 id="venue-summary-heading" class="font-display text-2xl font-semibold text-stone-900">{{ $banquet->name }}</h2>
                            <x-admin.status-badge :status="$banquet->status" />
                        </div>
                        <div class="mt-2 flex flex-wrap items-center gap-2 text-sm text-stone-600">
                            <x-district-badge :district="$banquet->district" />
                            <span>{{ $banquet->area ? $banquet->area.', ' : '' }}{{ $banquet->district->label() }}</span>
                            <span>· Up to {{ number_format($banquet->capacity) }} guests</span>
                        </div>
                    </div>

                    <div class="flex flex-wrap gap-2">
                        @if ($banquet->isApproved())
                            <a href="{{ route('banquets.show', $banquet) }}" class="inline-flex min-h-11 items-center gap-1.5 rounded-lg bg-white px-4 text-sm font-semibold text-brand-700 ring-1 ring-stone-300 hover:bg-stone-50">
                                View public page
                                <x-icon name="arrow-up-right" class="h-4 w-4" />
                            </a>
                        @endif
                        <a href="{{ route('admin.banquets.edit', $banquet) }}" class="inline-flex min-h-11 items-center rounded-lg bg-brand-700 px-4 text-sm font-semibold text-white hover:bg-brand-800">
                            Edit venue
                        </a>
                    </div>
                </div>

                @unless ($banquet->isApproved())
                    <p class="mt-4 rounded-xl bg-amber-50 px-4 py-3 text-sm text-amber-800 ring-1 ring-amber-200">
                        This venue is not publicly visible until a super admin approves it.
                    </p>
                @endunless
            </section>

            <section aria-labelledby="venue-stats-heading">
                <h2 id="venue-stats-heading" class="sr-only">Venue overview</h2>
                <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    <div class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-stone-200">
                        <p class="text-xs font-semibold uppercase tracking-wide text-stone-500">Pending bookings</p>
                        <p class="mt-2 font-display text-3xl font-semibold text-amber-700">{{ number_format($stats['pending_bookings']) }}</p>
                        <a href="{{ route('admin.bookings.index') }}" class="mt-3 inline-flex min-h-9 items-center gap-1 text-sm font-semibold text-brand-700">
                            Manage bookings
                            <x-icon name="arrow-right" class="h-4 w-4" />
                        </a>
                    </div>
                    <div class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-stone-200">
                        <p class="text-xs font-semibold uppercase tracking-wide text-stone-500">Total bookings</p>
                        <p class="mt-2 font-display text-3xl font-semibold text-stone-900">{{ number_format($stats['bookings']) }}</p>
                        <a href="{{ route('admin.bookings.index') }}" class="mt-3 inline-flex min-h-9 items-center gap-1 text-sm font-semibold text-brand-700">
                            View all
                            <x-icon name="arrow-right" class="h-4 w-4" />
                        </a>
                    </div>
                    <div class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-stone-200">
                        <p class="text-xs font-semibold uppercase tracking-wide text-stone-500">Successful payments</p>
                        <p class="mt-2 font-display text-2xl font-semibold text-emerald-700">NPR {{ number_format((float) $stats['successful_payments']) }}</p>
                        <a href="{{ route('admin.payments.index') }}" class="mt-3 inline-flex min-h-9 items-center gap-1 text-sm font-semibold text-brand-700">
                            Payment records
                            <x-icon name="arrow-right" class="h-4 w-4" />
                        </a>
                    </div>
                    <div class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-stone-200">
                        <p class="text-xs font-semibold uppercase tracking-wide text-stone-500">Packages</p>
                        <p class="mt-2 font-display text-3xl font-semibold text-stone-900">{{ number_format($stats['active_packages']) }} <span class="text-base font-medium text-stone-500">/ {{ number_format($stats['packages']) }} active</span></p>
                        <a href="{{ route('admin.packages.index') }}" class="mt-3 inline-flex min-h-9 items-center gap-1 text-sm font-semibold text-brand-700">
                            Manage packages
                            <x-icon name="arrow-right" class="h-4 w-4" />
                        </a>
                    </div>
                    <div class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-stone-200">
                        <p class="text-xs font-semibold uppercase tracking-wide text-stone-500">Gallery images</p>
                        <p class="mt-2 font-display text-3xl font-semibold text-stone-900">{{ number_format($stats['gallery']) }}</p>
                        <a href="{{ route('admin.gallery.index') }}" class="mt-3 inline-flex min-h-9 items-center gap-1 text-sm font-semibold text-brand-700">
                            Manage gallery
                            <x-icon name="arrow-right" class="h-4 w-4" />
                        </a>
                    </div>
                    <div class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-stone-200">
                        <p class="text-xs font-semibold uppercase tracking-wide text-stone-500">Upcoming blocked dates</p>
                        <p class="mt-2 font-display text-3xl font-semibold text-stone-900">{{ number_format($stats['upcoming_blocked_dates']) }}</p>
                        <a href="{{ route('admin.blocked-dates.index') }}" class="mt-3 inline-flex min-h-9 items-center gap-1 text-sm font-semibold text-brand-700">
                            Manage calendar
                            <x-icon name="arrow-right" class="h-4 w-4" />
                        </a>
                    </div>
                </div>
            </section>

            <div class="grid gap-6 lg:grid-cols-3">
                <section aria-labelledby="own-recent-bookings-heading" class="rounded-2xl bg-white shadow-sm ring-1 ring-stone-200 lg:col-span-2">
                    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-stone-100 p-5">
                        <h2 id="own-recent-bookings-heading" class="font-display text-xl font-semibold text-stone-900">Recent bookings</h2>
                        <a href="{{ route('admin.bookings.index') }}" class="inline-flex min-h-10 items-center gap-1.5 rounded-lg px-3 text-sm font-semibold text-brand-700 hover:bg-brand-50">
                            All bookings
                            <x-icon name="arrow-right" class="h-4 w-4" />
                        </a>
                    </div>

                    @if ($recentBookings->isEmpty())
                        <p class="p-6 text-sm text-stone-600">No bookings for this venue yet.</p>
                    @else
                        <ul class="divide-y divide-stone-100">
                            @foreach ($recentBookings as $booking)
                                <li class="flex flex-col gap-2 p-5 sm:flex-row sm:items-center sm:justify-between">
                                    <div>
                                        <div class="flex flex-wrap items-center gap-2">
                                            <a href="{{ route('admin.bookings.show', $booking) }}" class="font-semibold text-stone-900 hover:text-brand-700">{{ $booking->booking_code }}</a>
                                            <x-admin.status-badge :status="$booking->status" />
                                        </div>
                                        <p class="mt-1 text-sm text-stone-600">
                                            {{ $booking->customer_name }} · {{ $booking->event_date->format('M j, Y') }} · {{ $booking->slotLabel() }}
                                        </p>
                                    </div>
                                    <p class="text-sm font-semibold text-stone-900">NPR {{ number_format((float) $booking->total_amount) }}</p>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </section>

                <section aria-labelledby="upcoming-blocked-heading" class="rounded-2xl bg-white shadow-sm ring-1 ring-stone-200">
                    <div class="border-b border-stone-100 p-5">
                        <h2 id="upcoming-blocked-heading" class="font-display text-xl font-semibold text-stone-900">Upcoming blocked dates</h2>
                    </div>

                    @if ($upcomingBlockedDates->isEmpty())
                        <p class="p-5 text-sm text-stone-600">No upcoming dates are blocked.</p>
                    @else
                        <ul class="divide-y divide-stone-100">
                            @foreach ($upcomingBlockedDates as $blockedDate)
                                <li class="p-5">
                                    <p class="font-semibold text-stone-900">{{ $blockedDate->date->format('M j, Y') }}</p>
                                    <p class="text-sm text-stone-600">{{ $blockedDate->time_slot?->label() ?? 'Whole day' }}{{ $blockedDate->reason ? ' · '.$blockedDate->reason : '' }}</p>
                                </li>
                            @endforeach
                        </ul>
                    @endif

                    <div class="border-t border-stone-100 p-5">
                        <a href="{{ route('admin.blocked-dates.index') }}" class="inline-flex min-h-11 w-full items-center justify-center rounded-lg bg-white px-4 text-sm font-semibold text-stone-700 ring-1 ring-stone-300 hover:bg-stone-50">
                            Manage blocked dates
                        </a>
                    </div>
                </section>
            </div>
        @endif
    </div>
@endsection
