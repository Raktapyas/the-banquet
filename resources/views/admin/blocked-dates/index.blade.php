@extends('layouts.admin')

@section('title', 'Blocked dates')

@section('content')
    <div class="flex flex-col gap-6">
        <div class="flex flex-col gap-2 border-b border-gold-hairline/25 pb-6">
            <span class="font-eyebrow text-eyebrow uppercase text-marigold-gold">Calendar Holds</span>
            <h1 class="font-headline text-headline-lg-mobile text-on-espresso md:text-headline-lg">Blocked dates</h1>
            <p class="max-w-prose font-body text-body-md text-on-espresso-muted">Block a whole date or a single day/evening slot so it cannot be booked.</p>
        </div>

        <section class="rounded-3xl border border-gold-hairline/25 bg-espresso-panel p-5 ledger-shadow sm:p-6" aria-labelledby="block-date-heading">
            <div class="flex flex-col gap-1 border-b border-gold-hairline/20 pb-4">
                <span class="font-eyebrow text-eyebrow uppercase text-marigold-gold">New Hold</span>
                <h2 id="block-date-heading" class="font-headline text-headline-sm text-on-espresso">Block a date</h2>
            </div>

            @if ($banquets->isEmpty())
                <p class="mt-4 rounded-2xl border border-marigold-gold/35 bg-primary/25 px-4 py-3 font-body text-body-sm text-on-espresso-muted">
                    No venue is assigned to your account, so there is nothing to block.
                </p>
            @else
                <form method="POST" action="{{ route('admin.blocked-dates.store') }}" class="mt-5 grid gap-5 sm:grid-cols-2 lg:grid-cols-4 lg:items-end">
                    @csrf

                    <div>
                        <label for="banquet_id" class="block font-label text-label-md text-on-espresso-muted">Venue <span class="text-terracotta">*</span></label>
                        @if (auth()->user()->isSuperAdmin())
                            <select id="banquet_id" name="banquet_id" required class="mt-1.5 block min-h-11 w-full rounded-2xl border-gold-hairline/25 bg-espresso text-sm text-on-espresso shadow-sm focus:border-marigold-gold focus:ring-marigold-gold/25">
                                @foreach ($banquets as $banquetOption)
                                    <option value="{{ $banquetOption->getKey() }}" @selected((int) old('banquet_id', $selectedBanquet?->getKey()) === $banquetOption->getKey())>
                                        {{ $banquetOption->name }}
                                    </option>
                                @endforeach
                            </select>
                        @else
                            <input type="hidden" name="banquet_id" value="{{ $selectedBanquet?->getKey() }}">
                            <p class="mt-1.5 flex min-h-11 items-center rounded-2xl border border-gold-hairline/20 bg-espresso px-3 font-label text-label-md text-on-espresso">
                                {{ $selectedBanquet?->name }}
                            </p>
                        @endif
                        <x-input-error :messages="$errors->get('banquet_id')" class="mt-1 !text-terracotta" />
                    </div>

                    <div>
                        <label for="date" class="block font-label text-label-md text-on-espresso-muted">Date <span class="text-terracotta">*</span></label>
                        <input id="date" name="date" type="date" required min="{{ now()->toDateString() }}" value="{{ old('date') }}" class="mt-1.5 block min-h-11 w-full rounded-2xl border-gold-hairline/25 bg-espresso text-sm text-on-espresso shadow-sm focus:border-marigold-gold focus:ring-marigold-gold/25">
                        <x-input-error :messages="$errors->get('date')" class="mt-1 !text-terracotta" />
                    </div>

                    <div>
                        <label for="time_slot" class="block font-label text-label-md text-on-espresso-muted">Time slot</label>
                        <select id="time_slot" name="time_slot" class="mt-1.5 block min-h-11 w-full rounded-2xl border-gold-hairline/25 bg-espresso text-sm text-on-espresso shadow-sm focus:border-marigold-gold focus:ring-marigold-gold/25">
                            <option value="">Whole day</option>
                            @foreach (App\Enums\TimeSlot::cases() as $slot)
                                <option value="{{ $slot->value }}" @selected(old('time_slot') === $slot->value)>{{ $slot->label() }}</option>
                            @endforeach
                        </select>
                        <x-input-error :messages="$errors->get('time_slot')" class="mt-1 !text-terracotta" />
                    </div>

                    <div>
                        <label for="reason" class="block font-label text-label-md text-on-espresso-muted">Reason</label>
                        <input id="reason" name="reason" type="text" value="{{ old('reason') }}" placeholder="Optional note" class="mt-1.5 block min-h-11 w-full rounded-2xl border-gold-hairline/25 bg-espresso text-sm text-on-espresso placeholder:text-on-espresso-muted/45 shadow-sm focus:border-marigold-gold focus:ring-marigold-gold/25">
                        <x-input-error :messages="$errors->get('reason')" class="mt-1 !text-terracotta" />
                    </div>

                    <div class="sm:col-span-2 lg:col-span-4">
                        <button type="submit" class="inline-flex min-h-11 items-center justify-center gap-2 rounded-full bg-marigold-gold px-5 font-label text-label-md text-on-marigold-gold transition-transform duration-state-change hover:-translate-y-0.5 hover:brightness-105">
                            <x-icon name="calendar-x" class="h-4 w-4" />
                            Block date
                        </button>
                    </div>
                </form>
            @endif
        </section>

        <section class="overflow-hidden rounded-3xl border border-gold-hairline/25 bg-espresso-panel ledger-shadow" aria-labelledby="blocked-list-heading">
            <div class="flex flex-col gap-1 border-b border-gold-hairline/20 p-5 sm:p-6">
                <span class="font-eyebrow text-eyebrow uppercase text-on-espresso-muted">Holds</span>
                <h2 id="blocked-list-heading" class="font-headline text-headline-sm text-on-espresso">Blocked dates list</h2>
            </div>

            @if ($blockedDates->isEmpty())
                <p class="p-6 font-body text-body-sm text-on-espresso-muted">No dates are blocked yet.</p>
            @else
                <div class="overflow-x-auto">
                    <table class="min-w-full border-collapse text-left">
                        <thead>
                            <tr class="border-b border-gold-hairline/20">
                                <th class="py-3.5 pl-6 pr-3 font-eyebrow text-eyebrow uppercase text-on-espresso-muted">Date</th>
                                <th class="px-3 py-3.5 font-eyebrow text-eyebrow uppercase text-on-espresso-muted">Venue</th>
                                <th class="px-3 py-3.5 font-eyebrow text-eyebrow uppercase text-on-espresso-muted">Slot</th>
                                <th class="px-3 py-3.5 font-eyebrow text-eyebrow uppercase text-on-espresso-muted">Reason</th>
                                <th class="px-3 py-3.5 font-eyebrow text-eyebrow uppercase text-on-espresso-muted">Blocked by</th>
                                <th class="py-3.5 pl-3 pr-6 text-right font-eyebrow text-eyebrow uppercase text-on-espresso-muted">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gold-hairline/15">
                            @foreach ($blockedDates as $blockedDate)
                                <tr class="transition-colors duration-state-change hover:bg-espresso/50">
                                    <td class="whitespace-nowrap py-4 pl-6 pr-3 font-label text-label-md tabular-nums text-on-espresso">{{ $blockedDate->date->format('M j, Y') }}</td>
                                    <td class="px-3 py-4 font-body text-body-sm text-on-espresso">{{ $blockedDate->banquet?->name }}</td>
                                    <td class="px-3 py-4 font-body text-body-sm text-on-espresso">{{ $blockedDate->time_slot?->label() ?? 'Whole day' }}</td>
                                    <td class="px-3 py-4 font-body text-body-sm text-on-espresso-muted">{{ $blockedDate->reason ?: '—' }}</td>
                                    <td class="px-3 py-4 font-body text-body-sm text-on-espresso-muted">
                                        @if (auth()->user()->isSuperAdmin())
                                            {{ $blockedDate->createdBy?->name ?? '—' }}
                                        @else
                                            {{ $blockedDate->created_by === auth()->id() ? 'You' : 'The Banquet Team' }}
                                        @endif
                                    </td>
                                    <td class="py-4 pl-3 pr-6 text-right">
                                        <form method="POST" action="{{ route('admin.blocked-dates.destroy', $blockedDate) }}" onsubmit="return confirm('Remove this blocked date?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="inline-flex min-h-9 items-center rounded-full border border-terracotta/45 px-3.5 font-label text-label-md text-terracotta transition-colors duration-state-change hover:bg-terracotta/10">
                                                Release
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>

        <div>
            {{ $blockedDates->links('admin.partials.pagination') }}
        </div>
    </div>
@endsection
