@props(['district'])

@php
    $district = $district instanceof \App\Enums\District ? $district : \App\Enums\District::from($district);

    $styles = match ($district) {
        \App\Enums\District::Kathmandu => 'border-marigold-gold/40 text-marigold-gold',
        \App\Enums\District::Lalitpur => 'border-himalayan-pine/60 text-[#9BC4AE]',
        \App\Enums\District::Bhaktapur => 'border-terracotta/50 text-terracotta',
    };
@endphp

<span {{ $attributes->merge(['class' => "inline-flex items-center gap-1 rounded-full border bg-espresso-deep px-2.5 py-1 font-label text-label-md {$styles}"]) }}>
    <x-icon name="map-pin" class="h-3.5 w-3.5" />
    {{ $district->label() }}
</span>
