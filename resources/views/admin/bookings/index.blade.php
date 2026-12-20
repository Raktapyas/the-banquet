@extends('layouts.admin')

@section('title', 'Bookings')

@section('content')
    <div class="space-y-6">
        <div>
            <h1 class="font-display text-3xl font-semibold tracking-tight text-stone-900">Bookings</h1>
            <p class="mt-1 text-sm text-stone-600">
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
                    'inline-flex min-h-11 items-center rounded-full px-4 text-sm font-semibold ring-1 transition',
                    'bg-brand-800 text-white ring-brand-800' => $status === null,
                    'bg-white text-stone-700 ring-stone-200 hover:bg-stone-50' => $status !== null,
                ])
            >
                All
            </a>
            @foreach ($statuses as $option)
                <a
                    href="{{ route('admin.bookings.index', ['status' => $option->value]) }}"
                    @class([
                        'inline-flex min-h-11 items-center rounded-full px-4 text-sm font-semibold ring-1 transition',
                        'bg-brand-800 text-white ring-brand-800' => $status === $option,
                        'bg-white text-stone-700 ring-stone-200 hover:bg-stone-50' => $status !== $option,
                    ])
                >
                    {{ $option->label() }}
                </a>
            @endforeach
        </div>

        <div class="overflow-hidden rounded-2xl bg-white shadow-sm ring-1 ring-stone-200">
            @if ($bookings->isEmpty())
                <div class="p-10 text-center">
                    <span class="mx-auto inline-flex h-12 w-12 items-center justify-center rounded-full bg-stone-100 text-stone-600">
                        <x-icon name="clock" class="h-6 w-6" />
                    </span>
                    <h2 class="mt-4 font-display text-xl font-semibold text-stone-900">No bookings found</h2>
                    <p class="mx-auto mt-2 max-w-md text-sm text-stone-600">
                        {{ $status ? 'No bookings match this status.' : 'Bookings will appear here once customers start reserving.' }}
                    </p>
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-stone-200 text-left text-sm">
                        <thead class="bg-stone-50 text-xs uppercase tracking-wide text-stone-500">
                            <tr>
                                <th class="px-4 py-3 font-semibold">Booking</th>
                                <th class="px-4 py-3 font-semibold">Venue</th>
                                <th class="px-4 py-3 font-semibold">Customer</th>
                                <th class="px-4 py-3 font-semibold">Event</th>
                                <th class="px-4 py-3 font-semibold">Total</th>
                                <th class="px-4 py-3 font-semibold">Status</th>
                                <th class="px-4 py-3 font-semibold text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-stone-100">
                            @foreach ($bookings as $booking)
                                <tr>
                                    <td class="whitespace-nowrap px-4 py-4">
                                        <a href="{{ route('admin.bookings.show', $booking) }}" class="font-semibold text-stone-900 hover:text-brand-700">{{ $booking->booking_code }}</a>
                                        <p class="mt-0.5 text-xs text-stone-500">{{ $booking->package_name }}</p>
                                    </td>
                                    <td class="px-4 py-4 text-stone-700">{{ $booking->banquet?->name }}</td>
                                    <td class="px-4 py-4">
                                        <p class="font-medium text-stone-900">{{ $booking->customer_name }}</p>
                                        <p class="text-xs text-stone-500">{{ $booking->customer_phone }}</p>
                                    </td>
                                    <td class="whitespace-nowrap px-4 py-4 text-stone-700">
                                        <p>{{ $booking->event_date->format('M j, Y') }} · {{ $booking->slotLabel() }}</p>
                                        <p class="text-xs text-stone-500">{{ number_format($booking->guest_count) }} guests</p>
                                    </td>
                                    <td class="whitespace-nowrap px-4 py-4 font-medium text-stone-900">NPR {{ number_format((float) $booking->total_amount) }}</td>
                                    <td class="px-4 py-4"><x-admin.status-badge :status="$booking->status" /></td>
                                    <td class="px-4 py-4 text-right">
                                        <a href="{{ route('admin.bookings.show', $booking) }}" class="inline-flex min-h-9 items-center rounded-lg px-2.5 text-sm font-semibold text-brand-700 hover:bg-brand-50">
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
            {{ $bookings->links() }}
        </div>
    </div>
@endsection
