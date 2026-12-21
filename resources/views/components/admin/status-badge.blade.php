@props(['status'])

@php
    $label = $status->label();

    if ($status instanceof \App\Enums\BanquetStatus) {
        $tone = match ($status) {
            \App\Enums\BanquetStatus::Pending => 'marigold',
            \App\Enums\BanquetStatus::Approved => 'pine',
            \App\Enums\BanquetStatus::Rejected => 'terracotta',
        };
    } elseif ($status instanceof \App\Enums\BookingStatus) {
        $tone = match ($status) {
            \App\Enums\BookingStatus::PendingPayment,
            \App\Enums\BookingStatus::PendingApproval => 'marigold',
            \App\Enums\BookingStatus::Confirmed => 'pine',
            \App\Enums\BookingStatus::Rejected,
            \App\Enums\BookingStatus::Cancelled => 'terracotta',
            \App\Enums\BookingStatus::Expired => 'muted',
        };
    } elseif ($status instanceof \App\Enums\PaymentStatus) {
        $tone = match ($status) {
            \App\Enums\PaymentStatus::Pending => 'marigold',
            \App\Enums\PaymentStatus::Success => 'pine',
            \App\Enums\PaymentStatus::Failed,
            \App\Enums\PaymentStatus::Refunded => 'terracotta',
            \App\Enums\PaymentStatus::Initiated => 'muted',
        };
    } else {
        $tone = 'muted';
    }

    $toneClasses = match ($tone) {
        'marigold' => 'bg-espresso-deep border border-marigold-gold/60 text-marigold-gold',
        'pine' => 'bg-himalayan-pine text-on-himalayan-pine',
        'terracotta' => 'bg-espresso-deep border border-terracotta/60 text-terracotta',
        default => 'bg-espresso border border-gold-hairline/25 text-on-espresso-muted',
    };
@endphp

<span {{ $attributes->merge(['class' => "inline-flex items-center whitespace-nowrap rounded-full px-2.5 py-1 font-label text-label-md {$toneClasses}"]) }}>
    {{ $label }}
</span>
