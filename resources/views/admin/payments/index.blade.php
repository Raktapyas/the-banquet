@extends('layouts.admin')

@section('title', 'Payments')

@section('content')
    <div class="space-y-6">
        <div>
            <h1 class="font-display text-3xl font-semibold tracking-tight text-stone-900">Payments</h1>
            <p class="mt-1 text-sm text-stone-600">
                @if (auth()->user()->isSuperAdmin())
                    Payment attempts across every venue.
                @else
                    Payment attempts for your venue only.
                @endif
            </p>
        </div>

        <div class="flex flex-wrap gap-2" role="navigation" aria-label="Filter payments by status">
            <a
                href="{{ route('admin.payments.index') }}"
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
                    href="{{ route('admin.payments.index', ['status' => $option->value]) }}"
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
            @if ($payments->isEmpty())
                <div class="p-10 text-center">
                    <span class="mx-auto inline-flex h-12 w-12 items-center justify-center rounded-full bg-stone-100 text-stone-600">
                        <x-icon name="currency" class="h-6 w-6" />
                    </span>
                    <h2 class="mt-4 font-display text-xl font-semibold text-stone-900">No payments found</h2>
                    <p class="mx-auto mt-2 max-w-md text-sm text-stone-600">
                        {{ $status ? 'No payments match this status.' : 'Payment attempts will appear here once customers start paying online.' }}
                    </p>
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-stone-200 text-left text-sm">
                        <thead class="bg-stone-50 text-xs uppercase tracking-wide text-stone-500">
                            <tr>
                                <th class="px-4 py-3 font-semibold">Provider</th>
                                <th class="px-4 py-3 font-semibold">Amount</th>
                                <th class="px-4 py-3 font-semibold">Status</th>
                                <th class="px-4 py-3 font-semibold">Transaction reference</th>
                                <th class="px-4 py-3 font-semibold">Booking</th>
                                <th class="px-4 py-3 font-semibold">Venue</th>
                                <th class="px-4 py-3 font-semibold">Date</th>
                                <th class="px-4 py-3 font-semibold text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-stone-100">
                            @foreach ($payments as $payment)
                                <tr>
                                    <td class="whitespace-nowrap px-4 py-4 font-medium text-stone-900">{{ $payment->provider->label() }}</td>
                                    <td class="whitespace-nowrap px-4 py-4 font-medium text-stone-900">NPR {{ number_format((float) $payment->amount) }}</td>
                                    <td class="px-4 py-4"><x-admin.status-badge :status="$payment->status" /></td>
                                    <td class="px-4 py-4 text-xs text-stone-600">
                                        <span class="block break-all">{{ $payment->transaction_uuid ?: '—' }}</span>
                                        @if ($payment->provider_transaction_id)
                                            <span class="block break-all text-stone-500">Provider: {{ $payment->provider_transaction_id }}</span>
                                        @endif
                                    </td>
                                    <td class="whitespace-nowrap px-4 py-4">
                                        @if ($payment->booking)
                                            <a href="{{ route('admin.bookings.show', $payment->booking) }}" class="font-semibold text-brand-700 hover:text-brand-800">
                                                {{ $payment->booking->booking_code }}
                                            </a>
                                        @else
                                            <span class="text-stone-500">—</span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-4 text-stone-700">{{ $payment->banquet?->name }}</td>
                                    <td class="whitespace-nowrap px-4 py-4 text-stone-600">{{ $payment->created_at?->format('M j, Y') }}</td>
                                    <td class="px-4 py-4 text-right">
                                        <a href="{{ route('admin.payments.show', $payment) }}" class="inline-flex min-h-9 items-center rounded-lg px-2.5 text-sm font-semibold text-brand-700 hover:bg-brand-50">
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
            {{ $payments->links() }}
        </div>
    </div>
@endsection
