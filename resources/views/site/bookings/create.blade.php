@extends('layouts.public')

@section('title', 'Book '.$banquet->name)
@section('meta_description', 'Check availability and request a booking at '.$banquet->name.' in '.$banquet->district->label().', Kathmandu Valley.')

@section('content')
    @php
        $options = \App\Enums\SlotOption::cases();
        $oldSlot = old('slot', $selectedSlot?->value);
        $oldPackage = old('package_id', $selectedPackageId);
        $oldGuests = old('guest_count');
        $dateValue = old('event_date', $selectedDate->toDateString());
        $anySlotAvailable = in_array(true, $availability, true);

        $packagesForJs = $packages->map(fn ($package) => [
            'id' => $package->getKey(),
            'name' => $package->name,
            'rate' => (float) $package->price_per_plate,
            'includes_hall' => (bool) $package->includes_hall,
        ])->values();
    @endphp

    <nav aria-label="Breadcrumb" class="mx-auto max-w-6xl px-4 pt-6 text-sm text-stone-500 sm:px-6 lg:px-8">
        <ol class="flex flex-wrap items-center gap-1.5">
            <li><a href="{{ route('home') }}" class="inline-flex min-h-11 items-center rounded hover:text-brand-700">Home</a></li>
            <li aria-hidden="true">/</li>
            <li><a href="{{ route('banquets.index') }}" class="inline-flex min-h-11 items-center rounded hover:text-brand-700">Venues</a></li>
            <li aria-hidden="true">/</li>
            <li><a href="{{ route('banquets.show', $banquet) }}" class="inline-flex min-h-11 items-center rounded hover:text-brand-700">{{ $banquet->name }}</a></li>
            <li aria-hidden="true">/</li>
            <li class="truncate font-medium text-stone-700" aria-current="page">Book</li>
        </ol>
    </nav>

    <div class="mx-auto max-w-4xl px-4 py-6 sm:px-6 lg:px-8">
        <div class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-stone-200 sm:p-6">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-widest text-brand-700">Book this venue</p>
                    <h1 class="mt-1 font-display text-3xl font-semibold tracking-tight text-stone-900">{{ $banquet->name }}</h1>
                    <p class="mt-2 flex flex-wrap items-center gap-x-4 gap-y-1 text-sm text-stone-600">
                        <span class="inline-flex items-center gap-1.5">
                            <x-icon name="map-pin" class="h-4 w-4 text-stone-400" />
                            {{ $banquet->area ? $banquet->area.', ' : '' }}{{ $banquet->district->label() }}
                        </span>
                        <span class="inline-flex items-center gap-1.5">
                            <x-icon name="users" class="h-4 w-4 text-stone-400" />
                            Up to {{ number_format($banquet->capacity) }} guests
                        </span>
                        <span class="inline-flex items-center gap-1.5">
                            <x-icon name="currency" class="h-4 w-4 text-stone-400" />
                            Hall charge NPR {{ number_format((float) $banquet->hall_charge) }}
                        </span>
                    </p>
                </div>

                <x-district-badge :district="$banquet->district" />
            </div>
        </div>

        <div class="mt-6 rounded-2xl bg-white p-4 shadow-sm ring-1 ring-stone-200 sm:p-5">
            <form method="GET" action="{{ route('bookings.create', $banquet) }}">
                <label for="date" class="block text-sm font-semibold text-stone-800">1. Choose your event date</label>
                <div class="mt-1.5 flex flex-col gap-2 sm:flex-row">
                    <input
                        type="date"
                        id="date"
                        name="date"
                        value="{{ $dateValue }}"
                        min="{{ $minDate }}"
                        max="{{ $maxDate }}"
                        class="block min-h-12 w-full rounded-xl border-stone-300 bg-white text-base focus:border-brand-500 focus:ring-brand-500 sm:max-w-xs"
                    >
                    @if ($oldSlot)
                        <input type="hidden" name="slot" value="{{ $oldSlot }}">
                    @endif
                    @if ($oldPackage)
                        <input type="hidden" name="package" value="{{ $oldPackage }}">
                    @endif
                    <button type="submit" class="inline-flex min-h-12 items-center justify-center rounded-xl bg-brand-700 px-5 text-sm font-semibold text-white hover:bg-brand-800">
                        Check availability
                    </button>
                </div>
                <p class="mt-2 text-xs text-stone-500">
                    Showing availability for {{ $selectedDate->format('l, M j, Y') }}. Dates can be booked from today up to two years ahead.
                </p>
            </form>
        </div>

        @if ($errors->any())
            <div class="mt-6 rounded-xl bg-rose-50 p-4 text-sm text-rose-800 ring-1 ring-rose-200" role="alert">
                <p class="font-semibold">We couldn't complete your booking.</p>
                <ul class="mt-1 list-disc space-y-1 pl-5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @if ($packages->isEmpty())
            <div class="mt-6 rounded-2xl border border-dashed border-stone-300 bg-white p-6 text-center">
                <p class="font-display text-xl font-semibold text-stone-900">Online booking isn't open for this venue yet</p>
                <p class="mt-2 text-sm text-stone-600">
                    No active packages are published for {{ $banquet->name }} right now. Contact us and we'll help you plan your event.
                </p>
                <a href="{{ route('contact', ['venue' => $banquet->slug]) }}" class="mt-4 inline-flex min-h-12 items-center justify-center gap-2 rounded-xl bg-brand-700 px-5 text-sm font-semibold text-white hover:bg-brand-800">
                    Contact us
                    <x-icon name="arrow-right" class="h-4 w-4" />
                </a>
            </div>
        @else
            <form
                method="POST"
                action="{{ route('bookings.store', $banquet) }}"
                class="mt-6 space-y-6"
                x-data="{
                    packageId: '{{ $oldPackage }}',
                    guests: {{ (int) ($oldGuests ?: 0) }},
                    packages: @js($packagesForJs),
                    hallCharge: {{ (float) $banquet->hall_charge }},
                    get selectedPackage() {
                        return this.packages.find((pkg) => String(pkg.id) === String(this.packageId));
                    },
                    get total() {
                        const pkg = this.selectedPackage;
                        const guests = parseInt(this.guests, 10) || 0;
                        if (! pkg || guests < 1) {
                            return 0;
                        }
                        return guests * pkg.rate + (pkg.includes_hall ? 0 : this.hallCharge);
                    },
                    formatNpr(value) {
                        return 'NPR ' + Number(value || 0).toLocaleString('en-US', { maximumFractionDigits: 2 });
                    },
                }"
            >
                @csrf
                <input type="hidden" name="event_date" value="{{ $dateValue }}">

                <fieldset class="rounded-2xl bg-white p-4 shadow-sm ring-1 ring-stone-200 sm:p-5">
                    <legend class="sr-only">2. Time slot</legend>
                    <p class="font-display text-xl font-semibold text-stone-900" aria-hidden="true">2. Time slot</p>
                    <p class="mt-1 text-sm text-stone-600">
                        Availability for {{ $selectedDate->format('D, M j, Y') }}.
                    </p>

                    @unless ($anySlotAvailable)
                        <p class="mt-3 rounded-xl bg-rose-50 p-3 text-sm text-rose-800 ring-1 ring-rose-200" role="status">
                            Every slot is taken on this date. Choose another date above to see availability.
                        </p>
                    @endunless

                    <div class="mt-4 space-y-3">
                        @foreach ($options as $option)
                            @php($isAvailable = (bool) $availability[$option->value])
                            <label @class([
                                'flex min-h-14 items-start gap-3 rounded-xl p-4 ring-1 transition',
                                'cursor-pointer bg-white ring-stone-200 hover:ring-brand-300' => $isAvailable,
                                'cursor-not-allowed bg-stone-100 text-stone-500 ring-stone-200' => ! $isAvailable,
                            ])>
                                <input
                                    type="radio"
                                    name="slot"
                                    value="{{ $option->value }}"
                                    class="mt-0.5 h-5 w-5 border-stone-300 text-brand-700 focus:ring-brand-500 disabled:opacity-60"
                                    @checked($oldSlot === $option->value)
                                    @disabled(! $isAvailable)
                                    required
                                >
                                <span class="flex-1">
                                    <span class="flex flex-wrap items-center justify-between gap-2">
                                        <span class="font-semibold {{ $isAvailable ? 'text-stone-900' : 'text-stone-500' }}">{{ $option->label() }}</span>
                                        @if ($isAvailable)
                                            <span class="inline-flex items-center rounded-full bg-emerald-50 px-2.5 py-0.5 text-xs font-semibold text-emerald-800 ring-1 ring-inset ring-emerald-200">Available</span>
                                        @else
                                            <span class="inline-flex items-center rounded-full bg-stone-200 px-2.5 py-0.5 text-xs font-semibold text-stone-700 ring-1 ring-inset ring-stone-300">Unavailable</span>
                                        @endif
                                    </span>
                                    <span class="mt-0.5 block text-sm">
                                        @switch($option)
                                            @case(\App\Enums\SlotOption::Day)
                                                Daytime event slot.
                                                @break
                                            @case(\App\Enums\SlotOption::Evening)
                                                Evening event slot.
                                                @break
                                            @default
                                                Both the day and evening slots.
                                        @endswitch
                                    </span>
                                </span>
                            </label>
                        @endforeach
                    </div>
                    <x-input-error :messages="$errors->get('slot')" class="mt-2" />
                </fieldset>

                <fieldset class="rounded-2xl bg-white p-4 shadow-sm ring-1 ring-stone-200 sm:p-5">
                    <legend class="sr-only">3. Package</legend>
                    <p class="font-display text-xl font-semibold text-stone-900" aria-hidden="true">3. Choose a package</p>

                    <div class="mt-4 space-y-3">
                        @foreach ($packages as $package)
                            <label class="flex min-h-14 cursor-pointer items-start gap-3 rounded-xl bg-white p-4 ring-1 ring-stone-200 transition hover:ring-brand-300">
                                <input
                                    type="radio"
                                    name="package_id"
                                    value="{{ $package->getKey() }}"
                                    x-model="packageId"
                                    class="mt-0.5 h-5 w-5 border-stone-300 text-brand-700 focus:ring-brand-500"
                                    @checked((string) $oldPackage === (string) $package->getKey())
                                    required
                                >
                                <span class="flex-1">
                                    <span class="flex flex-wrap items-center justify-between gap-2">
                                        <span class="font-semibold text-stone-900">{{ $package->name }}</span>
                                        <span class="font-display text-lg font-semibold text-stone-900">
                                            NPR {{ number_format((float) $package->price_per_plate) }}
                                            <span class="text-xs font-normal text-stone-500">/ plate</span>
                                        </span>
                                    </span>
                                    <span class="mt-1 block text-sm text-stone-600">
                                        @if ($package->includes_hall)
                                            Hall charge included
                                        @else
                                            + NPR {{ number_format((float) $banquet->hall_charge) }} hall charge
                                        @endif
                                    </span>
                                </span>
                            </label>
                        @endforeach
                    </div>
                    <x-input-error :messages="$errors->get('package_id')" class="mt-2" />
                </fieldset>

                <div class="rounded-2xl bg-white p-4 shadow-sm ring-1 ring-stone-200 sm:p-5">
                    <label for="guest_count" class="block font-display text-xl font-semibold text-stone-900">4. Guests</label>
                    <input
                        type="number"
                        id="guest_count"
                        name="guest_count"
                        min="1"
                        max="{{ $banquet->capacity }}"
                        value="{{ $oldGuests }}"
                        x-model="guests"
                        inputmode="numeric"
                        class="mt-3 block min-h-12 w-full rounded-xl border-stone-300 bg-white text-base focus:border-brand-500 focus:ring-brand-500 sm:max-w-xs"
                        required
                    >
                    <p class="mt-1 text-xs text-stone-500">Up to {{ number_format($banquet->capacity) }} guests.</p>
                    <x-input-error :messages="$errors->get('guest_count')" class="mt-2" />
                </div>

                <div class="rounded-2xl bg-brand-50 p-4 ring-1 ring-brand-200 sm:p-5" aria-live="polite">
                    <p class="text-xs font-semibold uppercase tracking-widest text-brand-700">Estimated total</p>
                    <p class="mt-1 font-display text-2xl font-semibold text-stone-900" x-text="formatNpr(total)">NPR 0</p>
                    <p class="mt-1 text-xs text-stone-600">
                        Estimate only — the venue confirms the final amount after reviewing your request.
                    </p>
                </div>

                <fieldset class="rounded-2xl bg-white p-4 shadow-sm ring-1 ring-stone-200 sm:p-5">
                    <legend class="sr-only">5. Your details</legend>
                    <p class="font-display text-xl font-semibold text-stone-900" aria-hidden="true">5. Your details</p>
                    <p class="mt-1 text-sm text-stone-600">No account needed. The venue will contact you to confirm.</p>

                    <div class="mt-4 grid gap-4 sm:grid-cols-2">
                        <div class="sm:col-span-2">
                            <label for="customer_name" class="block text-sm font-semibold text-stone-800">Full name</label>
                            <input
                                type="text"
                                id="customer_name"
                                name="customer_name"
                                value="{{ old('customer_name') }}"
                                maxlength="120"
                                autocomplete="name"
                                class="mt-1.5 block min-h-12 w-full rounded-xl border-stone-300 bg-white text-base focus:border-brand-500 focus:ring-brand-500"
                                required
                            >
                            <x-input-error :messages="$errors->get('customer_name')" class="mt-2" />
                        </div>

                        <div>
                            <label for="customer_phone" class="block text-sm font-semibold text-stone-800">Phone number</label>
                            <input
                                type="tel"
                                id="customer_phone"
                                name="customer_phone"
                                value="{{ old('customer_phone') }}"
                                maxlength="30"
                                autocomplete="tel"
                                class="mt-1.5 block min-h-12 w-full rounded-xl border-stone-300 bg-white text-base focus:border-brand-500 focus:ring-brand-500"
                                required
                            >
                            <x-input-error :messages="$errors->get('customer_phone')" class="mt-2" />
                        </div>

                        <div>
                            <label for="customer_email" class="block text-sm font-semibold text-stone-800">Email <span class="font-normal text-stone-500">(optional)</span></label>
                            <input
                                type="email"
                                id="customer_email"
                                name="customer_email"
                                value="{{ old('customer_email') }}"
                                maxlength="190"
                                autocomplete="email"
                                class="mt-1.5 block min-h-12 w-full rounded-xl border-stone-300 bg-white text-base focus:border-brand-500 focus:ring-brand-500"
                            >
                            <x-input-error :messages="$errors->get('customer_email')" class="mt-2" />
                        </div>
                    </div>

                    <x-input-error :messages="$errors->get('event_date')" class="mt-2" />
                </fieldset>

                <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <a href="{{ route('banquets.show', $banquet) }}" class="inline-flex min-h-12 items-center justify-center rounded-xl px-4 text-sm font-semibold text-stone-700 ring-1 ring-stone-200 hover:bg-stone-50">
                        Back to venue
                    </a>
                    <button type="submit" class="inline-flex min-h-12 items-center justify-center gap-2 rounded-xl bg-brand-700 px-6 text-sm font-semibold text-white shadow-sm hover:bg-brand-800">
                        Request booking
                        <x-icon name="arrow-right" class="h-4 w-4" />
                    </button>
                </div>
            </form>
        @endif
    </div>
@endsection
