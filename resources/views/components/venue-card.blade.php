@props(['banquet'])

@php
    $cover = $banquet->coverImageUrl();
    $minPrice = $banquet->active_packages_min_price_per_plate ?? null;
@endphp

<article class="group flex h-full flex-col overflow-hidden rounded-2xl bg-white shadow-sm ring-1 ring-stone-200 transition hover:shadow-md">
    <a href="{{ route('banquets.show', $banquet) }}" class="relative block aspect-[16/10] overflow-hidden bg-brand-900" aria-label="View {{ $banquet->name }}">
        @if ($cover)
            <img
                src="{{ $cover }}"
                alt="Photo of {{ $banquet->name }}"
                width="800"
                height="500"
                loading="lazy"
                decoding="async"
                class="h-full w-full object-cover transition duration-500 group-hover:scale-105"
            >
        @else
            <div class="flex h-full w-full items-center justify-center bg-gradient-to-br from-brand-800 via-brand-700 to-amber-700">
                <span class="font-display text-5xl font-semibold text-white/90">{{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($banquet->name, 0, 1)) }}</span>
            </div>
        @endif

        <div class="absolute left-3 top-3">
            <x-district-badge :district="$banquet->district" />
        </div>
    </a>

    <div class="flex flex-1 flex-col p-5">
        <h3 class="font-display text-xl font-semibold leading-snug text-stone-900">
            <a href="{{ route('banquets.show', $banquet) }}" class="rounded-sm hover:text-brand-700">{{ $banquet->name }}</a>
        </h3>

        <p class="mt-1 flex items-center gap-1.5 text-sm text-stone-600">
            <x-icon name="map-pin" class="h-4 w-4 shrink-0 text-stone-400" />
            {{ $banquet->area ? $banquet->area.', ' : '' }}{{ $banquet->district->label() }}
        </p>

        <div class="mt-4 flex items-center gap-1.5 text-sm font-medium text-stone-800">
            <x-icon name="users" class="h-4 w-4 text-brand-600" />
            Up to {{ number_format($banquet->capacity) }} guests
        </div>

        <p class="mt-3 text-sm text-stone-600">
            @if ($minPrice !== null)
                <span class="font-semibold text-stone-900">From NPR {{ number_format((float) $minPrice) }}</span> per plate
            @elseif ($banquet->price_range)
                {{ $banquet->price_range }}
            @else
                Price on request
            @endif
        </p>

        <div class="mt-auto flex items-center justify-between gap-3 border-t border-stone-100 pt-4">
            <span class="text-xs text-stone-500">Hall charge NPR {{ number_format((float) $banquet->hall_charge) }}</span>
            <a href="{{ route('banquets.show', $banquet) }}" class="inline-flex min-h-11 items-center gap-1.5 rounded-lg px-3 text-sm font-semibold text-brand-700 hover:bg-brand-50">
                View venue
                <x-icon name="arrow-right" class="h-4 w-4" />
            </a>
        </div>
    </div>
</article>
