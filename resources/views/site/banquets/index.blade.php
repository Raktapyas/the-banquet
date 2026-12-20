@extends('layouts.public')

@section('title', 'Browse banquet venues')
@section('meta_description', 'Browse approved banquet halls in Kathmandu, Lalitpur, and Bhaktapur by district, capacity, and price per plate.')

@section('content')
    @php
        $hasActiveFilters = $filters['district'] !== null || $filters['min_capacity'] !== null || $filters['max_price'] !== null;

        $baseQuery = array_filter([
            'min_capacity' => $filters['min_capacity'],
            'max_price' => $filters['max_price'],
        ], fn ($value) => $value !== null);
    @endphp

    <section class="border-b border-stone-200 bg-white">
        <div class="mx-auto max-w-6xl px-4 py-10 sm:px-6 sm:py-12 lg:px-8">
            <p class="text-xs font-semibold uppercase tracking-widest text-brand-700">Kathmandu Valley</p>
            <h1 class="mt-2 font-display text-3xl font-semibold tracking-tight text-stone-900 sm:text-4xl">
                Banquet venues
            </h1>
            <p class="mt-3 max-w-2xl text-base leading-relaxed text-stone-600">
                Compare approved venues by district, guest capacity, and price per plate. Every listing shows its district badge.
            </p>

            <div class="mt-6 flex gap-2 overflow-x-auto pb-1" role="navigation" aria-label="Filter by district">
                <a
                    href="{{ route('banquets.index', $baseQuery) }}"
                    @class([
                        'inline-flex min-h-11 shrink-0 items-center rounded-full px-4 text-sm font-semibold ring-1 transition',
                        'bg-brand-800 text-white ring-brand-800' => $filters['district'] === null,
                        'bg-white text-stone-700 ring-stone-200 hover:bg-stone-50' => $filters['district'] !== null,
                    ])
                    @if ($filters['district'] === null) aria-current="page" @endif
                >
                    All districts
                </a>

                @foreach ($districts as $district)
                    <a
                        href="{{ route('banquets.index', array_merge($baseQuery, ['district' => $district->value])) }}"
                        @class([
                            'inline-flex min-h-11 shrink-0 items-center rounded-full px-4 text-sm font-semibold ring-1 transition',
                            'bg-brand-800 text-white ring-brand-800' => $filters['district'] === $district,
                            'bg-white text-stone-700 ring-stone-200 hover:bg-stone-50' => $filters['district'] !== $district,
                        ])
                        @if ($filters['district'] === $district) aria-current="page" @endif
                    >
                        {{ $district->label() }}
                    </a>
                @endforeach
            </div>
        </div>
    </section>

    <div class="mx-auto max-w-6xl px-4 py-8 sm:px-6 lg:px-8">
        @if ($errors->any())
            <div class="mb-6 rounded-xl bg-rose-50 p-4 text-sm text-rose-800 ring-1 ring-rose-200" role="alert">
                Please check your filters. Only Kathmandu, Lalitpur, and Bhaktapur are supported.
            </div>
        @endif

        <form method="GET" action="{{ route('banquets.index') }}" class="rounded-2xl bg-white p-4 shadow-sm ring-1 ring-stone-200 sm:p-5">
            @if ($filters['district'])
                <input type="hidden" name="district" value="{{ $filters['district']->value }}">
            @endif

            <div class="grid gap-4 sm:grid-cols-[1fr_1fr_auto] sm:items-end">
                <div>
                    <label for="min_capacity" class="block text-xs font-semibold uppercase tracking-wide text-stone-500">Minimum capacity</label>
                    <select id="min_capacity" name="min_capacity" class="mt-1.5 block min-h-12 w-full rounded-xl border-stone-300 bg-white text-base focus:border-brand-500 focus:ring-brand-500">
                        <option value="">Any capacity</option>
                        @foreach ($capacityOptions as $capacity)
                            <option value="{{ $capacity }}" @selected($filters['min_capacity'] === $capacity)>{{ $capacity }}+ guests</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="max_price" class="block text-xs font-semibold uppercase tracking-wide text-stone-500">Max price per plate</label>
                    <select id="max_price" name="max_price" class="mt-1.5 block min-h-12 w-full rounded-xl border-stone-300 bg-white text-base focus:border-brand-500 focus:ring-brand-500">
                        <option value="">Any price</option>
                        @foreach ($priceOptions as $price)
                            <option value="{{ $price }}" @selected($filters['max_price'] === $price)>Up to NPR {{ number_format($price) }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="flex gap-2">
                    <button type="submit" class="inline-flex min-h-12 flex-1 items-center justify-center rounded-xl bg-brand-700 px-5 text-sm font-semibold text-white hover:bg-brand-800 sm:flex-none">
                        Apply filters
                    </button>
                    @if ($hasActiveFilters)
                        <a href="{{ route('banquets.index') }}" class="inline-flex min-h-12 items-center justify-center rounded-xl px-4 text-sm font-semibold text-stone-700 ring-1 ring-stone-200 hover:bg-stone-50">
                            Clear
                        </a>
                    @endif
                </div>
            </div>
        </form>

        <div class="mt-6 flex flex-wrap items-center justify-between gap-2">
            <p class="text-sm font-medium text-stone-700">
                {{ $banquets->total() }} {{ \Illuminate\Support\Str::plural('venue', $banquets->total()) }}
                @if ($filters['district'])
                    in {{ $filters['district']->label() }}
                @endif
            </p>

            @if ($filters['min_capacity'])
                <span class="text-xs text-stone-500">At least {{ number_format($filters['min_capacity']) }} guests</span>
            @endif
        </div>

        @if ($banquets->isEmpty())
            <div class="mt-4 rounded-2xl border border-dashed border-stone-300 bg-white p-10 text-center">
                <span class="mx-auto inline-flex h-12 w-12 items-center justify-center rounded-full bg-stone-100 text-stone-600">
                    <x-icon name="building" class="h-6 w-6" />
                </span>

                @if ($hasActiveFilters)
                    <h2 class="mt-4 font-display text-xl font-semibold text-stone-900">No venues match these filters</h2>
                    <p class="mx-auto mt-2 max-w-md text-sm leading-relaxed text-stone-600">
                        Try a wider capacity or price range, or clear the filters to see every approved venue.
                    </p>
                    <a href="{{ route('banquets.index') }}" class="mt-5 inline-flex min-h-11 items-center justify-center rounded-xl bg-brand-700 px-5 text-sm font-semibold text-white hover:bg-brand-800">
                        Clear filters
                    </a>
                @else
                    <h2 class="mt-4 font-display text-xl font-semibold text-stone-900">No approved venues yet</h2>
                    <p class="mx-auto mt-2 max-w-md text-sm leading-relaxed text-stone-600">
                        We're verifying venue details before publishing them. Approved venues will appear here soon.
                    </p>
                    <a href="{{ route('contact') }}" class="mt-5 inline-flex min-h-11 items-center justify-center rounded-xl bg-brand-700 px-5 text-sm font-semibold text-white hover:bg-brand-800">
                        Talk to us
                    </a>
                @endif
            </div>
        @else
            <div class="mt-4 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($banquets as $banquet)
                    <x-venue-card :banquet="$banquet" />
                @endforeach
            </div>

            @if ($banquets->hasPages())
                <nav class="mt-8 flex items-center justify-between gap-3" aria-label="Pagination">
                    @if ($banquets->onFirstPage())
                        <span class="inline-flex min-h-11 items-center rounded-xl px-4 text-sm font-semibold text-stone-400 ring-1 ring-stone-200">
                            Previous
                        </span>
                    @else
                        <a href="{{ $banquets->previousPageUrl() }}" class="inline-flex min-h-11 items-center rounded-xl px-4 text-sm font-semibold text-brand-700 ring-1 ring-stone-200 hover:bg-white">
                            Previous
                        </a>
                    @endif

                    <span class="text-sm text-stone-600">Page {{ $banquets->currentPage() }} of {{ $banquets->lastPage() }}</span>

                    @if ($banquets->hasMorePages())
                        <a href="{{ $banquets->nextPageUrl() }}" class="inline-flex min-h-11 items-center rounded-xl px-4 text-sm font-semibold text-brand-700 ring-1 ring-stone-200 hover:bg-white">
                            Next
                        </a>
                    @else
                        <span class="inline-flex min-h-11 items-center rounded-xl px-4 text-sm font-semibold text-stone-400 ring-1 ring-stone-200">
                            Next
                        </span>
                    @endif
                </nav>
            @endif
        @endif
    </div>
@endsection
