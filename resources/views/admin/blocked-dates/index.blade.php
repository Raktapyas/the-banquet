@extends('layouts.admin')

@section('title', 'Blocked dates')

@section('content')
    <div class="space-y-6">
        <div>
            <h1 class="font-display text-3xl font-semibold tracking-tight text-stone-900">Blocked dates</h1>
            <p class="mt-1 text-sm text-stone-600">Block a whole date or a single day/evening slot so it cannot be booked.</p>
        </div>

        <section class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-stone-200 sm:p-6" aria-labelledby="block-date-heading">
            <h2 id="block-date-heading" class="font-display text-xl font-semibold text-stone-900">Block a date</h2>

            @if ($banquets->isEmpty())
                <p class="mt-4 rounded-xl bg-amber-50 px-4 py-3 text-sm text-amber-800 ring-1 ring-amber-200">
                    No venue is assigned to your account, so there is nothing to block.
                </p>
            @else
                <form method="POST" action="{{ route('admin.blocked-dates.store') }}" class="mt-5 grid gap-5 sm:grid-cols-2 lg:grid-cols-4 lg:items-end">
                    @csrf

                    <div>
                        <label for="banquet_id" class="block text-sm font-medium text-stone-700">Venue <span class="text-rose-600">*</span></label>
                        @if (auth()->user()->isSuperAdmin())
                            <select id="banquet_id" name="banquet_id" required class="mt-1.5 block min-h-11 w-full rounded-lg border-stone-300 bg-white text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                                @foreach ($banquets as $banquetOption)
                                    <option value="{{ $banquetOption->getKey() }}" @selected((int) old('banquet_id', $selectedBanquet?->getKey()) === $banquetOption->getKey())>
                                        {{ $banquetOption->name }}
                                    </option>
                                @endforeach
                            </select>
                        @else
                            <input type="hidden" name="banquet_id" value="{{ $selectedBanquet?->getKey() }}">
                            <p class="mt-1.5 flex min-h-11 items-center rounded-lg bg-stone-50 px-3 text-sm font-medium text-stone-800 ring-1 ring-stone-200">
                                {{ $selectedBanquet?->name }}
                            </p>
                        @endif
                        <x-input-error :messages="$errors->get('banquet_id')" class="mt-1" />
                    </div>

                    <div>
                        <label for="date" class="block text-sm font-medium text-stone-700">Date <span class="text-rose-600">*</span></label>
                        <input id="date" name="date" type="date" required min="{{ now()->toDateString() }}" value="{{ old('date') }}" class="mt-1.5 block min-h-11 w-full rounded-lg border-stone-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                        <x-input-error :messages="$errors->get('date')" class="mt-1" />
                    </div>

                    <div>
                        <label for="time_slot" class="block text-sm font-medium text-stone-700">Time slot</label>
                        <select id="time_slot" name="time_slot" class="mt-1.5 block min-h-11 w-full rounded-lg border-stone-300 bg-white text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                            <option value="">Whole day</option>
                            @foreach (App\Enums\TimeSlot::cases() as $slot)
                                <option value="{{ $slot->value }}" @selected(old('time_slot') === $slot->value)>{{ $slot->label() }}</option>
                            @endforeach
                        </select>
                        <x-input-error :messages="$errors->get('time_slot')" class="mt-1" />
                    </div>

                    <div>
                        <label for="reason" class="block text-sm font-medium text-stone-700">Reason</label>
                        <input id="reason" name="reason" type="text" value="{{ old('reason') }}" placeholder="Optional note" class="mt-1.5 block min-h-11 w-full rounded-lg border-stone-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                        <x-input-error :messages="$errors->get('reason')" class="mt-1" />
                    </div>

                    <div class="sm:col-span-2 lg:col-span-4">
                        <button type="submit" class="inline-flex min-h-11 items-center justify-center gap-2 rounded-lg bg-brand-700 px-5 text-sm font-semibold text-white hover:bg-brand-800">
                            <x-icon name="calendar" class="h-4 w-4" />
                            Block date
                        </button>
                    </div>
                </form>
            @endif
        </section>

        <section class="overflow-hidden rounded-2xl bg-white shadow-sm ring-1 ring-stone-200" aria-labelledby="blocked-list-heading">
            <div class="border-b border-stone-100 p-5 sm:p-6">
                <h2 id="blocked-list-heading" class="font-display text-xl font-semibold text-stone-900">Blocked dates list</h2>
            </div>

            @if ($blockedDates->isEmpty())
                <p class="p-6 text-sm text-stone-600">No dates are blocked yet.</p>
            @else
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-stone-200 text-left text-sm">
                        <thead class="bg-stone-50 text-xs uppercase tracking-wide text-stone-500">
                            <tr>
                                <th class="px-4 py-3 font-semibold">Date</th>
                                <th class="px-4 py-3 font-semibold">Venue</th>
                                <th class="px-4 py-3 font-semibold">Slot</th>
                                <th class="px-4 py-3 font-semibold">Reason</th>
                                <th class="px-4 py-3 font-semibold">Blocked by</th>
                                <th class="px-4 py-3 font-semibold text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-stone-100">
                            @foreach ($blockedDates as $blockedDate)
                                <tr>
                                    <td class="whitespace-nowrap px-4 py-4 font-semibold text-stone-900">{{ $blockedDate->date->format('M j, Y') }}</td>
                                    <td class="px-4 py-4 text-stone-700">{{ $blockedDate->banquet?->name }}</td>
                                    <td class="px-4 py-4 text-stone-700">{{ $blockedDate->time_slot?->label() ?? 'Whole day' }}</td>
                                    <td class="px-4 py-4 text-stone-600">{{ $blockedDate->reason ?: '—' }}</td>
                                    <td class="px-4 py-4 text-stone-600">{{ $blockedDate->createdBy?->name ?? '—' }}</td>
                                    <td class="px-4 py-4 text-right">
                                        <form method="POST" action="{{ route('admin.blocked-dates.destroy', $blockedDate) }}" onsubmit="return confirm('Remove this blocked date?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="inline-flex min-h-9 items-center rounded-lg px-2.5 text-sm font-semibold text-rose-700 hover:bg-rose-50">
                                                Remove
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
            {{ $blockedDates->links() }}
        </div>
    </div>
@endsection
