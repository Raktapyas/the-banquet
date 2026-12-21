@props(['text', 'label' => 'QR code'])

<div {{ $attributes->merge(['class' => 'inline-block h-44 w-44 rounded-2xl bg-white p-2 ring-1 ring-stone-200']) }}>
    {!! \App\Support\QrCode::svg($text, $label) !!}
</div>
