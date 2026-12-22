<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="scroll-smooth">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>@hasSection('title'){{ trim($__env->yieldContent('title')) }} — @endif{{ config('app.name', 'The Banquet') }}</title>
        <meta name="description" content="@hasSection('meta_description'){{ trim($__env->yieldContent('meta_description')) }}@else Find and book banquet halls across Kathmandu, Lalitpur, and Bhaktapur.@endif">
        @stack('meta')

        @include('partials.pwa-head')

        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700|fraunces:500,600,700|noto-serif-devanagari:500,600|playfair-display:500,600,700&display=swap" rel="stylesheet" />

        <script>
            if (! window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
                document.documentElement.classList.add('motion-ready');
            }
        </script>

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="flex min-h-screen flex-col bg-surface font-sans text-on-surface antialiased selection:bg-marigold-gold selection:text-on-marigold-gold">
        <a href="#main-content" class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-[60] focus:rounded-lg focus:bg-primary focus:px-4 focus:py-3 focus:text-sm focus:font-semibold focus:text-white">
            Skip to content
        </a>

        @php
            $isHome = request()->routeIs('home');
            $siteLogoUrl = \App\Models\SiteSetting::publicUrl($site['site_logo'] ?? null);
            $siteName = $site['site_name'] ?? 'The Banquet';
        @endphp

        @if ($isHome)
            <header
                x-data="{ open: false, scrolled: false }"
                @keydown.escape.window="open = false"
                @scroll.window="scrolled = window.scrollY > 24"
                class="fixed inset-x-0 top-0 z-50 pt-[env(safe-area-inset-top)]"
            >
                <div
                    class="mx-auto w-full max-w-[1500px] px-4 transition-[padding] duration-300 ease-out sm:px-6 lg:px-12"
                    :class="scrolled ? 'pt-2' : 'pt-4'"
                >
                    <nav
                        aria-label="Primary"
                        class="flex items-center justify-between gap-3 rounded-full border border-gold-hairline/40 px-4 backdrop-blur-xl transition-all duration-300 ease-out sm:px-6"
                        :class="scrolled ? 'bg-espresso-deep/95 py-2 shadow-[0_18px_40px_-24px_rgba(0,0,0,0.85)]' : 'bg-espresso-deep/75 py-3'"
                    >
                        <a href="{{ route('home') }}" class="inline-flex min-h-11 items-center gap-2.5 rounded-full focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-marigold-gold" aria-label="{{ $siteName }} home">
                            @if ($siteLogoUrl)
                                <span class="inline-flex items-center rounded-full bg-surface px-3 py-1.5">
                                    <img src="{{ $siteLogoUrl }}" alt="{{ $siteName }}" class="h-8 w-auto max-w-[150px] object-contain">
                                </span>
                            @else
                                <span class="inline-flex h-9 w-9 items-center justify-center rounded-full border border-gold-hairline/50 bg-marigold-gold/15 text-marigold-gold" aria-hidden="true">
                                    <x-icon name="sparkles" class="h-5 w-5" />
                                </span>
                                <span class="flex flex-col leading-none">
                                    <span class="font-headline text-title-md text-on-espresso">{{ $siteName }}</span>
                                    <span class="mt-1 font-eyebrow text-[10px] uppercase tracking-[0.2em] text-marigold-gold">Kathmandu Valley</span>
                                </span>
                            @endif
                        </a>

                        <ul class="hidden items-center gap-8 md:flex">
                            <li>
                                <a
                                    href="{{ route('home') }}"
                                    @class([
                                        'inline-flex min-h-11 items-center rounded-lg font-label text-label-lg transition-colors duration-state-change',
                                        'text-marigold-gold' => request()->routeIs('home'),
                                        'text-on-espresso/85 hover:text-marigold-gold' => ! request()->routeIs('home'),
                                    ])
                                    @if (request()->routeIs('home')) aria-current="page" @endif
                                >
                                    Home
                                </a>
                            </li>
                            <li>
                                <a
                                    href="{{ route('banquets.index') }}"
                                    @class([
                                        'inline-flex min-h-11 items-center rounded-lg font-label text-label-lg transition-colors duration-state-change',
                                        'text-marigold-gold' => request()->routeIs('banquets.*'),
                                        'text-on-espresso/85 hover:text-marigold-gold' => ! request()->routeIs('banquets.*'),
                                    ])
                                    @if (request()->routeIs('banquets.*')) aria-current="page" @endif
                                >
                                    Venues
                                </a>
                            </li>
                            <li>
                                <a
                                    href="{{ route('contact') }}"
                                    @class([
                                        'inline-flex min-h-11 items-center rounded-lg font-label text-label-lg transition-colors duration-state-change',
                                        'text-marigold-gold' => request()->routeIs('contact'),
                                        'text-on-espresso/85 hover:text-marigold-gold' => ! request()->routeIs('contact'),
                                    ])
                                    @if (request()->routeIs('contact')) aria-current="page" @endif
                                >
                                    Contact
                                </a>
                            </li>
                        </ul>

                        <div class="flex items-center gap-1.5 sm:gap-3">
                            <a href="{{ route('banquets.index') }}" class="hidden min-h-11 items-center justify-center rounded-full bg-marigold-gold px-5 font-label text-label-lg text-on-marigold-gold transition-transform duration-state-change hover:-translate-y-0.5 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-gold-hairline sm:inline-flex">
                                Browse venues
                            </a>

                            @auth
                                <a href="{{ route('dashboard') }}" class="inline-flex min-h-11 items-center rounded-full px-2 font-label text-label-md text-on-espresso/85 transition-colors duration-state-change hover:text-marigold-gold md:hidden">
                                    Dashboard
                                </a>
                                <a href="{{ route('dashboard') }}" class="hidden min-h-11 items-center rounded-full px-2 font-label text-label-lg text-on-espresso/85 transition-colors duration-state-change hover:text-marigold-gold md:inline-flex">
                                    Dashboard
                                </a>
                            @else
                                <a href="{{ route('login') }}" class="inline-flex min-h-11 items-center rounded-full px-2 font-label text-label-md text-on-espresso/85 transition-colors duration-state-change hover:text-marigold-gold md:hidden">
                                    Login
                                </a>
                                <a href="{{ route('login') }}" class="hidden min-h-11 items-center rounded-full px-2 font-label text-label-lg text-on-espresso/85 transition-colors duration-state-change hover:text-marigold-gold md:inline-flex">
                                    Login
                                </a>
                            @endauth

                            <button
                                type="button"
                                @click="open = ! open"
                                :aria-expanded="open.toString()"
                                aria-controls="home-mobile-menu"
                                class="inline-flex h-11 w-11 items-center justify-center rounded-full border border-gold-hairline/40 bg-espresso-deep/60 text-on-espresso md:hidden"
                            >
                                <span class="sr-only">Toggle navigation</span>
                                <x-icon name="menu" x-show="! open" class="h-5 w-5" />
                                <x-icon name="close" x-show="open" x-cloak class="h-5 w-5" />
                            </button>
                        </div>
                    </nav>

                    <div id="home-mobile-menu" x-show="open" x-cloak x-transition.opacity class="mt-2 rounded-3xl border border-gold-hairline/40 bg-espresso-deep/95 p-4 shadow-2xl backdrop-blur-xl md:hidden">
                        <nav class="flex flex-col gap-1" aria-label="Mobile navigation">
                            <a
                                href="{{ route('home') }}"
                                @class([
                                    'flex min-h-12 items-center rounded-2xl px-4 font-label text-label-lg',
                                    'bg-marigold-gold text-on-marigold-gold' => request()->routeIs('home'),
                                    'text-on-espresso/85' => ! request()->routeIs('home'),
                                ])
                            >
                                Home
                            </a>
                            <a
                                href="{{ route('banquets.index') }}"
                                @class([
                                    'flex min-h-12 items-center rounded-2xl px-4 font-label text-label-lg',
                                    'bg-marigold-gold text-on-marigold-gold' => request()->routeIs('banquets.*'),
                                    'text-on-espresso/85' => ! request()->routeIs('banquets.*'),
                                ])
                            >
                                Browse venues
                            </a>
                            <a
                                href="{{ route('contact') }}"
                                @class([
                                    'flex min-h-12 items-center rounded-2xl px-4 font-label text-label-lg',
                                    'bg-marigold-gold text-on-marigold-gold' => request()->routeIs('contact'),
                                    'text-on-espresso/85' => ! request()->routeIs('contact'),
                                ])
                            >
                                Contact
                            </a>

                            <div class="pt-2">
                                @auth
                                    <a href="{{ route('dashboard') }}" class="flex min-h-12 items-center justify-center rounded-full bg-marigold-gold px-4 font-label text-label-lg text-on-marigold-gold">
                                        Dashboard
                                    </a>
                                @else
                                    <a href="{{ route('login') }}" class="flex min-h-12 items-center justify-center rounded-full border border-gold-hairline/50 bg-espresso-deep/60 px-4 font-label text-label-lg text-on-espresso">
                                        Login
                                    </a>
                                @endauth
                            </div>
                        </nav>
                    </div>
                </div>
            </header>
        @else
            <header x-data="{ open: false }" @keydown.escape.window="open = false" class="sticky top-0 z-40 border-b border-outline-variant bg-surface/90 pt-[env(safe-area-inset-top)] backdrop-blur-md">
                <div class="mx-auto flex h-16 max-w-7xl items-center justify-between gap-4 px-5 sm:h-20 sm:px-6 lg:px-8">
                    <a href="{{ route('home') }}" class="flex min-h-11 items-center gap-3 rounded-lg focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary" aria-label="{{ $siteName }} home">
                        @if ($siteLogoUrl)
                            <img src="{{ $siteLogoUrl }}" alt="{{ $siteName }}" class="h-11 w-auto max-w-[200px] object-contain sm:h-12">
                        @else
                            <span class="inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-primary text-marigold-gold shadow-sm">
                                <x-icon name="sparkles" class="h-5 w-5" />
                            </span>
                            <span class="flex flex-col leading-none">
                                <span class="font-headline text-headline-sm text-on-surface">{{ $siteName }}</span>
                                <span class="mt-1 font-eyebrow text-eyebrow uppercase text-on-surface-variant">Kathmandu Valley</span>
                            </span>
                        @endif
                    </a>

                    <nav class="hidden items-center gap-6 md:flex" aria-label="Main navigation">
                        <a
                            href="{{ route('home') }}"
                            @class([
                                'inline-flex min-h-11 items-center rounded-lg px-1 font-label text-label-lg transition-colors duration-state-change',
                                'text-primary' => request()->routeIs('home'),
                                'text-on-surface-variant hover:text-primary' => ! request()->routeIs('home'),
                            ])
                            @if (request()->routeIs('home')) aria-current="page" @endif
                        >
                            Home
                        </a>
                        <a
                            href="{{ route('banquets.index') }}"
                            @class([
                                'inline-flex min-h-11 items-center rounded-lg px-1 font-label text-label-lg transition-colors duration-state-change',
                                'text-primary' => request()->routeIs('banquets.*'),
                                'text-on-surface-variant hover:text-primary' => ! request()->routeIs('banquets.*'),
                            ])
                            @if (request()->routeIs('banquets.*')) aria-current="page" @endif
                        >
                            Venues
                        </a>
                        <a
                            href="{{ route('contact') }}"
                            @class([
                                'inline-flex min-h-11 items-center rounded-lg px-1 font-label text-label-lg transition-colors duration-state-change',
                                'text-primary' => request()->routeIs('contact'),
                                'text-on-surface-variant hover:text-primary' => ! request()->routeIs('contact'),
                            ])
                            @if (request()->routeIs('contact')) aria-current="page" @endif
                        >
                            Contact
                        </a>
                    </nav>

                    <div class="flex items-center gap-2 sm:gap-3">
                        <a href="{{ route('banquets.index') }}" class="hidden min-h-11 items-center justify-center rounded-full bg-marigold-gold px-5 font-label text-label-lg text-on-marigold-gold transition-transform duration-state-change hover:-translate-y-0.5 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary sm:inline-flex">
                            Browse venues
                        </a>

                        @auth
                            <a href="{{ route('dashboard') }}" class="hidden min-h-11 items-center rounded-lg px-2 font-label text-label-lg text-on-surface-variant transition-colors duration-state-change hover:text-primary md:inline-flex">
                                Dashboard
                            </a>
                        @else
                            <a href="{{ route('login') }}" class="hidden min-h-11 items-center rounded-lg px-2 font-label text-label-lg text-on-surface-variant transition-colors duration-state-change hover:text-primary md:inline-flex">
                                Login
                            </a>
                        @endauth

                        <button
                            type="button"
                            @click="open = ! open"
                            :aria-expanded="open.toString()"
                            aria-controls="mobile-menu"
                            class="inline-flex h-11 w-11 items-center justify-center rounded-full border border-outline-variant bg-surface-container-low text-on-surface md:hidden"
                        >
                            <span class="sr-only">Toggle navigation</span>
                            <x-icon name="menu" x-show="! open" class="h-5 w-5" />
                            <x-icon name="close" x-show="open" x-cloak class="h-5 w-5" />
                        </button>
                    </div>
                </div>

                <div id="mobile-menu" x-show="open" x-cloak x-transition.opacity class="border-t border-outline-variant bg-surface md:hidden">
                    <nav class="mx-auto max-w-7xl space-y-1 px-5 py-3" aria-label="Mobile navigation">
                        <a
                            href="{{ route('home') }}"
                            @class([
                                'flex min-h-12 items-center rounded-lg px-3 font-label text-label-lg',
                                'bg-primary text-on-primary' => request()->routeIs('home'),
                                'text-on-surface-variant' => ! request()->routeIs('home'),
                            ])
                        >
                            Home
                        </a>
                        <a
                            href="{{ route('banquets.index') }}"
                            @class([
                                'flex min-h-12 items-center rounded-lg px-3 font-label text-label-lg',
                                'bg-primary text-on-primary' => request()->routeIs('banquets.*'),
                                'text-on-surface-variant' => ! request()->routeIs('banquets.*'),
                            ])
                        >
                            Browse venues
                        </a>
                        <a
                            href="{{ route('contact') }}"
                            @class([
                                'flex min-h-12 items-center rounded-lg px-3 font-label text-label-lg',
                                'bg-primary text-on-primary' => request()->routeIs('contact'),
                                'text-on-surface-variant' => ! request()->routeIs('contact'),
                            ])
                        >
                            Contact
                        </a>

                        <div class="pt-2">
                            @auth
                                <a href="{{ route('dashboard') }}" class="flex min-h-12 items-center justify-center rounded-full bg-marigold-gold px-4 font-label text-label-lg text-on-marigold-gold">
                                    Dashboard
                                </a>
                            @else
                                <a href="{{ route('login') }}" class="flex min-h-12 items-center justify-center rounded-full border border-outline-variant bg-surface-container-low px-4 font-label text-label-lg text-on-surface">
                                    Login
                                </a>
                            @endauth
                        </div>
                    </nav>
                </div>
            </header>
        @endif

        <main id="main-content" class="flex-1">
            @yield('content')
        </main>

        <footer class="border-t border-gold-hairline/50 bg-espresso-deep text-on-espresso">
            <div class="mx-auto grid max-w-[1500px] gap-10 px-5 py-14 sm:px-6 md:grid-cols-12 lg:px-12">
                <div class="flex flex-col gap-4 md:col-span-6">
                    <a href="{{ route('home') }}" class="inline-flex w-fit items-center gap-3 rounded-lg" aria-label="{{ $siteName }} home">
                        @if ($siteLogoUrl)
                            <span class="inline-flex items-center rounded-xl bg-surface px-3 py-2">
                                <img src="{{ $siteLogoUrl }}" alt="{{ $siteName }}" class="h-9 w-auto max-w-[180px] object-contain">
                            </span>
                        @else
                            <span class="inline-flex h-10 w-10 items-center justify-center rounded-full border border-gold-hairline/50 bg-marigold-gold/15 text-marigold-gold" aria-hidden="true">
                                <x-icon name="sparkles" class="h-5 w-5" />
                            </span>
                            <span class="font-headline text-headline-sm text-on-espresso">{{ $siteName }}</span>
                        @endif
                    </a>
                    <p class="max-w-md font-body text-body-md text-on-espresso/70">
                        Curated banquet halls, heritage courtyards, and transparent per-plate packages across Kathmandu, Lalitpur, and Bhaktapur.
                    </p>
                    <p class="font-eyebrow text-eyebrow uppercase text-marigold-gold">Kathmandu · Lalitpur · Bhaktapur</p>
                </div>

                <div class="flex flex-col gap-2 md:col-span-3">
                    <h2 class="font-eyebrow text-eyebrow uppercase text-marigold-gold">Quick links</h2>
                    <a href="{{ route('home') }}" class="inline-flex min-h-11 items-center font-body text-body-sm text-on-espresso/75 transition-colors duration-state-change hover:text-marigold-gold">Home</a>
                    <a href="{{ route('banquets.index') }}" class="inline-flex min-h-11 items-center font-body text-body-sm text-on-espresso/75 transition-colors duration-state-change hover:text-marigold-gold">Browse venues</a>
                    @foreach (\App\Enums\District::cases() as $district)
                        <a href="{{ route('banquets.index', ['district' => $district->value]) }}" class="inline-flex min-h-11 items-center font-body text-body-sm text-on-espresso/75 transition-colors duration-state-change hover:text-marigold-gold">
                            {{ $district->label() }} venues
                        </a>
                    @endforeach
                    <a href="{{ route('contact') }}" class="inline-flex min-h-11 items-center font-body text-body-sm text-on-espresso/75 transition-colors duration-state-change hover:text-marigold-gold">Contact</a>
                </div>

                <div class="flex flex-col gap-2 md:col-span-3">
                    <h2 class="font-eyebrow text-eyebrow uppercase text-marigold-gold">Contact details</h2>

                    @if ($contactLinks['tel'] ?? null)
                        <a href="{{ $contactLinks['tel'] }}" class="inline-flex min-h-11 items-center gap-2 font-body text-body-sm text-on-espresso/75 tabular-nums transition-colors duration-state-change hover:text-marigold-gold">
                            <x-icon name="phone" class="h-4 w-4 shrink-0 text-marigold-gold" />
                            {{ $site['phone'] ?? '' }}
                        </a>
                    @endif

                    @if ($contactLinks['whatsapp'] ?? null)
                        <a href="{{ $contactLinks['whatsapp'] }}" target="_blank" rel="noopener" class="inline-flex min-h-11 items-center gap-2 font-body text-body-sm text-on-espresso/75 transition-colors duration-state-change hover:text-marigold-gold">
                            <x-icon name="chat" class="h-4 w-4 shrink-0 text-marigold-gold" />
                            WhatsApp
                        </a>
                    @endif

                    @if (! empty($site['email']))
                        <a href="mailto:{{ $site['email'] }}" class="inline-flex min-h-11 items-center gap-2 font-body text-body-sm text-on-espresso/75 transition-colors duration-state-change hover:text-marigold-gold">
                            <x-icon name="mail" class="h-4 w-4 shrink-0 text-marigold-gold" />
                            {{ $site['email'] }}
                        </a>
                    @endif

                    @if (! empty($site['address']))
                        <p class="flex items-start gap-2 pt-1 font-body text-body-sm text-on-espresso/75">
                            <x-icon name="map-pin" class="mt-0.5 h-4 w-4 shrink-0 text-marigold-gold" />
                            <span>{{ $site['address'] }}</span>
                        </p>
                    @endif
                </div>
            </div>

            <div class="border-t border-gold-hairline/20">
                <div class="mx-auto flex max-w-[1500px] flex-col gap-2 px-5 pt-5 pb-[calc(1.25rem+env(safe-area-inset-bottom))] font-body text-body-sm text-on-espresso/60 sm:flex-row sm:items-center sm:justify-between sm:px-6 lg:px-12">
                    <p>&copy; {{ date('Y') }} {{ config('app.name', 'The Banquet') }}. All rights reserved.</p>
                    <p class="font-label text-label-sm text-gold-hairline">Made for Kathmandu Valley</p>
                </div>
            </div>
        </footer>
    </body>
</html>
