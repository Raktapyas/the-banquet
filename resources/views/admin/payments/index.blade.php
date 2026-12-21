@extends('layouts.admin')

@section('title', 'Payments')

@section('content')
    <div class="flex flex-col gap-6">
        <div class="flex flex-col gap-2 border-b border-gold-hairline/25 pb-6">
            <span class="font-eyebrow text-eyebrow uppercase text-marigold-gold">Settlement Ledger</span>
            <h1 class="font-headline text-headline-lg-mobile text-on-espresso md:text-headline-lg">Payments</h1>
            <p class="max-w-prose font-body text-body-md text-on-espresso-muted">
                @if (auth()->user()->isSuperAdmin())
                    Payment attempts across every venue.
                @else
                    Payment attempts for your venue only.
                @endif
            </p>
        </div>

        <section aria-label="Payment overview" class="grid grid-cols-1 gap-5 md:grid-cols-3">
            <div class="flex flex-col gap-3 rounded-3xl border border-gold-hairline/25 bg-espresso-panel p-6 ledger-shadow">
                <span class="font-eyebrow text-eyebrow uppercase text-on-espresso-muted">Total attempts</span>
                <span class="font-headline text-display-lg tabular-nums text-on-espresso">{{ number_format($stats['total'] ?? 0) }}</span>
            </div>
            <div class="flex flex-col gap-3 rounded-3xl border border-marigold-gold/60 bg-primary/35 p-6 ledger-shadow">
                <span class="font-eyebrow text-eyebrow uppercase text-marigold-gold">Successful volume</span>
                <span class="flex flex-wrap items-baseline gap-2">
                    <span class="font-label text-label-md uppercase text-marigold-gold">NPR</span>
                    <span class="font-headline text-headline-md tabular-nums text-on-espresso">{{ number_format((float) ($stats['successful_amount'] ?? 0)) }}</span>
                </span>
            </div>
            <div class="flex flex-col gap-3 rounded-3xl border border-gold-hairline/25 bg-espresso-panel p-6 ledger-shadow">
                <span class="font-eyebrow text-eyebrow uppercase text-on-espresso-muted">Awaiting settlement</span>
                <span class="font-headline text-display-lg tabular-nums text-on-espresso">{{ number_format($stats['pending'] ?? 0) }}</span>
            </div>
        </section>

        <div class="flex flex-wrap gap-2" role="navigation" aria-label="Filter payments by status">
            <a
                href="{{ route('admin.payments.index') }}"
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
                    href="{{ route('admin.payments.index', ['status' => $option->value]) }}"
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
            @if ($payments->isEmpty())
                <div class="flex flex-col items-center p-10 text-center">
                    <span class="inline-flex h-12 w-12 items-center justify-center rounded-full border border-gold-hairline/35 bg-espresso text-marigold-gold">
                        <x-icon name="currency" class="h-6 w-6" />
                    </span>
                    <h2 class="mt-4 font-headline text-headline-sm text-on-espresso">No payments found</h2>
                    <p class="mx-auto mt-2 max-w-md font-body text-body-sm text-on-espresso-muted">
                        {{ $status ? 'No payments match this status.' : 'Payment attempts will appear here once customers start paying online.' }}
                    </p>
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="min-w-full border-collapse text-left">
                        <thead>
                            <tr class="border-b border-gold-hairline/20">
                                <th class="py-3.5 pl-6 pr-3 font-eyebrow text-eyebrow uppercase text-on-espresso-muted">Provider</th>
                                <th class="px-3 py-3.5 font-eyebrow text-eyebrow uppercase text-on-espresso-muted">Amount</th>
                                <th class="px-3 py-3.5 font-eyebrow text-eyebrow uppercase text-on-espresso-muted">Status</th>
                                <th class="px-3 py-3.5 font-eyebrow text-eyebrow uppercase text-on-espresso-muted">Transaction reference</th>
                                <th class="px-3 py-3.5 font-eyebrow text-eyebrow uppercase text-on-espresso-muted">Booking</th>
                                <th class="px-3 py-3.5 font-eyebrow text-eyebrow uppercase text-on-espresso-muted">Venue</th>
                                <th class="px-3 py-3.5 font-eyebrow text-eyebrow uppercase text-on-espresso-muted">Date</th>
                                <th class="py-3.5 pl-3 pr-6 text-right font-eyebrow text-eyebrow uppercase text-on-espresso-muted">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gold-hairline/15">
                            @foreach ($payments as $payment)
                                <tr class="transition-colors duration-state-change hover:bg-espresso/50">
                                    <td class="whitespace-nowrap py-4 pl-6 pr-3 font-label text-label-md text-on-espresso">{{ $payment->provider->label() }}</td>
                                    <td class="whitespace-nowrap px-3 py-4 font-label text-label-md tabular-nums text-on-espresso">NPR {{ number_format((float) $payment->amount) }}</td>
                                    <td class="px-3 py-4"><x-admin.status-badge :status="$payment->status" /></td>
                                    <td class="px-3 py-4 font-body text-body-sm text-on-espresso-muted">
                                        <span class="block break-all tabular-nums">{{ $payment->transaction_uuid ?: '—' }}</span>
                                        @if ($payment->provider_transaction_id)
                                            <span class="block break-all text-on-espresso-muted/75">Provider: {{ $payment->provider_transaction_id }}</span>
                                        @endif
                                    </td>
                                    <td class="whitespace-nowrap px-3 py-4">
                                        @if ($payment->booking)
                                            <a href="{{ route('admin.bookings.show', $payment->booking) }}" class="font-label text-label-md tabular-nums text-marigold-gold hover:underline">
                                                {{ $payment->booking->booking_code }}
                                            </a>
                                        @else
                                            <span class="text-on-espresso-muted">—</span>
                                        @endif
                                    </td>
                                    <td class="px-3 py-4 font-body text-body-sm text-on-espresso">{{ $payment->banquet?->name }}</td>
                                    <td class="whitespace-nowrap px-3 py-4 font-body text-body-sm tabular-nums text-on-espresso-muted">{{ $payment->created_at?->format('M j, Y') }}</td>
                                    <td class="py-4 pl-3 pr-6 text-right">
                                        <a href="{{ route('admin.payments.show', $payment) }}" class="inline-flex min-h-9 items-center rounded-full border border-gold-hairline/25 px-3.5 font-label text-label-md text-on-espresso transition-colors duration-state-change hover:border-gold-hairline/55">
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
            {{ $payments->links('admin.partials.pagination') }}
        </div>
    </div>
@endsection
