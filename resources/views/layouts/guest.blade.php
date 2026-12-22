@props([
    'title' => 'Admin sign in',
    'eyebrow' => 'Admin access',
    'heading' => null,
    'subheading' => null,
])

@php
    $siteLogoUrl = \App\Models\SiteSetting::logoUrl();
    $siteName = \App\Models\SiteSetting::value('site_name', 'The Banquet');
@endphp

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ $title }} — {{ $siteName }}</title>

        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700|fraunces:500,600,700|noto-sans-devanagari:500,600&display=swap" rel="stylesheet" />

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="admin-shell bg-surface font-body text-on-surface antialiased selection:bg-marigold-gold selection:text-on-marigold-gold">
        <main class="flex min-h-screen w-full flex-col lg:flex-row">
            <section
                aria-label="Brand introduction"
                class="relative flex min-h-[210px] w-full shrink-0 flex-col justify-between overflow-hidden border-b border-gold-hairline/25 bg-espresso px-5 py-5 candlelit-grain sm:px-10 lg:min-h-screen lg:w-[58%] lg:border-b-0 lg:border-r lg:px-16 lg:py-12"
            >
                <svg aria-hidden="true" viewBox="0 0 600 900" fill="none" class="pointer-events-none absolute inset-0 h-full w-full opacity-[0.07]" preserveAspectRatio="xMaxYMid slice">
                    <path d="M140 900V380C140 215 270 110 420 55C570 110 700 215 700 380V900" stroke="#D4A359" stroke-width="0.9" />
                    <path d="M180 900V395C180 250 292 155 420 105C548 155 660 250 660 395V900" stroke="#D4A359" stroke-width="0.9" />
                    <path d="M220 900V410C220 285 314 200 420 155C526 200 620 285 620 410V900" stroke="#D4A359" stroke-width="0.9" />
                    <g stroke="#D4A359" stroke-width="0.75">
                        <path d="M420 155L450 185L420 215L390 185Z" />
                        <path d="M420 215L450 245L420 275L390 245Z" />
                        <path d="M360 215L390 245L360 275L330 245Z" />
                        <path d="M480 215L510 245L480 275L450 245Z" />
                        <path d="M420 275L450 305L420 335L390 305Z" />
                        <circle cx="420" cy="245" r="7" />
                        <circle cx="420" cy="185" r="4" />
                        <circle cx="360" cy="245" r="4" />
                        <circle cx="480" cy="245" r="4" />
                    </g>
                </svg>

                <div class="relative z-10 flex items-center justify-between gap-3">
                    <a href="{{ url('/') }}" class="inline-flex items-center gap-2.5" aria-label="{{ $siteName }} home">
                        @if ($siteLogoUrl)
                            <span class="inline-flex items-center rounded-2xl border border-gold-hairline/35 bg-surface px-2.5 py-2">
                                <img src="{{ $siteLogoUrl }}" alt="{{ $siteName }}" class="h-7 w-auto max-w-[150px] object-contain">
                            </span>
                        @else
                            <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg border border-gold-hairline/25 bg-primary/70">
                                <x-icon name="sparkles" class="h-4 w-4 text-marigold-gold/90" />
                            </span>
                            <span class="font-headline text-title-md tracking-tight text-on-espresso/90">{{ $siteName }}</span>
                        @endif
                    </a>

                    <div class="flex flex-col items-end gap-1 lg:hidden">
                        <div class="h-px w-10 bg-gold-hairline/45" aria-hidden="true"></div>
                        <span class="font-devanagari-sans text-body-sm text-marigold-gold/85">स्वागतम्</span>
                    </div>
                </div>

                <div class="relative z-10 my-6 flex max-w-xl flex-col gap-3 sm:gap-5 lg:my-0">
                    <span class="font-eyebrow text-eyebrow uppercase text-marigold-gold/80">Kathmandu · Lalitpur · Bhaktapur</span>
                    <h1 class="font-headline text-headline-lg-mobile font-medium text-on-espresso text-balance lg:text-[54px] lg:leading-[1.04] lg:tracking-[-0.025em]">
                        Every hall, every date, in one ledger.
                    </h1>
                    <p class="hidden max-w-md font-body text-body-md text-on-espresso-muted/90 text-pretty lg:block">
                        Operations console for verified banquet halls, auspicious lagan holds, and escrow settlements across the valley.
                    </p>
                </div>

                <div class="relative z-10 hidden flex-col gap-3.5 lg:flex">
                    <div class="h-px w-16 bg-gold-hairline/45" aria-hidden="true"></div>
                    <span class="font-devanagari-sans text-title-lg text-marigold-gold/85">स्वागतम्</span>
                </div>
            </section>

            <section
                aria-label="Admin sign in"
                class="flex w-full flex-1 items-center justify-center bg-surface px-5 py-8 sm:px-10 lg:w-[42%] lg:px-12 lg:py-12"
            >
                <div class="flex w-full max-w-[440px] flex-col gap-6">
                    <div class="flex flex-col gap-6 rounded-3xl border border-gold-hairline/[0.28] bg-espresso-panel p-6 ledger-shadow sm:p-9">
                        @if ($heading)
                            <div class="flex flex-col gap-2">
                                <span class="font-eyebrow text-eyebrow uppercase text-marigold-gold">{{ $eyebrow }}</span>
                                <h2 class="font-headline text-headline-md text-on-espresso sm:text-headline-lg">{{ $heading }}</h2>
                                @if ($subheading)
                                    <p class="font-body text-body-sm text-on-espresso-muted sm:text-body-md">{{ $subheading }}</p>
                                @endif
                            </div>
                        @endif

                        {{ $slot }}

                        <div class="flex flex-wrap items-center justify-between gap-3 border-t border-gold-hairline/20 pt-4">
                            <a href="{{ url('/') }}" class="inline-flex min-h-11 items-center font-label text-label-md text-terracotta transition-colors duration-state-change hover:underline">
                                ← Back to public site
                            </a>
                            <span class="font-body text-body-sm text-on-espresso-muted">Admin access only</span>
                        </div>
                    </div>
                </div>
            </section>
        </main>
    </body>
</html>
