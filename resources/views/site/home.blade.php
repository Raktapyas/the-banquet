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
    $featuredCount = $featuredBanquets->count();
    $asymmetricVenues = $featuredCount >= 6;

    $districtCardsByKey = $districtCards->keyBy(fn (array $card) => $card['district']->value);
    $kathmanduCard = $districtCardsByKey['kathmandu'] ?? $districtCards->first();
    $lalitpurCard = $districtCardsByKey['lalitpur'] ?? null;
    $bhaktapurCard = $districtCardsByKey['bhaktapur'] ?? null;

    $districtImages = [
        'kathmandu' => asset('images/home/district-kathmandu.jpg'),
        'lalitpur' => asset('images/home/district-lalitpur.jpg'),
        'bhaktapur' => asset('images/home/district-bhaktapur.jpg'),
    ];

    $districtAlts = [
        'kathmandu' => 'Carved heritage banquet hall with chandeliers in Kathmandu',
        'lalitpur' => 'Marigold-draped garden pavilion in Lalitpur at dusk',
        'bhaktapur' => 'Red-brick Newari courtyard with a mountain ridge in Bhaktapur',
    ];

    $districtBlurbs = [
        'kathmandu' => 'The capital’s banquet halls, hotels, and heritage courtyards.',
        'lalitpur' => 'Garden estates and Patan courtyard pavilions.',
        'bhaktapur' => 'Brick courtyards and ridge-top heritage retreats.',
    ];

    $galleryImages = [
        [
            'file' => 'gallery-feast.jpg',
            'alt' => 'Traditional Nepali banquet feast brassware and copper serving vessels by candlelight',
            'classes' => 'col-span-2 min-h-[220px] rounded-tl-2xl rounded-bl-2xl md:col-span-5 md:row-span-2 md:min-h-0',
            'width' => 1200,
            'height' => 896,
        ],
        [
            'file' => 'gallery-marigold.jpg',
            'alt' => 'Fresh orange and gold marigold garlands beside glowing brass oil lamps',
            'classes' => 'col-span-1 min-h-[160px] md:col-span-3 md:row-span-1 md:min-h-0',
            'width' => 896,
            'height' => 1200,
        ],
        [
            'file' => 'gallery-courtyard.jpg',
            'alt' => 'Carved Newari red-brick courtyard set for a candlelit dinner',
            'classes' => 'col-span-1 min-h-[160px] rounded-tr-2xl md:col-span-4 md:row-span-1 md:min-h-0',
            'width' => 1200,
            'height' => 896,
        ],
        [
            'file' => 'gallery-garden.jpg',
            'alt' => 'Golden-hour garden pavilion draped with marigold garlands',
            'classes' => 'col-span-1 min-h-[160px] md:col-span-4 md:row-span-1 md:min-h-0',
            'width' => 1200,
            'height' => 896,
        ],
        [
            'file' => 'gallery-hall.jpg',
            'alt' => 'Grand chandelier-lit banquet hall set for an evening reception',
            'classes' => 'col-span-1 min-h-[160px] rounded-br-2xl md:col-span-3 md:row-span-1 md:min-h-0',
            'width' => 1376,
            'height' => 768,
        ],
    ];
@endphp

@section('content')
    <section class="relative isolate flex min-h-[620px] flex-col justify-end overflow-hidden bg-espresso-deep pb-10 pt-28 sm:min-h-[680px] lg:min-h-[760px] lg:pb-16 lg:pt-32" aria-labelledby="hero-heading">
        <img
            src="{{ asset('images/home/hero-hall.jpg') }}"
            alt="Heritage Newari courtyard banquet hall lit with marigold garlands and chandeliers at dusk in Kathmandu Valley"
            width="1376"
            height="768"
            fetchpriority="high"
            decoding="async"
            class="absolute inset-0 -z-20 h-full w-full scale-105 object-cover object-[72%_center] lg:object-center"
        >
        <div class="absolute inset-0 -z-10 bg-gradient-to-r from-espresso-deep via-espresso-deep/80 to-espresso-deep/20" aria-hidden="true"></div>
        <div class="absolute inset-x-0 bottom-0 -z-10 h-32 bg-gradient-to-t from-espresso-deep to-transparent lg:hidden" aria-hidden="true"></div>

        <div class="relative z-10 mx-auto w-full max-w-[1500px] px-4 sm:px-6 lg:px-12">
            <div class="glass-espresso hero-fade w-full max-w-2xl rounded-3xl p-6 sm:p-8 lg:p-10" style="--hero-delay: 100ms;">
                <span class="inline-flex items-center gap-2 rounded-full border border-gold-hairline/40 bg-espresso-deep/60 px-3.5 py-1 font-label text-label-md text-on-espresso">
                    <span class="font-devanagari-sans text-[13px] leading-none text-marigold-gold" lang="ne">स्वागतम्</span>
                    <span class="h-3 w-px bg-gold-hairline/50" aria-hidden="true"></span>
                    Kathmandu Valley only
                </span>

                <h1 id="hero-heading" class="mt-5 font-headline text-display-lg-mobile text-on-espresso text-balance sm:text-display-lg">
                    <span class="hero-line"><span class="hero-line-inner" style="animation-delay: 150ms;">Find a real banquet.</span></span>
                    <span class="hero-line"><span class="hero-line-inner" style="animation-delay: 260ms;">Check the date.</span></span>
                    <span class="hero-line"><span class="hero-line-inner" style="animation-delay: 370ms;">Book it.</span></span>
                </h1>

                <p class="mt-4 max-w-lg font-body text-body-lg text-on-espresso/80 text-pretty">
                    Compare banquet halls and packages across Kathmandu, Lalitpur, and Bhaktapur — then reserve without an account.
                </p>

                <div class="mt-7 flex flex-wrap items-center gap-x-4 gap-y-2 text-on-espresso/75">
                    <span class="font-body text-body-sm tabular-nums">{{ number_format($totalVenues) }} venues</span>
                    <span class="text-marigold-gold" aria-hidden="true">·</span>
                    <span class="font-body text-body-sm tabular-nums">3 districts</span>
                    <span class="text-marigold-gold" aria-hidden="true">·</span>
                    <span class="font-body text-body-sm">No account needed</span>
                </div>
            </div>
        </div>
    </section>

    <div class="relative z-20 mx-auto -mt-8 w-full max-w-[1500px] px-4 sm:-mt-10 sm:px-6 lg:-mt-12 lg:px-12">
        <form method="GET" action="{{ route('banquets.index') }}" aria-label="Filter banquet halls" class="glass-espresso flex w-full max-w-4xl flex-col gap-4 rounded-3xl p-4 sm:p-5 lg:flex-row lg:items-center lg:gap-2 lg:rounded-full lg:px-6 lg:py-2">
            <label for="hero-district" class="flex min-w-0 flex-1 flex-col gap-0.5 px-2">
                <span class="font-label text-label-sm uppercase tracking-[0.14em] text-gold-hairline">District</span>
                <select id="hero-district" name="district" class="min-h-11 w-full cursor-pointer border-0 bg-transparent p-0 pr-8 font-body text-body-md text-on-espresso focus:ring-0 focus:outline-none">
                    <option value="" class="bg-espresso-deep text-on-espresso">All Kathmandu Valley</option>
                    @foreach ($districtCards as $card)
                        <option value="{{ $card['district']->value }}" class="bg-espresso-deep text-on-espresso">
                            {{ $card['district']->label() }} ({{ $card['count'] }})
                        </option>
                    @endforeach
                </select>
            </label>

            <div class="hidden h-8 w-px bg-gold-hairline/40 lg:block" aria-hidden="true"></div>

            <label for="hero-capacity" class="flex min-w-0 flex-1 flex-col gap-0.5 px-2">
                <span class="font-label text-label-sm uppercase tracking-[0.14em] text-gold-hairline">Guests</span>
                <select id="hero-capacity" name="min_capacity" class="min-h-11 w-full cursor-pointer border-0 bg-transparent p-0 pr-8 font-body text-body-md text-on-espresso focus:ring-0 focus:outline-none">
                    <option value="" class="bg-espresso-deep text-on-espresso">Any guest count</option>
                    @foreach ([200, 400, 600, 800] as $capacity)
                        <option value="{{ $capacity }}" class="bg-espresso-deep text-on-espresso">{{ number_format($capacity) }}+ guests</option>
                    @endforeach
                </select>
            </label>

            <button type="submit" class="inline-flex min-h-12 shrink-0 items-center justify-center gap-2 rounded-full bg-marigold-gold px-7 font-label text-label-lg text-on-marigold-gold transition-transform duration-state-change hover:-translate-y-0.5 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-gold-hairline">
                Browse venues
                <x-icon name="arrow-right" class="h-4 w-4" />
            </button>
        </form>
    </div>

    @if ($featuredBanquets->isNotEmpty())
        <div class="mt-4 overflow-hidden border-y border-gold-hairline/40 bg-surface py-3.5" aria-label="Featured venues ticker">
            <div class="marquee-track">
                @foreach ([0, 1] as $copy)
                    <div class="flex items-center gap-8 whitespace-nowrap pr-8 font-label text-label-md text-on-surface" @if ($copy === 1) aria-hidden="true" @endif>
                        @foreach ($featuredBanquets as $banquet)
                            <span>{{ $banquet->name }}@if ($banquet->area) — {{ $banquet->area }}@endif</span>
                            <span class="text-gold-hairline" aria-hidden="true">·</span>
                        @endforeach
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    <section id="districts" class="w-full bg-surface" aria-labelledby="districts-heading">
        <div class="grid w-full grid-cols-1 gap-2 lg:grid-cols-12">
            @if ($kathmanduCard)
                <a
                    href="{{ route('banquets.index', ['district' => $kathmanduCard['district']->value]) }}"
                    class="group relative flex min-h-[520px] flex-col justify-between overflow-hidden bg-espresso-deep focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-marigold-gold lg:col-span-7 lg:min-h-[680px]"
                    data-reveal
                >
                    <img
                        src="{{ $districtImages['kathmandu'] }}"
                        alt="{{ $districtAlts['kathmandu'] }}"
                        width="1200"
                        height="896"
                        loading="lazy"
                        decoding="async"
                        class="absolute inset-0 h-full w-full object-cover transition-transform duration-700 ease-card-reveal group-hover:scale-105"
                    >
                    <div class="absolute inset-0 bg-gradient-to-br from-espresso-deep/90 via-espresso-deep/50 to-transparent" aria-hidden="true"></div>

                    <div class="relative z-10 flex flex-wrap items-start justify-between gap-4 p-6 sm:p-8 lg:p-10">
                        <div class="flex max-w-md flex-col gap-2">
                            <span class="font-eyebrow text-eyebrow uppercase text-marigold-gold">Across the valley</span>
                            <h2 id="districts-heading" class="font-headline text-headline-lg-mobile text-on-espresso text-balance md:text-headline-lg">Explore by district</h2>
                            <p class="font-body text-body-md text-on-espresso/75 text-pretty">Verified halls, heritage courtyards, and garden estates across all three districts.</p>
                        </div>
                        <span class="glass-cream inline-flex shrink-0 items-center rounded-full px-4 py-1.5 font-label text-label-sm text-on-surface">
                            {{ $kathmanduCard['count'] }} approved {{ \Illuminate\Support\Str::plural('venue', $kathmanduCard['count']) }}
                        </span>
                    </div>

                    <div class="relative z-10 flex w-full items-center justify-between gap-4 border-t border-gold-hairline/50 bg-espresso-deep/80 px-6 py-5 backdrop-blur-md sm:px-8 lg:px-10">
                        <div class="flex flex-col gap-1">
                            <h3 class="font-headline text-headline-sm text-on-espresso">{{ $kathmanduCard['district']->label() }}</h3>
                            <p class="font-body text-body-sm text-on-espresso/70">{{ $districtBlurbs['kathmandu'] }}</p>
                        </div>
                        <span class="inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-marigold-gold text-on-marigold-gold transition-transform duration-state-change group-hover:translate-x-1" aria-hidden="true">
                            <x-icon name="arrow-right" class="h-5 w-5" />
                        </span>
                    </div>
                </a>
            @endif

            <div class="grid grid-cols-1 gap-2 lg:col-span-5">
                @foreach ([['key' => 'lalitpur', 'card' => $lalitpurCard], ['key' => 'bhaktapur', 'card' => $bhaktapurCard]] as $tile)
                    @if ($tile['card'])
                        <a
                            href="{{ route('banquets.index', ['district' => $tile['card']['district']->value]) }}"
                            class="group relative flex min-h-[280px] flex-col justify-between overflow-hidden bg-espresso-deep focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-marigold-gold lg:min-h-[336px]"
                            data-reveal
                            style="--reveal-delay: 90ms;"
                        >
                            <img
                                src="{{ $districtImages[$tile['key']] }}"
                                alt="{{ $districtAlts[$tile['key']] }}"
                                width="1200"
                                height="670"
                                loading="lazy"
                                decoding="async"
                                class="absolute inset-0 h-full w-full object-cover transition-transform duration-700 ease-card-reveal group-hover:scale-105"
                            >
                            <div class="absolute inset-0 bg-gradient-to-t from-espresso-deep/70 via-transparent to-espresso-deep/25" aria-hidden="true"></div>

                            <div class="relative z-10 flex justify-end p-4 sm:p-6">
                                <span class="inline-flex items-center rounded-full bg-marigold-gold px-4 py-1.5 font-label text-label-sm text-on-marigold-gold">
                                    {{ $tile['card']['count'] }} approved {{ \Illuminate\Support\Str::plural('venue', $tile['card']['count']) }}
                                </span>
                            </div>

                            <div class="relative z-10 flex w-full items-center justify-between gap-3 border-t border-gold-hairline/35 bg-espresso-deep/80 px-4 py-4 backdrop-blur-md sm:px-6">
                                <div class="flex flex-col gap-0.5">
                                    <h3 class="font-headline text-headline-sm text-on-espresso">{{ $tile['card']['district']->label() }}</h3>
                                    <p class="font-body text-body-sm text-on-espresso/70">{{ $districtBlurbs[$tile['key']] ?? '' }}</p>
                                </div>
                                <span class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-marigold-gold text-on-marigold-gold transition-transform duration-state-change group-hover:translate-x-1" aria-hidden="true">
                                    <x-icon name="arrow-right" class="h-5 w-5" />
                                </span>
                            </div>
                        </a>
                    @endif
                @endforeach
            </div>
        </div>
        <div class="h-px w-full bg-gold-hairline/50" aria-hidden="true"></div>
    </section>

    <section id="venues" class="w-full bg-surface" aria-labelledby="venues-heading">
        <div class="mx-auto flex max-w-[1500px] flex-col gap-6 px-4 pb-6 pt-12 sm:px-6 md:flex-row md:items-end md:justify-between lg:px-12 lg:pt-16">
            <div class="flex flex-col gap-1" data-reveal>
                <span class="font-eyebrow text-eyebrow uppercase text-himalayan-pine">Curated directory</span>
                <h2 id="venues-heading" class="font-headline text-headline-lg-mobile text-on-surface text-balance md:text-headline-lg">Venues on The Banquet</h2>
            </div>

            <div class="flex flex-wrap items-center gap-2" role="group" aria-label="Filter venues by district" data-reveal style="--reveal-delay: 80ms;">
                <a href="{{ route('banquets.index') }}" class="inline-flex min-h-11 items-center rounded-full border border-gold-hairline bg-espresso px-4 py-2 font-label text-label-md text-marigold-gold transition-colors duration-state-change">
                    All ({{ $totalVenues }})
                </a>
                @foreach ($districtCards as $card)
                    <a href="{{ route('banquets.index', ['district' => $card['district']->value]) }}" class="inline-flex min-h-11 items-center rounded-full border border-gold-hairline/60 bg-surface-container-low/90 px-4 py-2 font-label text-label-md text-on-surface backdrop-blur-md transition-colors duration-state-change hover:border-espresso/50">
                        {{ $card['district']->label() }}
                    </a>
                @endforeach
            </div>
        </div>

        @if ($featuredBanquets->isEmpty())
            <div class="mx-auto max-w-[1500px] px-4 pb-12 sm:px-6 lg:px-12">
                <div class="rounded-3xl border border-dashed border-outline-variant bg-surface-container-low p-8 text-center sm:p-12">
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
            </div>
        @else
            <div class="grid w-full grid-cols-1 gap-2.5 md:grid-cols-2 lg:grid-cols-12">
                @foreach ($featuredBanquets as $index => $banquet)
                    @php
                        $isFeatured = $asymmetricVenues && $index === 0;
                        $isWide = $asymmetricVenues && $index === 5;
                        $isTallNeighbor = $asymmetricVenues && $index === 1;

                        if ($asymmetricVenues) {
                            $spanClasses = $isFeatured
                                ? 'md:col-span-2 lg:col-span-8'
                                : ($isWide ? 'md:col-span-2 lg:col-span-12' : 'lg:col-span-4');
                        } else {
                            $spanClasses = match (true) {
                                $featuredCount === 1 => 'md:col-span-2 lg:col-span-12',
                                $featuredCount === 2, $featuredCount === 4 => 'md:col-span-1 lg:col-span-6',
                                default => 'md:col-span-1 lg:col-span-4',
                            };
                        }

                        $tileShape = $isFeatured
                            ? 'min-h-[340px] lg:aspect-[16/9]'
                            : ($isTallNeighbor
                                ? 'min-h-[300px] lg:h-full'
                                : ($isWide ? '' : 'min-h-[300px] lg:aspect-[16/10]'));

                        $cover = $banquet->coverImageUrl();
                        $minPrice = $banquet->active_packages_min_price_per_plate ?? null;
                        $priceLabel = $minPrice !== null
                            ? 'from NPR '.number_format((float) $minPrice).' / plate'
                            : ($banquet->price_range ?: 'Price on request');
                        $areaLabel = $banquet->area
                            ? $banquet->area.', '.$banquet->district->label()
                            : $banquet->district->label();
                    @endphp

                    @if ($isWide)
                        <article class="group {{ $spanClasses }} grid grid-cols-1 overflow-hidden border-y border-gold-hairline/40 bg-surface lg:grid-cols-12" data-reveal>
                            <div class="sheen relative min-h-[260px] overflow-hidden bg-espresso-deep lg:col-span-7 lg:min-h-[380px]">
                                @if ($cover)
                                    <img
                                        src="{{ $cover }}"
                                        alt="Photo of {{ $banquet->name }}"
                                        width="800"
                                        height="500"
                                        loading="lazy"
                                        decoding="async"
                                        class="absolute inset-0 h-full w-full object-cover transition-transform duration-700 ease-card-reveal group-hover:scale-105"
                                    >
                                @else
                                    <div class="flex h-full w-full items-center justify-center bg-gradient-to-br from-primary via-brand-800 to-terracotta">
                                        <span class="font-headline text-5xl font-semibold text-white/90">{{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($banquet->name, 0, 1)) }}</span>
                                    </div>
                                @endif
                            </div>

                            <div class="flex flex-col justify-between gap-6 border-gold-hairline/30 bg-surface p-6 sm:p-8 lg:col-span-5 lg:border-l lg:p-10">
                                <div class="flex flex-col gap-4">
                                    <div class="flex items-center justify-between gap-3">
                                        <span class="inline-flex items-center rounded-full bg-himalayan-pine px-4 py-1.5 font-label text-label-sm text-on-himalayan-pine">{{ $banquet->district->label() }}</span>
                                        <span class="font-label text-label-sm text-on-surface-variant tabular-nums">Up to {{ number_format($banquet->capacity) }} guests</span>
                                    </div>
                                    <div class="flex flex-col gap-1">
                                        <h3 class="font-headline text-headline-md text-on-surface md:text-headline-lg">{{ $banquet->name }}</h3>
                                        <p class="font-body text-body-md text-on-surface-variant">{{ $areaLabel }}</p>
                                    </div>
                                    @if ($banquet->description)
                                        <p class="font-body text-body-md text-on-surface/80 text-pretty">{{ \Illuminate\Support\Str::limit($banquet->description, 190) }}</p>
                                    @endif
                                    @if (! empty($banquet->amenities))
                                        <div class="flex flex-wrap items-center gap-2">
                                            @foreach (array_slice($banquet->amenities, 0, 2) as $amenity)
                                                <span class="rounded-md border border-gold-hairline/50 bg-surface-container-low px-2.5 py-1 font-label text-label-sm text-on-surface">{{ $amenity }}</span>
                                            @endforeach
                                        </div>
                                    @endif
                                </div>
                                <div class="flex flex-wrap items-center justify-between gap-3 border-t border-gold-hairline/40 pt-4">
                                    <span class="font-label text-label-md text-espresso tabular-nums">{{ $priceLabel }}</span>
                                    <a href="{{ route('banquets.show', $banquet) }}" class="inline-flex min-h-11 items-center gap-1.5 font-label text-label-lg text-espresso transition-colors duration-state-change hover:text-himalayan-pine">
                                        Check date
                                        <x-icon name="arrow-right" class="h-4 w-4 transition-transform duration-state-change group-hover:translate-x-1" />
                                    </a>
                                </div>
                            </div>
                        </article>
                    @else
                        <article
                            class="group sheen relative flex {{ $spanClasses }} {{ $tileShape }} flex-col justify-end overflow-hidden bg-espresso-deep"
                            data-reveal
                            style="--reveal-delay: {{ min($index, 4) * 70 }}ms;"
                        >
                            @if ($cover)
                                <img
                                    src="{{ $cover }}"
                                    alt="Photo of {{ $banquet->name }}"
                                    width="800"
                                    height="500"
                                    loading="lazy"
                                    decoding="async"
                                    class="absolute inset-0 h-full w-full object-cover transition-transform duration-700 ease-card-reveal group-hover:scale-105"
                                >
                            @else
                                <div class="absolute inset-0 flex items-center justify-center bg-gradient-to-br from-primary via-brand-800 to-terracotta">
                                    <span class="font-headline text-5xl font-semibold text-white/90">{{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($banquet->name, 0, 1)) }}</span>
                                </div>
                            @endif
                            <div class="absolute inset-0 bg-gradient-to-t from-espresso-deep/80 via-transparent to-espresso-deep/15" aria-hidden="true"></div>

                            <div class="relative z-10 w-full border-t border-gold-hairline/35 bg-espresso-deep/80 px-4 py-5 backdrop-blur-md transition-colors duration-state-change group-hover:border-gold-hairline/80 group-hover:bg-espresso/90 sm:px-6 sm:py-6">
                                <div class="flex flex-wrap items-end justify-between gap-4">
                                    <div class="flex min-w-0 flex-col gap-1.5">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <span class="inline-flex items-center rounded-full border border-gold-hairline/50 bg-espresso-deep/80 px-3 py-0.5 font-label text-label-sm text-marigold-gold">{{ $banquet->district->label() }}</span>
                                            <span class="font-body text-body-sm text-on-espresso/70 tabular-nums">Up to {{ number_format($banquet->capacity) }} guests</span>
                                        </div>
                                        <h3 class="font-headline {{ $isFeatured ? 'text-headline-md md:text-headline-lg' : 'text-headline-sm' }} text-on-espresso">{{ $banquet->name }}</h3>
                                        <p class="font-body text-body-sm text-on-espresso/70">{{ $areaLabel }}</p>
                                        <p class="font-label text-label-md text-marigold-gold tabular-nums">{{ $priceLabel }}</p>
                                    </div>
                                    <a href="{{ route('banquets.show', $banquet) }}" class="inline-flex min-h-11 shrink-0 items-center gap-1.5 rounded-full border border-gold-hairline/50 bg-espresso-deep/60 px-4 font-label text-label-md text-on-espresso transition-colors duration-state-change hover:bg-marigold-gold hover:text-on-marigold-gold">
                                        Check date
                                        <x-icon name="arrow-right" class="h-4 w-4 transition-transform duration-state-change group-hover:translate-x-1" />
                                    </a>
                                </div>
                            </div>
                        </article>
                    @endif
                @endforeach
            </div>
        @endif

        <div class="flex flex-wrap items-center justify-between gap-4 border-t border-gold-hairline/50 bg-surface px-4 py-4 sm:px-6 lg:px-12">
            <span class="font-body text-body-sm text-on-surface-variant tabular-nums">
                @if ($featuredBanquets->isNotEmpty())
                    Showing {{ $featuredBanquets->count() }} of {{ $totalVenues }} verified Kathmandu Valley {{ \Illuminate\Support\Str::plural('venue', $totalVenues) }}
                @else
                    Verified Kathmandu Valley venues appear here once approved
                @endif
            </span>
            <a href="{{ route('banquets.index') }}" class="inline-flex min-h-11 items-center gap-1.5 font-label text-label-lg text-on-surface transition-colors duration-state-change hover:text-espresso">
                Browse all venues
                <x-icon name="arrow-right" class="h-4 w-4" />
            </a>
        </div>
    </section>

    <section id="packages" class="relative w-full overflow-hidden border-t border-gold-hairline/50 bg-surface-container-low" aria-labelledby="packages-heading">
        <img
            src="{{ asset('images/home/gallery-courtyard.jpg') }}"
            alt=""
            aria-hidden="true"
            width="1200"
            height="896"
            loading="lazy"
            decoding="async"
            class="pointer-events-none absolute inset-0 h-full w-full object-cover opacity-[0.05]"
        >

        <div class="relative z-10 border-b border-gold-hairline/50 px-4 pb-6 pt-12 sm:px-6 lg:px-12 lg:pt-16" data-reveal>
            <span class="font-eyebrow text-eyebrow uppercase text-himalayan-pine">Transparent per-plate pricing</span>
            <h2 id="packages-heading" class="mt-1 font-headline text-headline-lg-mobile text-on-surface text-balance md:text-headline-lg">Packages for every occasion</h2>
        </div>

        <div class="relative z-10 grid w-full grid-cols-1 divide-y divide-gold-hairline/50 lg:grid-cols-3 lg:divide-x lg:divide-y-0">
            @foreach ($packageTypes as $index => $packageType)
                @php
                    $fromPrice = $minPriceByType[$packageType['type']->value] ?? null;
                    $isHighlighted = $index === 1;
                @endphp

                <article @class([
                    'flex flex-col justify-between gap-8 px-4 py-10 sm:px-6 lg:px-8 lg:py-12',
                    'bg-espresso/95 text-on-espresso backdrop-blur-md' => $isHighlighted,
                    'bg-surface text-on-surface' => ! $isHighlighted,
                ]) data-reveal style="--reveal-delay: {{ $index * 80 }}ms;">
                    <div class="flex flex-col gap-4">
                        <header class="flex flex-col gap-1">
                            <span @class([
                                'font-eyebrow text-eyebrow uppercase',
                                'text-marigold-gold' => $isHighlighted,
                                'text-himalayan-pine' => ! $isHighlighted,
                            ])>{{ $packageType['eyebrow'] }}</span>
                            <h3 @class([
                                'font-headline text-headline-sm',
                                'text-on-espresso' => $isHighlighted,
                                'text-on-surface' => ! $isHighlighted,
                            ])>{{ $packageType['title'] }}</h3>
                            <span @class([
                                'pt-1 font-label text-label-md tabular-nums',
                                'text-marigold-gold' => $isHighlighted,
                                'text-espresso' => ! $isHighlighted,
                            ])>
                                @if ($fromPrice !== null)
                                    Starting NPR {{ number_format((float) $fromPrice) }} / plate
                                @else
                                    Available at selected venues
                                @endif
                            </span>
                        </header>

                        <p @class([
                            'font-body text-body-md text-pretty',
                            'text-on-espresso/70' => $isHighlighted,
                            'text-on-surface-variant' => ! $isHighlighted,
                        ])>{{ $packageType['description'] }}</p>

                        <ul class="flex flex-col gap-2 border-t border-gold-hairline/35 pt-4">
                            @foreach ($packageType['features'] as $feature)
                                <li class="flex items-start gap-2.5">
                                    <x-icon name="check" class="mt-0.5 h-4 w-4 shrink-0 {{ $isHighlighted ? 'text-marigold-gold' : 'text-himalayan-pine' }}" />
                                    <span @class([
                                        'font-body text-body-md',
                                        'text-on-espresso' => $isHighlighted,
                                        'text-on-surface' => ! $isHighlighted,
                                    ])>{{ $feature }}</span>
                                </li>
                            @endforeach
                        </ul>
                    </div>

                    <a href="{{ route('contact', ['package' => $packageType['type']->value]) }}" @class([
                        'inline-flex min-h-11 items-center justify-center rounded-full px-6 py-2.5 font-label text-label-lg transition-colors duration-state-change',
                        'bg-marigold-gold text-on-marigold-gold hover:opacity-90' => $isHighlighted,
                        'border border-espresso bg-transparent text-espresso hover:bg-espresso hover:text-on-espresso' => ! $isHighlighted,
                    ])>
                        {{ $packageType['cta'] }}
                    </a>
                </article>
            @endforeach
        </div>

        <div class="relative z-10 flex w-full flex-wrap items-center justify-center gap-x-6 gap-y-2 border-t border-gold-hairline/50 bg-espresso-deep px-4 py-4 sm:px-6">
            @foreach ([['icon' => 'shield-check', 'label' => 'Verified venues'], ['icon' => 'photo', 'label' => 'Real photos'], ['icon' => 'currency', 'label' => 'Transparent pricing'], ['icon' => 'check-circle', 'label' => 'No account needed']] as $trust)
                <span class="inline-flex items-center gap-1.5">
                    <x-icon :name="$trust['icon']" class="h-4 w-4 text-marigold-gold" />
                    <span class="font-label text-label-md text-on-espresso">{{ $trust['label'] }}</span>
                </span>
                @if (! $loop->last)
                    <span class="hidden text-gold-hairline sm:inline" aria-hidden="true">·</span>
                @endif
            @endforeach
        </div>
    </section>

    <section id="gallery" class="relative w-full bg-espresso-deep p-2" aria-labelledby="gallery-heading">
        <div class="relative grid w-full grid-cols-2 gap-2 md:h-[540px] md:grid-cols-12 md:grid-rows-2">
            <div class="relative z-20 col-span-2 mb-1 inline-flex flex-col gap-0.5 rounded-2xl border border-gold-hairline/55 bg-espresso-deep/85 px-5 py-4 backdrop-blur-md md:absolute md:left-6 md:top-6 md:z-20 md:mb-0">
                <span class="font-eyebrow text-eyebrow uppercase text-marigold-gold">Atmosphere &amp; craft</span>
                <h2 id="gallery-heading" class="font-headline text-headline-sm text-on-espresso">Gallery preview</h2>
            </div>

            @foreach ($galleryImages as $image)
                <div class="relative overflow-hidden bg-espresso {{ $image['classes'] }}" data-reveal style="--reveal-delay: {{ min($loop->index, 4) * 70 }}ms;">
                    <img
                        src="{{ asset('images/home/'.$image['file']) }}"
                        alt="{{ $image['alt'] }}"
                        width="{{ $image['width'] }}"
                        height="{{ $image['height'] }}"
                        loading="lazy"
                        decoding="async"
                        class="absolute inset-0 h-full w-full object-cover transition-transform duration-700 ease-card-reveal hover:scale-105"
                    >
                </div>
            @endforeach
        </div>
    </section>

    <section id="contact-cta" class="w-full border-t border-gold-hairline/45 bg-espresso bg-gradient-to-r from-espresso via-espresso to-terracotta/25 px-4 py-14 sm:px-6 sm:py-16 lg:px-12" aria-labelledby="contact-cta-heading">
        <div class="mx-auto flex max-w-[1500px] flex-col justify-between gap-8 md:flex-row md:items-center">
            <div class="flex max-w-2xl flex-col gap-2" data-reveal>
                <h2 id="contact-cta-heading" class="font-headline text-headline-lg-mobile text-marigold-gold text-balance md:text-headline-lg">
                    Let’s plan the right venue for your day.
                </h2>
                <p class="font-body text-body-lg text-on-espresso/75 text-pretty">
                    Speak directly with our Kathmandu Valley team to check auspicious dates and lock in per-plate pricing.
                </p>
            </div>

            <div class="flex shrink-0 flex-wrap items-center gap-3" data-reveal style="--reveal-delay: 80ms;">
                @if ($contactLinks['tel'] ?? null)
                    <a href="{{ $contactLinks['tel'] }}" class="inline-flex min-h-12 items-center justify-center gap-2 rounded-full bg-marigold-gold px-7 py-3 font-label text-label-lg text-on-marigold-gold transition-transform duration-state-change hover:-translate-y-0.5">
                        <x-icon name="phone" class="h-4 w-4" />
                        Call now
                    </a>
                @endif
                <a href="{{ route('contact') }}" class="inline-flex min-h-12 items-center justify-center rounded-full border border-gold-hairline px-7 py-3 font-label text-label-lg text-on-espresso transition-colors duration-state-change hover:bg-espresso-deep">
                    Contact us
                </a>
            </div>
        </div>
    </section>
@endsection
