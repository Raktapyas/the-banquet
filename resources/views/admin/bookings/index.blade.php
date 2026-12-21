@extends('layouts.admin')

@section('title', 'Bookings')

@section('content')
    <div class="flex flex-col gap-6">
        <div class="flex flex-col gap-2 border-b border-gold-hairline/25 pb-6">
            <span class="font-eyebrow text-eyebrow uppercase text-marigold-gold">Ledger</span>
            <h1 class="font-headline text-headline-lg-mobile text-on-espresso md:text-headline-lg">Bookings</h1>
            <p class="max-w-prose font-body text-body-md text-on-espresso-muted">
                @if (auth()->user()->isSuperAdmin())
                    Every booking across all venues.
                @else
                    Bookings for your venue only.
                @endif
            </p>
        </div>

        <div class="flex flex-wrap gap-2" role="navigation" aria-label="Filter bookings by status">
            <a
                href="{{ route('admin.bookings.index') }}"
                @class([
                    'inline-flex min-h-11 items-center rounded-full border px-4 font-label text-label-md transition-colors duration-state-change',
                    'border-marigold-gold bg-marigold-gold text-on-marigold-gold' => $status === null,
                    'border-gold-hairline/25 bg-espresso-panel text-on-espresso-muted hover:border-gold-hairline/55 hover:text-on-espresso' => $status !== null,
                ])
            >
                All
            </a>
            @foreach ($statuses as $option)
                <a
                    href="{{ route('admin.bookings.index', ['status' => $option->value]) }}"
                    @class([
                        'inline-flex min-h-11 items-center rounded-full border px-4 font-label text-label-md transition-colors duration-state-change',
                        'border-marigold-gold bg-marigold-gold text-on-marigold-gold' => $status === $option,
                        'border-gold-hairline/25 bg-espresso-panel text-on-espresso-muted hover:border-gold-hairline/55 hover:text-on-espresso' => $status !== $option,
                    ])
                >
                    {{ $option->label() }}
                </a>
            @endforeach
        </div>

        <div class="overflow-hidden rounded-3xl border border-gold-hairline/25 bg-espresso-panel ledger-shadow">
            @if ($bookings->isEmpty())
                <div class="flex flex-col items-center p-10 text-center">
                    <span class="inline-flex h-12 w-12 items-center justify-center rounded-full border border-gold-hairline/35 bg-espresso text-marigold-gold">
                        <x-icon name="clock" class="h-6 w-6" />
                    </span>
                    <h2 class="mt-4 font-headline text-headline-sm text-on-espresso">No bookings found</h2>
                    <p class="mx-auto mt-2 max-w-md font-body text-body-sm text-on-espresso-muted">
                        {{ $status ? 'No bookings match this status.' : 'Bookings will appear here once customers start reserving.' }}
                    </p>
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="min-w-full border-collapse text-left">
                        <thead>
                            <tr class="border-b border-gold-hairline/20">
                                <th class="py-3.5 pl-6 pr-3 font-eyebrow text-eyebrow uppercase text-on-espresso-muted">Booking</th>
                                <th class="px-3 py-3.5 font-eyebrow text-eyebrow uppercase text-on-espresso-muted">Venue</th>
                                <th class="px-3 py-3.5 font-eyebrow text-eyebrow uppercase text-on-espresso-muted">Customer</th>
                                <th class="px-3 py-3.5 font-eyebrow text-eyebrow uppercase text-on-espresso-muted">Event</th>
                                <th class="px-3 py-3.5 font-eyebrow text-eyebrow uppercase text-on-espresso-muted">Total</th>
                                <th class="px-3 py-3.5 font-eyebrow text-eyebrow uppercase text-on-espresso-muted">Status</th>
                                <th class="py-3.5 pl-3 pr-6 text-right font-eyebrow text-eyebrow uppercase text-on-espresso-muted">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gold-hairline/15">
                            @foreach ($bookings as $booking)
                                <tr class="transition-colors duration-state-change hover:bg-espresso/50">
                                    <td class="whitespace-nowrap py-4 pl-6 pr-3">
                                        <a href="{{ route('admin.bookings.show', $booking) }}" class="font-label text-label-md tabular-nums text-on-espresso hover:text-marigold-gold">{{ $booking->booking_code }}</a>
                                        <p class="mt-0.5 font-body text-body-sm text-on-espresso-muted">{{ $booking->package_name }}</p>
                                    </td>
                                    <td class="px-3 py-4 font-body text-body-sm text-on-espresso">{{ $booking->banquet?->name }}</td>
                                    <td class="px-3 py-4">
                                        <p class="font-title text-title-md leading-snug text-on-espresso">{{ $booking->customer_name }}</p>
                                        <p class="font-body text-body-sm tabular-nums text-on-espresso-muted">{{ $booking->customer_phone }}</p>
                                    </td>
                                    <td class="whitespace-nowrap px-3 py-4">
                                        <p class="font-body text-body-sm tabular-nums text-on-espresso">{{ $booking->event_date->format('M j, Y') }} · {{ $booking->slotLabel() }}</p>
                                        <p class="font-body text-body-sm tabular-nums text-on-espresso-muted">{{ number_format($booking->guest_count) }} guests</p>
                                    </td>
                                    <td class="whitespace-nowrap px-3 py-4 font-label text-label-md tabular-nums text-on-espresso">NPR {{ number_format((float) $booking->total_amount) }}</td>
                                    <td class="px-3 py-4"><x-admin.status-badge :status="$booking->status" /></td>
                                    <td class="py-4 pl-3 pr-6 text-right">
                                        <a href="{{ route('admin.bookings.show', $booking) }}" class="inline-flex min-h-9 items-center rounded-full border border-gold-hairline/25 px-3.5 font-label text-label-md text-on-espresso transition-colors duration-state-change hover:border-gold-hairline/55">
                                            View
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>

        <div>
            {{ $bookings->links('admin.partials.pagination') }}
        </div>
    </div>
@endsection
