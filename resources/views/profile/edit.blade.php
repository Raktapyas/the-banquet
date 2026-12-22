@extends('layouts.admin')

@section('title', 'Profile')

@section('content')
    @php
        $initial = \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($user->name, 0, 1));
    @endphp

    <div class="flex flex-col gap-6">
        <section class="flex flex-col gap-1.5 border-b border-gold-hairline/25 pb-5">
            <span class="font-eyebrow text-eyebrow uppercase text-marigold-gold">Account</span>
            <h1 class="font-headline text-headline-lg-mobile text-on-espresso md:text-headline-lg">Your profile.</h1>
            <p class="max-w-2xl font-body text-body-sm text-on-espresso-muted text-pretty md:text-body-md">
                The identity behind your admin access. Update your details, secure your password, and manage your account.
            </p>
        </section>

        <div class="grid grid-cols-1 items-start gap-6 lg:grid-cols-12">
            <div class="order-2 lg:order-none lg:col-span-7 lg:col-start-1 lg:row-start-1">
                @include('profile.partials.update-profile-information-form')
            </div>

            <div class="order-3 lg:order-none lg:col-span-7 lg:col-start-1 lg:row-start-2">
                @include('profile.partials.update-password-form')
            </div>

            <section class="order-1 flex flex-col items-center gap-5 rounded-3xl border border-gold-hairline/25 bg-espresso-panel p-7 text-center ledger-shadow lg:order-none lg:col-span-5 lg:col-start-8 lg:row-start-1 lg:p-8">
                <div class="flex h-20 w-20 shrink-0 items-center justify-center rounded-full border border-gold-hairline/45 bg-gradient-to-br from-primary via-espresso to-espresso-deep shadow-inner">
                    <span class="font-headline text-headline-lg text-marigold-gold" aria-hidden="true">{{ $initial }}</span>
                </div>

                <div class="flex min-w-0 flex-col items-center gap-1">
                    <h2 class="font-headline text-headline-sm leading-tight text-on-espresso">{{ $user->name }}</h2>
                    <span class="max-w-full truncate font-body text-body-sm text-on-espresso-muted">{{ $user->email }}</span>
                </div>

                <span class="inline-flex items-center rounded-full border border-marigold-gold/55 bg-marigold-gold/15 px-3.5 py-1 font-label text-label-md text-marigold-gold">
                    {{ $user->role->label() }}
                </span>

                <div class="w-full border-t border-gold-hairline/25" aria-hidden="true"></div>

                <div class="flex w-full flex-col items-center gap-1.5">
                    <span class="font-body text-body-sm tabular-nums text-on-espresso-muted">
                        Member since {{ $user->created_at?->format('M Y') ?? '—' }}
                    </span>
                    <a href="{{ route('dashboard') }}" class="inline-flex min-h-11 items-center justify-center gap-1.5 rounded-full px-4 font-label text-label-md text-on-espresso-muted transition-colors duration-state-change hover:text-marigold-gold focus:outline-none focus:ring-2 focus:ring-marigold-gold/60">
                        <x-icon name="arrow-left" class="h-4 w-4" />
                        <span>Back to dashboard</span>
                    </a>
                </div>
            </section>

            <div class="order-4 lg:order-none lg:col-span-5 lg:col-start-8 lg:row-start-2">
                @include('profile.partials.delete-user-form')
            </div>
        </div>
    </div>
@endsection
