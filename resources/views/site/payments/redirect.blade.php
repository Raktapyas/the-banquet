@extends('layouts.public')

@section('title', 'Redirecting to '.$provider->label())

@push('meta')
    <meta name="robots" content="noindex,nofollow">
@endpush

@section('content')
    <div class="mx-auto flex max-w-lg flex-col items-center px-4 py-16 sm:px-6">
        <div class="w-full rounded-2xl bg-white p-6 text-center shadow-sm ring-1 ring-stone-200 sm:p-8">
            <p class="text-xs font-semibold uppercase tracking-widest text-brand-700">Secure payment</p>
            <h1 class="mt-2 font-display text-2xl font-semibold tracking-tight text-stone-900">
                Redirecting to {{ $provider->label() }}…
            </h1>
            <p class="mt-3 text-sm leading-relaxed text-stone-600">
                You are being taken to {{ $provider->label() }} to complete payment for booking {{ $booking->booking_code }}.
                If the page does not redirect automatically, continue below.
            </p>

            <form method="POST" action="{{ $action }}" x-data x-init="$el.submit()" class="mt-6">
                @foreach ($fields as $name => $value)
                    <input type="hidden" name="{{ $name }}" value="{{ $value }}">
                @endforeach

                <button type="submit" class="inline-flex min-h-12 w-full items-center justify-center rounded-xl bg-brand-700 px-5 text-sm font-semibold text-white hover:bg-brand-800">
                    Continue to {{ $provider->label() }}
                </button>
            </form>
        </div>
    </div>
@endsection
