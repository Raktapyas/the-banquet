@props(['status'])

@php
    $label = $status->label();

    if ($status instanceof \App\Enums\BanquetStatus) {
        $tone = match ($status) {
            \App\Enums\BanquetStatus::Pending => 'amber',
            \App\Enums\BanquetStatus::Approved => 'emerald',
            \App\Enums\BanquetStatus::Rejected => 'rose',
        };
    } elseif ($status instanceof \App\Enums\BookingStatus) {
        $tone = match ($status) {
            \App\Enums\BookingStatus::PendingPayment => 'amber',
            \App\Enums\BookingStatus::PendingApproval => 'sky',
            \App\Enums\BookingStatus::Confirmed => 'emerald',
            \App\Enums\BookingStatus::Rejected => 'rose',
            \App\Enums\BookingStatus::Cancelled, \App\Enums\BookingStatus::Expired => 'stone',
        };
    } elseif ($status instanceof \App\Enums\PaymentStatus) {
        $tone = match ($status) {
            \App\Enums\PaymentStatus::Initiated => 'stone',
            \App\Enums\PaymentStatus::Pending => 'amber',
            \App\Enums\PaymentStatus::Success => 'emerald',
            \App\Enums\PaymentStatus::Failed => 'rose',
            \App\Enums\PaymentStatus::Refunded => 'violet',
        };
    } else {
        $tone = 'stone';
    }

    $toneClasses = match ($tone) {
        'amber' => 'bg-amber-50 text-amber-800 ring-amber-200',
        'emerald' => 'bg-emerald-50 text-emerald-700 ring-emerald-200',
        'rose' => 'bg-rose-50 text-rose-700 ring-rose-200',
        'sky' => 'bg-sky-50 text-sky-700 ring-sky-200',
        'violet' => 'bg-violet-50 text-violet-700 ring-violet-200',
        default => 'bg-stone-100 text-stone-700 ring-stone-200',
    };
@endphp

<span {{ $attributes->merge(['class' => "inline-flex items-center whitespace-nowrap rounded-full px-2.5 py-1 text-xs font-semibold ring-1 ring-inset {$toneClasses}"]) }}>
    {{ $label }}
</span>
