@extends('layouts.public')

@section('title', $banquet->name)
@section('meta_description', \Illuminate\Support\Str::limit($banquet->description ?: $banquet->name.' in '.$banquet->district->label().', Kathmandu Valley.', 155))

@section('content')
    @php
        $cover = $banquet->coverImageUrl();
        $gallery = $banquet->activeGalleryImages;
        $packages = $banquet->activePackages;
        $amenities = is_array($banquet->amenities) ? $banquet->amenities : [];

        $venuePhone = $banquet->phone ?: ($site['phone'] ?? null);
        $telHref = \App\Support\ContactLinks::tel($venuePhone);
        $whatsappHref = \App\Support\ContactLinks::whatsapp($site['whatsapp'] ?? $venuePhone);
        $mapEmbedUrl = \App\Support\ContactLinks::mapEmbedForBanquet($banquet);
        $mapSearchUrl = \App\Support\ContactLinks::mapSearchForBanquet($banquet);
        $inquiryUrl = route('contact', ['venue' => $banquet->slug]);
    @endphp

    <nav aria-label="Breadcrumb" class="mx-auto max-w-6xl px-4 pt-6 text-sm text-stone-500 sm:px-6 lg:px-8">
        <ol class="flex flex-wrap items-center gap-1.5">
            <li><a href="{{ route('home') }}" class="inline-flex min-h-11 items-center rounded hover:text-brand-700">Home</a></li>
            <li aria-hidden="true">/</li>
            <li><a href="{{ route('banquets.index') }}" class="inline-flex min-h-11 items-center rounded hover:text-brand-700">Venues</a></li>
            <li aria-hidden="true">/</li>
            <li class="truncate font-medium text-stone-700" aria-current="page">{{ $banquet->name }}</li>
        </ol>
    </nav>

    <div class="mx-auto max-w-6xl px-4 pt-4 sm:px-6 lg:px-8">
        <div class="relative overflow-hidden rounded-3xl bg-brand-900 shadow-sm">
            <div class="aspect-[16/9] sm:aspect-[21/9]">
                @if ($cover)
                    <img
                        src="{{ $cover }}"
                        alt="Photo of {{ $banquet->name }}"
                        width="1200"
                        height="675"
                        fetchpriority="high"
                        class="h-full w-full object-cover"
                    >
                @else
                    <div class="flex h-full w-full items-center justify-center bg-gradient-to-br from-brand-800 via-brand-700 to-amber-700">
                        <span class="font-display text-6xl font-semibold text-white/90 sm:text-8xl">
                            {{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($banquet->name, 0, 1)) }}
                        </span>
                    </div>
                @endif
            </div>

            <div class="absolute left-4 top-4 sm:left-6 sm:top-6">
                <x-district-badge :district="$banquet->district" />
            </div>
        </div>
    </div>

    <div class="mx-auto max-w-6xl px-4 pt-6 sm:px-6 lg:px-8">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
            <div>
                <h1 class="font-display text-3xl font-semibold tracking-tight text-stone-900 sm:text-4xl">
                    {{ $banquet->name }}
                </h1>
                <p class="mt-2 flex flex-wrap items-center gap-x-4 gap-y-1 text-sm text-stone-600">
                    <span class="inline-flex items-center gap-1.5">
                        <x-icon name="map-pin" class="h-4 w-4 text-stone-400" />
                        {{ $banquet->area ? $banquet->area.', ' : '' }}{{ $banquet->district->label() }}
                    </span>
                    <span class="inline-flex items-center gap-1.5">
                        <x-icon name="users" class="h-4 w-4 text-stone-400" />
                        Up to {{ number_format($banquet->capacity) }} guests
                    </span>
                </p>
            </div>

            <x-district-badge :district="$banquet->district" />
        </div>
    </div>

    <div class="mx-auto grid max-w-6xl gap-8 px-4 py-8 sm:px-6 lg:grid-cols-3 lg:px-8">
        <aside class="order-first lg:order-last lg:col-span-1">
            <div class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-stone-200 lg:sticky lg:top-24">
                <p class="text-xs font-semibold uppercase tracking-widest text-brand-700">Book this venue</p>

                <p class="mt-3 flex items-baseline gap-1.5">
                    @if ($minPrice !== null)
                        <span class="font-display text-2xl font-semibold text-stone-900">NPR {{ number_format((float) $minPrice) }}</span>
                        <span class="text-sm text-stone-500">/ plate</span>
                    @else
                        <span class="text-base font-medium text-stone-800">{{ $banquet->price_range ?: 'Price on request' }}</span>
                    @endif
                </p>

                <dl class="mt-4 space-y-2 border-t border-stone-100 pt-4 text-sm">
                    <div class="flex justify-between gap-4">
                        <dt class="text-stone-500">Hall charge</dt>
                        <dd class="font-medium text-stone-900">NPR {{ number_format((float) $banquet->hall_charge) }}</dd>
                    </div>
                    <div class="flex justify-between gap-4">
                        <dt class="text-stone-500">Capacity</dt>
                        <dd class="font-medium text-stone-900">Up to {{ number_format($banquet->capacity) }}</dd>
                    </div>
                    <div class="flex justify-between gap-4">
                        <dt class="text-stone-500">District</dt>
                        <dd class="font-medium text-stone-900">{{ $banquet->district->label() }}</dd>
                    </div>
                </dl>

                <div class="mt-5 space-y-2.5">
                    <a href="{{ route('bookings.create', $banquet) }}" class="inline-flex min-h-12 w-full items-center justify-center gap-2 rounded-xl bg-brand-700 px-5 text-sm font-semibold text-white shadow-sm hover:bg-brand-800">
                        <x-icon name="calendar" class="h-5 w-5" />
                        Check availability &amp; book
                    </a>

                    @if ($telHref)
                        <a href="{{ $telHref }}" class="inline-flex min-h-12 w-full items-center justify-center gap-2 rounded-xl bg-white px-5 text-sm font-semibold text-stone-800 ring-1 ring-stone-300 hover:bg-stone-50">
                            <x-icon name="phone" class="h-5 w-5 text-brand-600" />
                            Call to book
                        </a>
                    @endif

                    @if ($whatsappHref)
                        <a href="{{ $whatsappHref }}" target="_blank" rel="noopener" class="inline-flex min-h-12 w-full items-center justify-center gap-2 rounded-xl bg-white px-5 text-sm font-semibold text-stone-800 ring-1 ring-stone-300 hover:bg-stone-50">
                            <x-icon name="chat" class="h-5 w-5 text-brand-600" />
                            WhatsApp
                        </a>
                    @endif

                    <a href="{{ $inquiryUrl }}" class="inline-flex min-h-12 w-full items-center justify-center gap-2 rounded-xl px-5 text-sm font-semibold text-brand-700 hover:bg-brand-50">
                        Enquire to book
                        <x-icon name="arrow-right" class="h-4 w-4" />
                    </a>
                </div>

                <p class="mt-4 text-xs leading-relaxed text-stone-500">
                    No account needed. Request a date and slot online — the venue reviews and confirms it.
                </p>
            </div>
        </aside>

        <div class="space-y-10 lg:col-span-2">
            <section aria-labelledby="about-heading">
                <h2 id="about-heading" class="font-display text-2xl font-semibold text-stone-900">
                    About {{ $banquet->name }}
                </h2>
                <p class="mt-3 text-base leading-relaxed text-stone-700">
                    {{ $banquet->description ?: 'Venue description coming soon.' }}
                </p>
            </section>

            @if ($amenities !== [])
                <section aria-labelledby="amenities-heading">
                    <h2 id="amenities-heading" class="font-display text-2xl font-semibold text-stone-900">Amenities</h2>
                    <ul class="mt-4 flex flex-wrap gap-2">
                        @foreach ($amenities as $amenity)
                            <li class="inline-flex items-center gap-1.5 rounded-full bg-white px-3 py-2 text-sm font-medium text-stone-700 ring-1 ring-stone-200">
                                <x-icon name="check" class="h-4 w-4 text-brand-600" />
                                {{ $amenity }}
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endif

            @if ($gallery->isNotEmpty())
                <section aria-labelledby="gallery-heading">
                    <h2 id="gallery-heading" class="font-display text-2xl font-semibold text-stone-900">Gallery</h2>
                    <div class="mt-4 grid grid-cols-2 gap-3 sm:grid-cols-3">
                        @foreach ($gallery as $image)
                            <figure class="overflow-hidden rounded-xl bg-stone-100 ring-1 ring-stone-200">
                                <img
                                    src="{{ $image->url() }}"
                                    alt="{{ $image->alt_text ?: 'Photo of '.$banquet->name }}"
                                    width="600"
                                    height="450"
                                    loading="lazy"
                                    decoding="async"
                                    class="aspect-[4/3] h-full w-full object-cover"
                                >
                            </figure>
                        @endforeach
                    </div>
                </section>
            @endif

            <section aria-labelledby="availability-heading">
                <h2 id="availability-heading" class="font-display text-2xl font-semibold text-stone-900">Availability</h2>
                <p class="mt-2 text-sm text-stone-600">
                    Next 14 days. Pick a day to start your booking for that date.
                </p>

                <ul class="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-2">
                    @foreach ($calendar as $day => $flags)
                        @php($dayDate = \Illuminate\Support\Carbon::parse($day))
                        @php($dayOpen = $flags['day'] || $flags['evening'])
                        <li>
                            <a
                                href="{{ route('bookings.create', ['banquet' => $banquet, 'date' => $day]) }}"
                                @class([
                                    'flex min-h-16 items-center justify-between gap-3 rounded-xl p-3 text-sm ring-1 transition',
                                    'bg-white text-stone-900 ring-stone-200 hover:ring-brand-300' => $dayOpen,
                                    'bg-stone-100 text-stone-500 ring-stone-200' => ! $dayOpen,
                                ])
                            >
                                <span>
                                    <span class="block font-semibold">{{ $dayDate->format('D, M j') }}</span>
                                    <span class="mt-1 flex flex-wrap gap-1.5 text-xs font-medium">
                                        <span @class([
                                            'inline-flex items-center gap-1 rounded-full px-2 py-0.5 ring-1 ring-inset',
                                            'bg-emerald-50 text-emerald-800 ring-emerald-200' => $flags['day'],
                                            'bg-stone-100 text-stone-600 ring-stone-300' => ! $flags['day'],
                                        ])>
                                            Day {{ $flags['day'] ? 'free' : 'taken' }}
                                        </span>
                                        <span @class([
                                            'inline-flex items-center gap-1 rounded-full px-2 py-0.5 ring-1 ring-inset',
                                            'bg-emerald-50 text-emerald-800 ring-emerald-200' => $flags['evening'],
                                            'bg-stone-100 text-stone-600 ring-stone-300' => ! $flags['evening'],
                                        ])>
                                            Evening {{ $flags['evening'] ? 'free' : 'taken' }}
                                        </span>
                                    </span>
                                </span>

                                <x-icon name="arrow-right" class="h-4 w-4 shrink-0 text-stone-400" />
                            </a>
                        </li>
                    @endforeach
                </ul>
            </section>

            <section aria-labelledby="packages-heading">
                <h2 id="packages-heading" class="font-display text-2xl font-semibold text-stone-900">Packages</h2>

                @if ($packages->isEmpty())
                    <div class="mt-4 rounded-2xl border border-dashed border-stone-300 bg-white p-6 text-sm text-stone-600">
                        Packages for this venue will be published soon. Call or message us for a custom quote.
                    </div>
                @else
                    <div class="mt-4 grid gap-4 sm:grid-cols-2">
                        @foreach ($packages as $package)
                            <x-package-card :package="$package" />
                        @endforeach
                    </div>
                @endif
            </section>

            <section aria-labelledby="location-heading">
                <h2 id="location-heading" class="font-display text-2xl font-semibold text-stone-900">Location</h2>
                <p class="mt-2 text-sm text-stone-600">
                    {{ $banquet->area ? $banquet->area.', ' : '' }}{{ $banquet->district->label() }}, Nepal
                </p>

                <div class="mt-4 overflow-hidden rounded-2xl bg-stone-100 ring-1 ring-stone-200">
                    @if ($mapEmbedUrl)
                        <iframe
                            src="{{ $mapEmbedUrl }}"
                            title="Map showing {{ $banquet->name }}"
                            class="aspect-[4/3] w-full border-0 sm:aspect-[16/9]"
                            loading="lazy"
                            referrerpolicy="no-referrer-when-downgrade"
                            allowfullscreen
                        ></iframe>
                    @else
                        <div class="flex flex-col items-center justify-center gap-3 px-6 py-12 text-center">
                            <span class="inline-flex h-12 w-12 items-center justify-center rounded-full bg-white text-brand-700 ring-1 ring-stone-200">
                                <x-icon name="map-pin" class="h-6 w-6" />
                            </span>
                            <p class="text-sm font-medium text-stone-800">Exact map pin is being verified.</p>
                            <p class="max-w-sm text-sm text-stone-600">
                                Use Google Maps to find {{ $banquet->name }} in {{ $banquet->district->label() }}.
                            </p>
                            <a href="{{ $mapSearchUrl }}" target="_blank" rel="noopener" class="inline-flex min-h-11 items-center gap-1.5 rounded-lg bg-white px-4 text-sm font-semibold text-brand-700 ring-1 ring-stone-200 hover:bg-stone-50">
                                Open in Google Maps
                                <x-icon name="arrow-up-right" class="h-4 w-4" />
                            </a>
                        </div>
                    @endif
                </div>
            </section>
        </div>
    </div>

    <nav class="fixed inset-x-0 bottom-0 z-30 border-t border-stone-200 bg-white/95 px-4 pb-[calc(0.75rem+env(safe-area-inset-bottom))] pt-3 shadow-[0_-4px_16px_rgba(0,0,0,0.06)] backdrop-blur lg:hidden" aria-label="Venue booking actions">
        <div class="mx-auto flex max-w-2xl gap-2.5">
            <a href="{{ route('bookings.create', $banquet) }}" class="inline-flex min-h-12 flex-1 items-center justify-center gap-2 rounded-xl bg-brand-700 px-4 text-sm font-semibold text-white shadow-sm hover:bg-brand-800">
                <x-icon name="calendar" class="h-5 w-5" />
                Check availability
            </a>
            @if ($telHref)
                <a href="{{ $telHref }}" class="inline-flex min-h-12 items-center justify-center gap-2 rounded-xl bg-white px-4 text-sm font-semibold text-brand-700 ring-1 ring-stone-300 hover:bg-stone-50">
                    <x-icon name="phone" class="h-5 w-5" />
                    Call
                </a>
            @elseif ($whatsappHref)
                <a href="{{ $whatsappHref }}" target="_blank" rel="noopener" class="inline-flex min-h-12 items-center justify-center gap-2 rounded-xl bg-white px-4 text-sm font-semibold text-brand-700 ring-1 ring-stone-300 hover:bg-stone-50">
                    <x-icon name="chat" class="h-5 w-5" />
                    WhatsApp
                </a>
            @else
                <a href="{{ $inquiryUrl }}" class="inline-flex min-h-12 items-center justify-center gap-2 rounded-xl bg-white px-4 text-sm font-semibold text-brand-700 ring-1 ring-stone-300 hover:bg-stone-50">
                    Enquire
                </a>
            @endif
        </div>
    </nav>
    <div class="h-24 lg:hidden" aria-hidden="true"></div>
@endsection
