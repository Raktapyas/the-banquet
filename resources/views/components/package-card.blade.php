@props(['package', 'showVenue' => false])

@php
    $banquet = $package->relationLoaded('banquet') ? $package->banquet : null;
    $features = is_array($package->features) ? $package->features : [];
@endphp

<article class="flex h-full flex-col rounded-2xl bg-white p-5 shadow-sm ring-1 ring-stone-200">
    <div class="flex flex-wrap items-center justify-between gap-2">
        <span class="inline-flex items-center rounded-full bg-brand-50 px-2.5 py-1 text-xs font-semibold text-brand-800 ring-1 ring-inset ring-brand-200">
            {{ $package->type->label() }}
        </span>

        @if ($package->includes_hall)
            <span class="inline-flex items-center gap-1 text-xs font-medium text-emerald-700">
                <x-icon name="check" class="h-3.5 w-3.5" />
                Hall included
            </span>
        @else
            <span class="text-xs font-medium text-stone-500">+ hall charge</span>
        @endif
    </div>

    <h3 class="mt-3 font-display text-lg font-semibold text-stone-900">{{ $package->name }}</h3>

    @if ($showVenue && $banquet)
        <p class="mt-0.5 text-sm text-stone-500">{{ $banquet->name }}</p>
    @endif

    @if ($package->description)
        <p class="mt-2 text-sm leading-relaxed text-stone-600">{{ $package->description }}</p>
    @endif

    @if ($features !== [])
        <ul class="mt-4 space-y-1.5">
            @foreach ($features as $feature)
                <li class="flex items-start gap-2 text-sm text-stone-700">
                    <x-icon name="check" class="mt-0.5 h-4 w-4 shrink-0 text-brand-600" />
                    <span>{{ $feature }}</span>
                </li>
            @endforeach
        </ul>
    @endif

    <div class="mt-auto flex items-end justify-between gap-3 border-t border-stone-100 pt-4">
        <p>
            <span class="block text-xs uppercase tracking-wide text-stone-500">Per plate</span>
            <span class="font-display text-xl font-semibold text-stone-900">NPR {{ number_format((float) $package->price_per_plate) }}</span>
        </p>

        @if ($showVenue && $banquet)
            <a href="{{ route('banquets.show', $banquet) }}" class="inline-flex min-h-11 items-center gap-1 text-sm font-semibold text-brand-700">
                View venue
                <x-icon name="arrow-right" class="h-4 w-4" />
            </a>
        @endif
    </div>
</article>
