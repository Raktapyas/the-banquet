@use('App\Enums\PackageType')

@extends('layouts.public')

@section('title', 'Banquet halls in Kathmandu Valley')

@section('meta_description', 'Compare banquet halls and packages across Kathmandu, Lalitpur, and Bhaktapur — check capacity, per-plate pricing, and available dates, then reserve without an account.')

@php
    $packageTypes = [
        [
            'type' => PackageType::Wedding,
            'eyebrow' => 'Wedding',
            'title' => 'Vivaha & Reception',
            'description' => 'Built for multi-ritual Nepali weddings, swayambar stages, and evening receptions.',
            'features' => [
                'Marigold and sindoor-draped mandap stage',
                '14-item Nepali and Newari buffet menu',
                'Bridal suite and dedicated parking',
            ],
            'cta' => 'Enquire for wedding',
        ],
        [
            'type' => PackageType::Party,
            'eyebrow' => 'Party',
            'title' => 'Bratabandha & Milestones',
            'description' => 'Warm family gatherings for pasni, bratabandha, anniversaries, and birthdays.',
            'features' => [
                'Flexible courtyard or indoor hall seating',
                'Live snack counters and welcome drinks',
                'Sound system and warm ambient lighting',
            ],
            'cta' => 'Enquire for party',
        ],
        [
            'type' => PackageType::Corporate,
            'eyebrow' => 'Corporate',
            'title' => 'Conferences & Galas',
            'description' => 'Turnkey halls for annual general meetings, product launches, and team dinners.',
            'features' => [
                'LED backdrop, podium, and wireless mics',
                'Hi-tea breaks and plated executive lunch',
                'VAT billing and a single-point coordinator',
            ],
            'cta' => 'Enquire for corporate',
        ],
    ];

    $minPriceByType = $packages
        ->groupBy(fn ($package) => $package->type->value)
        ->map(fn ($group) => $group->min('price_per_plate'));

    $totalVenues = $districtCards->sum('count');

    $districtImages = [
        'kathmandu' => asset('images/home/district-kathmandu.jpg'),
        'lalitpur' => asset('images/home/district-lalitpur.jpg'),
        'bhaktapur' => asset('images/home/district-bhaktapur.jpg'),
    ];

    $districtBlurbs = [
        'kathmandu' => 'The capital’s banquet halls, hotels, and heritage courtyards.',
        'lalitpur' => 'Patan, Kupondole, and the garden venues of the southern valley.',
        'bhaktapur' => 'Brick courtyards, riverside lawns, and ridge-top retreats.',
    ];

    $asymmetricVenues = $featuredBanquets->count() >= 6;
@endphp

@section('content')
    <section class="relative border-b border-gold-hairline/25 bg-espresso text-on-espresso" aria-labelledby="hero-heading">
        <div class="grid min-h-[660px] grid-cols-1 lg:grid-cols-12">
            <div class="flex items-center px-5 py-16 sm:px-6 lg:col-span-6 lg:py-20 lg:pl-12 lg:pr-12 xl:pl-28">
                <div class="flex w-full max-w-xl flex-col items-start gap-6">
                    <span class="inline-flex items-center gap-2 rounded-full border border-gold-hairline/40 bg-primary/60 px-3.5 py-1 font-label text-label-md text-on-espresso">
                        <span class="font-devanagari text-[14px] leading-none text-marigold-gold" lang="ne">स्वागतम्</span>
                        <span class="h-3 w-px bg-gold-hairline/50" aria-hidden="true"></span>
                        Kathmandu Valley only
                    </span>

                    <h1 id="hero-heading" class="font-headline text-display-lg-mobile text-on-espresso text-balance md:text-display-lg">
                        Find a real banquet. Check the date. Book it.
                    </h1>

                    <p class="font-body text-body-lg text-on-espresso/85 text-pretty">
                        Compare banquet halls and packages across Kathmandu, Lalitpur, and Bhaktapur — then reserve without an account.
                    </p>

                    <form method="GET" action="{{ route('banquets.index') }}" class="mt-2 grid w-full grid-cols-1 items-end gap-4 rounded-3xl border border-gold-hairline/40 bg-surface-container-low p-6 text-on-surface shadow-xl sm:grid-cols-2">
                        <div>
                            <label for="hero-district" class="flex flex-col gap-1">
                                <span class="pl-2 font-eyebrow text-eyebrow uppercase text-on-surface-variant">District</span>
                                <select id="hero-district" name="district" class="min-h-[48px] w-full rounded-full border border-outline-variant bg-surface px-4 py-2.5 font-body text-body-md text-on-surface focus:border-primary focus:ring-primary">
                                    <option value="">All Kathmandu Valley</option>
                                    @foreach ($districtCards as $card)
                                        <option value="{{ $card['district']->value }}">
                                            {{ $card['district']->label() }} ({{ $card['count'] }})
                                        </option>
                                    @endforeach
                                </select>
                            </label>
                        </div>

                        <div>
                            <label for="hero-capacity" class="flex flex-col gap-1">
                                <span class="pl-2 font-eyebrow text-eyebrow uppercase text-on-surface-variant">Guests</span>
                                <select id="hero-capacity" name="min_capacity" class="min-h-[48px] w-full rounded-full border border-outline-variant bg-surface px-4 py-2.5 font-body text-body-md text-on-surface focus:border-primary focus:ring-primary">
                                    <option value="">Any guest count</option>
                                    @foreach ([200, 400, 600, 800] as $capacity)
                                        <option value="{{ $capacity }}">{{ number_format($capacity) }}+ guests</option>
                                    @endforeach
                                </select>
                            </label>
                        </div>

                        <div class="sm:col-span-2">
                            <button type="submit" class="inline-flex min-h-12 w-full items-center justify-center gap-2 rounded-full bg-marigold-gold px-6 py-3 font-label text-label-lg text-on-marigold-gold transition-transform duration-state-change ease-state-change hover:-translate-y-0.5 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary">
                                Browse venues
                                <x-icon name="arrow-right" class="h-4 w-4" />
                            </button>
                        </div>
                    </form>

                    <div class="flex items-center gap-4 text-on-espresso/80">
                        <span class="font-body text-body-sm tabular-nums">{{ number_format($totalVenues) }} venues</span>
                        <span class="text-marigold-gold" aria-hidden="true">·</span>
                        <span class="font-body text-body-sm tabular-nums">3 districts</span>
                        <span class="text-marigold-gold" aria-hidden="true">·</span>
                        <span class="font-body text-body-sm">No account needed</span>
                    </div>
                </div>
            </div>

            <div class="relative min-h-[380px] overflow-hidden bg-espresso lg:col-span-6 lg:min-h-full">
                <img
                    src="{{ asset('images/home/hero-hall.jpg') }}"
                    alt="Chandelier-lit Nepali banquet hall interior in Kathmandu"
                    width="1376"
                    height="768"
                    fetchpriority="high"
                    decoding="async"
                    class="absolute inset-0 h-full w-full object-cover"
                >
                <div class="absolute inset-y-0 left-0 hidden w-24 bg-gradient-to-r from-espresso to-transparent lg:block" aria-hidden="true"></div>
            </div>
        </div>
    </section>

    @if ($featuredBanquets->isNotEmpty())
        <div class="overflow-hidden border-b border-outline-variant bg-surface-container py-3.5" aria-label="Featured venues ticker">
            <div class="marquee-track">
                @foreach ([0, 1] as $copy)
                    <div class="flex items-center gap-8 whitespace-nowrap pr-8 font-headline text-headline-sm text-primary" @if ($copy === 1) aria-hidden="true" @endif>
                        @foreach ($featuredBanquets as $banquet)
                            <span>{{ $banquet->name }}@if ($banquet->area) — {{ $banquet->area }}@endif</span>
                            <span class="text-marigold-gold" aria-hidden="true">·</span>
                        @endforeach
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    <section class="mx-auto max-w-7xl px-5 py-16 sm:px-6 sm:py-24 lg:px-8" aria-labelledby="districts-heading">
        <div class="mb-12 flex flex-col justify-between gap-6 md:flex-row md:items-end">
            <div class="flex flex-col gap-1">
                <span class="font-eyebrow text-eyebrow uppercase text-primary">Across the valley</span>
                <h2 id="districts-heading" class="font-headline text-headline-lg-mobile text-on-surface md:text-headline-lg">Explore by district</h2>
            </div>
            <p class="max-w-md font-body text-body-md text-on-surface-variant text-pretty md:text-right">
                Verified halls, heritage courtyards, and garden estates across all three districts.
            </p>
        </div>

        <div class="grid grid-cols-1 items-stretch gap-6 md:grid-cols-3">
            @foreach ($districtCards as $card)
                @php
                    $key = $card['district']->value;
                @endphp

                <a
                    href="{{ route('banquets.index', ['district' => $key]) }}"
                    class="group relative flex aspect-[3/4] min-w-0 flex-col justify-between overflow-hidden rounded-3xl border border-outline-variant bg-espresso p-4 transition-transform duration-card-reveal ease-card-reveal hover:-translate-y-1 hover:border-gold-hairline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary lg:p-6"
                >
                    <img
                        src="{{ $districtImages[$key] ?? $districtImages['kathmandu'] }}"
                        alt="Banquet venue in {{ $card['district']->label() }}"
                        width="1200"
                        height="896"
                        loading="lazy"
                        decoding="async"
                        class="absolute inset-0 h-full w-full object-cover transition-transform duration-card-reveal ease-card-reveal group-hover:scale-105"
                    >
                    <div class="absolute inset-0 bg-gradient-to-t from-espresso/90 via-espresso/30 to-espresso/15" aria-hidden="true"></div>

                    <div class="relative z-10 flex items-center justify-between">
                        <span class="inline-flex items-center rounded-full bg-marigold-gold px-3 py-1 font-label text-label-md tabular-nums text-on-marigold-gold">
                            {{ $card['count'] }} approved {{ \Illuminate\Support\Str::plural('venue', $card['count']) }}
                        </span>
                    </div>

                    <div class="relative z-10 flex items-end justify-between gap-3 lg:gap-4">
                        <div class="min-w-0">
                            <h3 class="font-headline text-headline-sm text-on-espresso lg:text-headline-md xl:text-headline-lg">{{ $card['district']->label() }}</h3>
                            <p class="mt-1 font-body text-body-sm text-on-espresso/80">{{ $districtBlurbs[$key] ?? '' }}</p>
                        </div>
                        <span class="inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-marigold-gold text-on-marigold-gold transition-transform duration-state-change group-hover:translate-x-1" aria-hidden="true">
                            <x-icon name="arrow-right" class="h-5 w-5" />
                        </span>
                    </div>
                </a>
            @endforeach
        </div>
    </section>

    <div class="mx-auto max-w-7xl px-5 sm:px-6 lg:px-8" aria-hidden="true">
        <div class="h-px bg-outline-variant/60"></div>
    </div>

    <section id="venues" class="mx-auto max-w-7xl px-5 py-16 sm:px-6 sm:py-24 lg:px-8" aria-labelledby="venues-heading">
        <div class="mb-12 flex flex-col justify-between gap-6 md:flex-row md:items-end">
            <div class="flex flex-col gap-1">
                <span class="font-eyebrow text-eyebrow uppercase text-primary">Curated directory</span>
                <h2 id="venues-heading" class="font-headline text-headline-lg-mobile text-on-surface md:text-headline-lg">Venues on The Banquet</h2>
            </div>

            <div class="flex flex-wrap items-center gap-2" role="group" aria-label="Filter venues by district">
                <a href="{{ route('banquets.index') }}" class="inline-flex min-h-11 items-center rounded-full bg-primary px-4 py-2 font-label text-label-md text-on-primary transition-colors duration-state-change">
                    All ({{ $totalVenues }})
                </a>
                @foreach ($districtCards as $card)
                    <a href="{{ route('banquets.index', ['district' => $card['district']->value]) }}" class="inline-flex min-h-11 items-center rounded-full border border-outline-variant bg-surface-container-low px-4 py-2 font-label text-label-md text-on-surface transition-colors duration-state-change hover:bg-surface-container">
                        {{ $card['district']->label() }}
                    </a>
                @endforeach
            </div>
        </div>

        @if ($featuredBanquets->isEmpty())
            <div class="rounded-3xl border border-dashed border-outline-variant bg-surface-container-low p-8 text-center sm:p-10">
                <span class="mx-auto inline-flex h-12 w-12 items-center justify-center rounded-full bg-surface text-primary ring-1 ring-outline-variant">
                    <x-icon name="shield-check" class="h-6 w-6" />
                </span>
                <h3 class="mt-4 font-headline text-headline-sm text-on-surface">Venues are being verified</h3>
                <p class="mx-auto mt-2 max-w-md font-body text-body-md text-on-surface-variant">
                    We publish a venue only after its capacity, pricing, and location are checked. Approved venues will appear here soon.
                </p>
                <div class="mt-6 flex flex-col justify-center gap-3 sm:flex-row">
                    <a href="{{ route('banquets.index') }}" class="inline-flex min-h-11 items-center justify-center rounded-full bg-marigold-gold px-5 font-label text-label-lg text-on-marigold-gold">
                        Browse venues
                    </a>
                    <a href="{{ route('contact') }}" class="inline-flex min-h-11 items-center justify-center rounded-full border border-outline-variant bg-surface px-5 font-label text-label-lg text-on-surface">
                        Contact us
                    </a>
                </div>
            </div>
        @else
            <div class="grid grid-cols-12 items-stretch gap-6">
                @foreach ($featuredBanquets as $index => $banquet)
                    @php
                        $isFeatured = $asymmetricVenues && $index === 0;
                        $isWide = $asymmetricVenues && $index === 5;
                        $span = $asymmetricVenues
                            ? ($isFeatured ? 'col-span-12 lg:col-span-8' : ($isWide ? 'col-span-12' : 'col-span-12 md:col-span-6 lg:col-span-4'))
                            : 'col-span-12 md:col-span-6 lg:col-span-4';

                        $cover = $banquet->coverImageUrl();
                        $minPrice = $banquet->active_packages_min_price_per_plate ?? null;
                        $priceLabel = $minPrice !== null
                            ? 'from NPR '.number_format((float) $minPrice).' / plate'
                            : ($banquet->price_range ?: 'Price on request');
                        $areaLabel = $banquet->area
                            ? $banquet->area.', '.$banquet->district->label()
                            : $banquet->district->label();
                        $titleSize = $isFeatured || $isWide ? 'text-headline-md' : 'text-headline-sm';
                        $aspect = $isFeatured ? 'aspect-[16/9]' : 'aspect-[16/10]';
                    @endphp

                    @if ($isWide)
                        <article class="{{ $span }} group grid grid-cols-1 overflow-hidden rounded-3xl border border-outline-variant bg-surface-container-low transition-transform duration-card-reveal ease-card-reveal hover:-translate-y-1 md:grid-cols-12">
                            <div class="relative min-h-[220px] overflow-hidden bg-surface-container md:col-span-5">
                                @if ($cover)
                                    <img
                                        src="{{ $cover }}"
                                        alt="Photo of {{ $banquet->name }}"
                                        width="800"
                                        height="500"
                                        loading="lazy"
                                        decoding="async"
                                        class="h-full w-full object-cover transition-transform duration-card-reveal ease-card-reveal group-hover:scale-105"
                                    >
                                @else
                                    <div class="flex h-full w-full items-center justify-center bg-gradient-to-br from-primary via-brand-800 to-terracotta">
                                        <span class="font-headline text-5xl font-semibold text-white/90">{{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($banquet->name, 0, 1)) }}</span>
                                    </div>
                                @endif
                                <span class="absolute left-4 top-4 inline-flex items-center rounded-full border border-outline-variant bg-surface/95 px-3.5 py-1 font-label text-label-md text-primary">
                                    {{ $banquet->district->label() }}
                                </span>
                            </div>

                            <div class="flex flex-col justify-between gap-4 p-6 md:col-span-7 md:p-8">
                                <div>
                                    <h3 class="font-headline text-headline-md text-on-surface">{{ $banquet->name }}</h3>
                                    <p class="mt-1 font-body text-body-md text-on-surface-variant">{{ $areaLabel }}</p>
                                </div>
                                <div class="flex flex-wrap items-center justify-between gap-3 border-t border-outline-variant pt-4">
                                    <div class="flex flex-wrap items-center gap-6">
                                        <span class="font-title text-title-lg text-primary tabular-nums">{{ $priceLabel }}</span>
                                        <span class="font-body text-body-sm text-on-surface-variant tabular-nums">Up to {{ number_format($banquet->capacity) }} guests</span>
                                    </div>
                                    <a href="{{ route('banquets.show', $banquet) }}" class="inline-flex min-h-11 items-center gap-1 font-label text-label-lg text-primary hover:underline">
                                        Check date
                                        <x-icon name="arrow-right" class="h-4 w-4" />
                                    </a>
                                </div>
                            </div>
                        </article>
                    @else
                        <article class="{{ $span }} group flex flex-col overflow-hidden rounded-3xl border border-outline-variant bg-surface-container-low transition-transform duration-card-reveal ease-card-reveal hover:-translate-y-1">
                            <div class="relative {{ $aspect }} overflow-hidden bg-surface-container">
                                @if ($cover)
                                    <img
                                        src="{{ $cover }}"
                                        alt="Photo of {{ $banquet->name }}"
                                        width="800"
                                        height="500"
                                        loading="lazy"
                                        decoding="async"
                                        class="h-full w-full object-cover transition-transform duration-card-reveal ease-card-reveal group-hover:scale-105"
                                    >
                                @else
                                    <div class="flex h-full w-full items-center justify-center bg-gradient-to-br from-primary via-brand-800 to-terracotta">
                                        <span class="font-headline text-5xl font-semibold text-white/90">{{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($banquet->name, 0, 1)) }}</span>
                                    </div>
                                @endif
                                <span class="absolute left-4 top-4 inline-flex items-center rounded-full border border-outline-variant bg-surface/95 px-3.5 py-1 font-label text-label-md text-primary">
                                    {{ $banquet->district->label() }}
                                </span>
                            </div>

                            <div class="flex flex-1 flex-col justify-between gap-4 p-6">
                                <div class="flex flex-col gap-1 sm:flex-row sm:items-start sm:justify-between">
                                    <div>
                                        <h3 class="font-headline {{ $titleSize }} text-on-surface">{{ $banquet->name }}</h3>
                                        <p class="mt-0.5 font-body text-body-sm text-on-surface-variant">{{ $areaLabel }}</p>
                                    </div>
                                    <span class="font-title {{ $isFeatured ? 'text-title-lg' : 'text-title-md' }} shrink-0 text-primary tabular-nums">{{ $priceLabel }}</span>
                                </div>

                                <div class="flex items-center justify-between gap-2 border-t border-outline-variant pt-4">
                                    <span class="inline-flex items-center gap-1.5 font-body text-body-sm text-on-surface-variant tabular-nums">
                                        <x-icon name="users" class="h-4 w-4 text-primary" />
                                        Up to {{ number_format($banquet->capacity) }} guests
                                    </span>
                                    <a href="{{ route('banquets.show', $banquet) }}" class="inline-flex min-h-11 items-center gap-1 font-label text-label-md text-primary hover:underline">
                                        Check date
                                        <x-icon name="arrow-right" class="h-4 w-4" />
                                    </a>
                                </div>
                            </div>
                        </article>
                    @endif
                @endforeach
            </div>
        @endif
    </section>

    <section class="border-y border-outline-variant bg-surface-container py-16 sm:py-24" aria-labelledby="packages-heading">
        <div class="mx-auto max-w-7xl px-5 sm:px-6 lg:px-8">
            <div class="mb-12 flex max-w-2xl flex-col gap-1">
                <span class="font-eyebrow text-eyebrow uppercase text-primary">Transparent per-plate pricing</span>
                <h2 id="packages-heading" class="font-headline text-headline-lg-mobile text-on-surface md:text-headline-lg">Packages for every occasion</h2>
            </div>

            <div class="grid grid-cols-1 items-stretch gap-6 md:grid-cols-3">
                @foreach ($packageTypes as $index => $packageType)
                    @php
                        $fromPrice = $minPriceByType[$packageType['type']->value] ?? null;
                        $isHighlighted = $index === 1;
                    @endphp

                    <article @class([
                        'flex h-full flex-col justify-between gap-6 rounded-3xl border bg-surface-container-low p-8',
                        'border-gold-hairline shadow-sm' => $isHighlighted,
                        'border-outline-variant' => ! $isHighlighted,
                    ])>
                        <div class="flex flex-col gap-4">
                            <header class="flex flex-col gap-1">
                                <span class="font-eyebrow text-eyebrow uppercase text-primary">{{ $packageType['eyebrow'] }}</span>
                                <h3 class="font-headline text-headline-md text-on-surface">{{ $packageType['title'] }}</h3>
                                <p class="font-title text-title-md text-primary tabular-nums">
                                    @if ($fromPrice !== null)
                                        Starting NPR {{ number_format((float) $fromPrice) }} / plate
                                    @else
                                        Available at selected venues
                                    @endif
                                </p>
                            </header>

                            <p class="font-body text-body-md text-on-surface-variant text-pretty">{{ $packageType['description'] }}</p>

                            <ul class="flex flex-col gap-2 border-t border-outline-variant pt-4">
                                @foreach ($packageType['features'] as $feature)
                                    <li class="flex items-start gap-2.5 font-body text-body-sm text-on-surface">
                                        <x-icon name="check" class="mt-0.5 h-4 w-4 shrink-0 text-primary" />
                                        <span>{{ $feature }}</span>
                                    </li>
                                @endforeach
                            </ul>
                        </div>

                        <a href="{{ route('contact', ['package' => $packageType['type']->value]) }}" @class([
                            'inline-flex min-h-11 items-center justify-center rounded-full px-5 py-2.5 font-label text-label-lg transition-transform duration-state-change',
                            'bg-marigold-gold text-on-marigold-gold hover:-translate-y-0.5' => $isHighlighted,
                            'border border-outline-variant bg-surface text-on-surface hover:bg-surface-container' => ! $isHighlighted,
                        ])>
                            {{ $packageType['cta'] }}
                        </a>
                    </article>
                @endforeach
            </div>
        </div>
    </section>

    <section class="mx-auto max-w-7xl px-5 py-16 sm:px-6 sm:py-24 lg:px-8" aria-labelledby="gallery-heading">
        <div class="mb-12 flex flex-col justify-between gap-6 md:flex-row md:items-end">
            <div class="flex flex-col gap-1">
                <span class="font-eyebrow text-eyebrow uppercase text-primary">Atmosphere &amp; craft</span>
                <h2 id="gallery-heading" class="font-headline text-headline-lg-mobile text-on-surface md:text-headline-lg">Gallery preview</h2>
            </div>
            <p class="max-w-md font-body text-body-md text-on-surface-variant md:text-right">
                Marigold garlands, carved courtyards, and golden-hour table settings.
            </p>
        </div>

        <div class="grid grid-cols-1 gap-4 md:grid-cols-12">
            <div class="aspect-[4/3] overflow-hidden rounded-3xl border border-outline-variant md:col-span-5">
                <img src="{{ asset('images/home/gallery-feast.jpg') }}" alt="Nepali banquet feast table setting with brassware" width="1200" height="896" loading="lazy" decoding="async" class="h-full w-full object-cover">
            </div>
            <div class="aspect-[3/4] overflow-hidden rounded-3xl border border-outline-variant md:col-span-3 md:row-span-2">
                <img src="{{ asset('images/home/gallery-marigold.jpg') }}" alt="Fresh marigold garlands and glowing brass oil lamps" width="896" height="1200" loading="lazy" decoding="async" class="h-full w-full object-cover">
            </div>
            <div class="aspect-[4/3] overflow-hidden rounded-3xl border border-outline-variant md:col-span-4">
                <img src="{{ asset('images/home/gallery-courtyard.jpg') }}" alt="Carved wooden Newari courtyard banquet setup" width="1200" height="896" loading="lazy" decoding="async" class="h-full w-full object-cover">
            </div>
            <div class="aspect-[16/9] overflow-hidden rounded-3xl border border-outline-variant md:col-span-5">
                <img src="{{ asset('images/home/gallery-garden.jpg') }}" alt="Golden-hour garden pavilion and floral arch" width="1376" height="768" loading="lazy" decoding="async" class="h-full w-full object-cover">
            </div>
            <div class="aspect-[16/9] overflow-hidden rounded-3xl border border-outline-variant md:col-span-4">
                <img src="{{ asset('images/home/gallery-hall.jpg') }}" alt="Chandelier-lit grand banquet hall interior" width="1376" height="768" loading="lazy" decoding="async" class="h-full w-full object-cover">
            </div>
        </div>
    </section>

    <section id="contact" class="border-t border-gold-hairline/40 bg-primary py-14 text-on-primary sm:py-16" aria-labelledby="contact-cta-heading">
        <div class="mx-auto flex max-w-7xl flex-col justify-between gap-8 px-5 sm:px-6 md:flex-row md:items-center lg:px-8">
            <div class="flex max-w-2xl flex-col gap-2">
                <span class="font-eyebrow text-eyebrow uppercase text-marigold-gold">Direct valley concierge</span>
                <h2 id="contact-cta-heading" class="font-headline text-headline-lg-mobile text-on-primary text-balance md:text-headline-lg">
                    Let’s plan the right venue for your day.
                </h2>
                <p class="font-body text-body-md text-on-primary/85">
                    Speak directly with our Kathmandu Valley team to check auspicious dates and lock in per-plate pricing.
                </p>
            </div>

            <div class="flex shrink-0 flex-wrap items-center gap-3">
                @if ($contactLinks['tel'] ?? null)
                    <a href="{{ $contactLinks['tel'] }}" class="inline-flex min-h-12 items-center justify-center gap-2 rounded-full bg-marigold-gold px-7 py-3 font-label text-label-lg text-on-marigold-gold transition-transform duration-state-change hover:-translate-y-0.5">
                        <x-icon name="phone" class="h-4 w-4" />
                        Call now
                    </a>
                @endif
                <a href="{{ route('contact') }}" class="inline-flex min-h-12 items-center justify-center rounded-full border border-gold-hairline bg-primary px-7 py-3 font-label text-label-lg text-on-primary transition-colors duration-state-change hover:bg-espresso/40">
                    Contact us
                </a>
            </div>
        </div>
    </section>
@endsection
