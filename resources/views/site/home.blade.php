@use('App\Enums\PackageType')

@extends('layouts.public')

@section('title', 'Banquet halls in Kathmandu Valley')

@php
    $packageTypes = [
        [
            'type' => PackageType::Wedding,
            'icon' => 'sparkles',
            'blurb' => 'Mandap, stage, catering, and the full celebration.',
        ],
        [
            'type' => PackageType::Party,
            'icon' => 'users',
            'blurb' => 'Birthdays, anniversaries, and receptions with flexible menus.',
        ],
        [
            'type' => PackageType::Corporate,
            'icon' => 'building',
            'blurb' => 'Conferences, trainings, and company dinners with AV setup.',
        ],
    ];

    $minPriceByType = $packages
        ->groupBy(fn ($package) => $package->type->value)
        ->map(fn ($group) => $group->min('price_per_plate'));
@endphp

@section('content')
    <section class="relative isolate overflow-hidden bg-brand-950 text-white">
        <div class="absolute inset-0 -z-10 bg-[radial-gradient(60%_60%_at_80%_10%,rgba(245,158,11,0.28),transparent)]"></div>
        <div class="absolute inset-0 -z-10 bg-[radial-gradient(50%_50%_at_10%_90%,rgba(190,18,60,0.25),transparent)]"></div>

        <div class="mx-auto max-w-6xl px-4 pb-16 pt-14 sm:px-6 sm:pb-24 sm:pt-20 lg:px-8">
            <p class="inline-flex items-center gap-2 rounded-full bg-white/10 px-3 py-1 text-xs font-medium tracking-wide text-amber-200 ring-1 ring-white/15">
                <x-icon name="map-pin" class="h-4 w-4" />
                Kathmandu Valley only
            </p>

            <h1 class="mt-5 max-w-3xl font-display text-4xl font-semibold leading-tight tracking-tight sm:text-5xl lg:text-6xl">
                Find a real banquet. Check the date. Book it.
            </h1>

            <p class="mt-5 max-w-xl text-base leading-relaxed text-stone-200 sm:text-lg">
                Compare banquet halls and packages across Kathmandu, Lalitpur, and Bhaktapur — then reserve without an account.
            </p>

            <form method="GET" action="{{ route('banquets.index') }}" class="mt-8 rounded-2xl bg-white p-4 text-stone-900 shadow-xl ring-1 ring-black/5 sm:p-5">
                <div class="grid gap-4 sm:grid-cols-[1fr_1fr_auto] sm:items-end">
                    <div>
                        <label for="hero-district" class="block text-xs font-semibold uppercase tracking-wide text-stone-500">District</label>
                        <select id="hero-district" name="district" class="mt-1.5 block min-h-12 w-full rounded-xl border-stone-300 bg-white text-base focus:border-brand-500 focus:ring-brand-500">
                            <option value="">All districts</option>
                            @foreach ($districtCards as $card)
                                <option value="{{ $card['district']->value }}">{{ $card['district']->label() }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="hero-capacity" class="block text-xs font-semibold uppercase tracking-wide text-stone-500">Guests</label>
                        <select id="hero-capacity" name="min_capacity" class="mt-1.5 block min-h-12 w-full rounded-xl border-stone-300 bg-white text-base focus:border-brand-500 focus:ring-brand-500">
                            <option value="">Any capacity</option>
                            @foreach ([200, 400, 600, 800] as $capacity)
                                <option value="{{ $capacity }}">{{ $capacity }}+ guests</option>
                            @endforeach
                        </select>
                    </div>

                    <button type="submit" class="inline-flex min-h-12 items-center justify-center gap-2 rounded-xl bg-brand-700 px-6 text-base font-semibold text-white shadow-sm transition hover:bg-brand-800">
                        Browse venues
                        <x-icon name="arrow-right" class="h-5 w-5" />
                    </button>
                </div>
            </form>
        </div>
    </section>

    <section class="mx-auto max-w-6xl px-4 py-12 sm:px-6 sm:py-16 lg:px-8" aria-labelledby="districts-heading">
        <div class="flex flex-col gap-2 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <p class="text-xs font-semibold uppercase tracking-widest text-brand-700">Three districts, one valley</p>
                <h2 id="districts-heading" class="mt-2 font-display text-3xl font-semibold text-stone-900 sm:text-4xl">Explore by district</h2>
            </div>
            <a href="{{ route('banquets.index') }}" class="inline-flex min-h-11 items-center gap-1.5 text-sm font-semibold text-brand-700">
                All venues
                <x-icon name="arrow-right" class="h-4 w-4" />
            </a>
        </div>

        <div class="mt-6 grid gap-4 sm:grid-cols-3">
            @foreach ($districtCards as $card)
                @php
                    $accent = match ($card['district']) {
                        \App\Enums\District::Kathmandu => [
                            'wash' => 'bg-amber-100',
                            'icon' => 'bg-amber-500 text-white',
                            'text' => 'text-amber-800',
                            'blurb' => "The capital's banquet halls and hotels.",
                        ],
                        \App\Enums\District::Lalitpur => [
                            'wash' => 'bg-emerald-100',
                            'icon' => 'bg-emerald-600 text-white',
                            'text' => 'text-emerald-800',
                            'blurb' => 'Patan, Kupondole, and the southern valley.',
                        ],
                        \App\Enums\District::Bhaktapur => [
                            'wash' => 'bg-rose-100',
                            'icon' => 'bg-rose-600 text-white',
                            'text' => 'text-rose-800',
                            'blurb' => 'Heritage courtyards and garden venues.',
                        ],
                    };
                @endphp

                <a
                    href="{{ route('banquets.index', ['district' => $card['district']->value]) }}"
                    class="group relative flex flex-col justify-between overflow-hidden rounded-2xl bg-white p-6 shadow-sm ring-1 ring-stone-200 transition hover:-translate-y-0.5 hover:shadow-md"
                >
                    <span class="absolute right-0 top-0 h-24 w-24 rounded-bl-full {{ $accent['wash'] }}" aria-hidden="true"></span>

                    <div class="relative">
                        <span class="inline-flex h-11 w-11 items-center justify-center rounded-xl {{ $accent['icon'] }}">
                            <x-icon name="map-pin" class="h-5 w-5" />
                        </span>
                        <h3 class="mt-4 font-display text-2xl font-semibold text-stone-900">{{ $card['district']->label() }}</h3>
                        <p class="mt-1 text-sm text-stone-600">{{ $accent['blurb'] }}</p>
                    </div>

                    <div class="relative mt-6 flex items-center justify-between gap-3">
                        <span class="text-sm font-semibold {{ $accent['text'] }}">
                            {{ $card['count'] }} approved {{ \Illuminate\Support\Str::plural('venue', $card['count']) }}
                        </span>
                        <span class="inline-flex h-9 w-9 items-center justify-center rounded-full {{ $accent['wash'] }} {{ $accent['text'] }}">
                            <x-icon name="arrow-right" class="h-4 w-4" />
                        </span>
                    </div>
                </a>
            @endforeach
        </div>
    </section>

    <section class="bg-white py-12 sm:py-16" aria-labelledby="venues-heading">
        <div class="mx-auto max-w-6xl px-4 sm:px-6 lg:px-8">
            <div class="flex flex-col gap-2 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-widest text-brand-700">Recently approved</p>
                    <h2 id="venues-heading" class="mt-2 font-display text-3xl font-semibold text-stone-900 sm:text-4xl">Venues on The Banquet</h2>
                </div>
                <a href="{{ route('banquets.index') }}" class="inline-flex min-h-11 items-center gap-1.5 text-sm font-semibold text-brand-700">
                    Browse all venues
                    <x-icon name="arrow-right" class="h-4 w-4" />
                </a>
            </div>

            @if ($featuredBanquets->isEmpty())
                <div class="mt-6 rounded-2xl border border-dashed border-stone-300 bg-stone-50 p-8 text-center sm:p-10">
                    <span class="mx-auto inline-flex h-12 w-12 items-center justify-center rounded-full bg-white text-brand-700 ring-1 ring-stone-200">
                        <x-icon name="shield-check" class="h-6 w-6" />
                    </span>
                    <h3 class="mt-4 font-display text-xl font-semibold text-stone-900">Venues are being verified</h3>
                    <p class="mx-auto mt-2 max-w-md text-sm leading-relaxed text-stone-600">
                        We publish a venue only after its capacity, pricing, and location are checked. Approved venues will appear here soon.
                    </p>
                    <div class="mt-5 flex flex-col justify-center gap-2 sm:flex-row">
                        <a href="{{ route('banquets.index') }}" class="inline-flex min-h-11 items-center justify-center rounded-xl bg-brand-700 px-5 text-sm font-semibold text-white hover:bg-brand-800">
                            Browse venues
                        </a>
                        <a href="{{ route('contact') }}" class="inline-flex min-h-11 items-center justify-center rounded-xl px-5 text-sm font-semibold text-brand-700 ring-1 ring-stone-300 hover:bg-white">
                            Contact us
                        </a>
                    </div>
                </div>
            @else
                <div class="mt-6 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($featuredBanquets as $banquet)
                        <x-venue-card :banquet="$banquet" />
                    @endforeach
                </div>
            @endif
        </div>
    </section>

    <section class="mx-auto max-w-6xl px-4 py-12 sm:px-6 sm:py-16 lg:px-8" aria-labelledby="packages-heading">
        <div class="max-w-2xl">
            <p class="text-xs font-semibold uppercase tracking-widest text-brand-700">Wedding · Party · Corporate</p>
            <h2 id="packages-heading" class="mt-2 font-display text-3xl font-semibold text-stone-900 sm:text-4xl">Packages for every occasion</h2>
            <p class="mt-3 text-base leading-relaxed text-stone-600">
                Every booking pairs a venue with a package. Prices are per plate, and the hall charge is waived when a package includes the hall.
            </p>
        </div>

        <div class="mt-6 grid gap-4 sm:grid-cols-3">
            @foreach ($packageTypes as $packageType)
                @php
                    $fromPrice = $minPriceByType[$packageType['type']->value] ?? null;
                @endphp

                <article class="flex flex-col rounded-2xl bg-white p-6 shadow-sm ring-1 ring-stone-200">
                    <span class="inline-flex h-11 w-11 items-center justify-center rounded-xl bg-brand-50 text-brand-700 ring-1 ring-brand-100">
                        <x-icon :name="$packageType['icon']" class="h-5 w-5" />
                    </span>
                    <h3 class="mt-4 font-display text-xl font-semibold text-stone-900">{{ $packageType['type']->label() }}</h3>
                    <p class="mt-2 flex-1 text-sm leading-relaxed text-stone-600">{{ $packageType['blurb'] }}</p>
                    <p class="mt-4 text-sm font-semibold text-brand-700">
                        @if ($fromPrice !== null)
                            From NPR {{ number_format((float) $fromPrice) }} per plate
                        @else
                            Available at selected venues
                        @endif
                    </p>
                </article>
            @endforeach
        </div>

        @if ($packages->isNotEmpty())
            <div class="mt-10">
                <h3 class="font-display text-2xl font-semibold text-stone-900">Sample packages</h3>
                <div class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($packages as $package)
                        <x-package-card :package="$package" :show-venue="true" />
                    @endforeach
                </div>
            </div>
        @endif
    </section>

    @if ($gallery->isNotEmpty())
        <section class="bg-white py-12 sm:py-16" aria-labelledby="gallery-heading">
            <div class="mx-auto max-w-6xl px-4 sm:px-6 lg:px-8">
                <p class="text-xs font-semibold uppercase tracking-widest text-brand-700">A look inside</p>
                <h2 id="gallery-heading" class="mt-2 font-display text-3xl font-semibold text-stone-900 sm:text-4xl">Gallery preview</h2>

                <div class="mt-6 grid grid-cols-2 gap-3 sm:grid-cols-3">
                    @foreach ($gallery as $image)
                        <a href="{{ route('banquets.show', $image->banquet) }}" class="group relative block overflow-hidden rounded-xl bg-stone-100 ring-1 ring-stone-200">
                            <img
                                src="{{ $image->url() }}"
                                alt="{{ $image->alt_text ?: 'Photo of '.$image->banquet->name }}"
                                width="600"
                                height="450"
                                loading="lazy"
                                decoding="async"
                                class="aspect-[4/3] h-full w-full object-cover transition duration-500 group-hover:scale-105"
                            >
                            <span class="pointer-events-none absolute inset-x-0 bottom-0 bg-gradient-to-t from-black/70 to-transparent p-3 text-xs font-semibold text-white">
                                {{ $image->banquet->name }}
                            </span>
                        </a>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    <section class="mx-auto max-w-6xl px-4 py-12 sm:px-6 sm:py-16 lg:px-8" aria-labelledby="contact-cta-heading">
        <div class="relative overflow-hidden rounded-3xl bg-brand-900 px-6 py-10 text-white sm:px-10 sm:py-12">
            <div class="absolute -right-16 -top-16 h-56 w-56 rounded-full bg-amber-400/20 blur-2xl" aria-hidden="true"></div>

            <div class="relative grid gap-6 lg:grid-cols-[1.5fr_1fr] lg:items-center">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-widest text-amber-300">Need help choosing?</p>
                    <h2 id="contact-cta-heading" class="mt-2 font-display text-3xl font-semibold sm:text-4xl">
                        Let's plan the right venue for your day.
                    </h2>
                    <p class="mt-3 max-w-xl text-sm leading-relaxed text-stone-200 sm:text-base">
                        Call or message us and we'll help you compare capacity, price, and available dates across the valley.
                    </p>
                </div>

                <div class="flex flex-col gap-3 sm:flex-row lg:flex-col">
                    @if ($contactLinks['tel'] ?? null)
                        <a href="{{ $contactLinks['tel'] }}" class="inline-flex min-h-12 items-center justify-center gap-2 rounded-xl bg-amber-400 px-5 text-base font-semibold text-brand-950 shadow-sm hover:bg-amber-300">
                            <x-icon name="phone" class="h-5 w-5" />
                            Call now
                        </a>
                    @endif
                    <a href="{{ route('contact') }}" class="inline-flex min-h-12 items-center justify-center gap-2 rounded-xl bg-white/10 px-5 text-base font-semibold text-white ring-1 ring-white/20 hover:bg-white/15">
                        Contact us
                        <x-icon name="arrow-right" class="h-4 w-4" />
                    </a>
                </div>
            </div>
        </div>
    </section>
@endsection
