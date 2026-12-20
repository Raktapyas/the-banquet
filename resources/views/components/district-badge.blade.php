@props(['district'])

@php
    $district = $district instanceof \App\Enums\District ? $district : \App\Enums\District::from($district);

    $styles = match ($district) {
        \App\Enums\District::Kathmandu => 'bg-amber-100 text-amber-900 ring-amber-200',
        \App\Enums\District::Lalitpur => 'bg-emerald-100 text-emerald-900 ring-emerald-200',
        \App\Enums\District::Bhaktapur => 'bg-rose-100 text-rose-900 ring-rose-200',
    };
@endphp

<span {{ $attributes->merge(['class' => "inline-flex items-center gap-1 rounded-full px-2.5 py-1 text-xs font-semibold ring-1 ring-inset {$styles}"]) }}>
    <x-icon name="map-pin" class="h-3.5 w-3.5" />
    {{ $district->label() }}
</span>
