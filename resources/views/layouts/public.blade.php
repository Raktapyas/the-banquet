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

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="flex min-h-screen flex-col bg-surface font-sans text-on-surface antialiased selection:bg-marigold-gold selection:text-on-marigold-gold">
        <a href="#main-content" class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-50 focus:rounded-lg focus:bg-primary focus:px-4 focus:py-3 focus:text-sm focus:font-semibold focus:text-white">
            Skip to content
        </a>

        @php
            $siteLogoUrl = \App\Models\SiteSetting::publicUrl($site['site_logo'] ?? null);
            $siteName = $site['site_name'] ?? 'The Banquet';
        @endphp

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

        <main id="main-content" class="flex-1">
            @yield('content')
        </main>

        <footer class="border-t border-gold-hairline/25 bg-espresso text-on-espresso">
            <div class="mx-auto grid max-w-7xl gap-10 px-5 py-14 sm:px-6 md:grid-cols-12 lg:px-8">
                <div class="flex flex-col gap-4 md:col-span-5">
                    <a href="{{ route('home') }}" class="inline-flex items-center gap-3 rounded-lg" aria-label="{{ $siteName }} home">
                        @if ($siteLogoUrl)
                            <span class="inline-flex items-center rounded-xl bg-surface px-3 py-2">
                                <img src="{{ $siteLogoUrl }}" alt="{{ $siteName }}" class="h-9 w-auto max-w-[180px] object-contain">
                            </span>
                        @else
                            <span class="inline-flex h-10 w-10 items-center justify-center rounded-xl bg-primary text-marigold-gold">
                                <x-icon name="sparkles" class="h-5 w-5" />
                            </span>
                            <span class="font-headline text-headline-sm text-on-espresso">{{ $siteName }}</span>
                        @endif
                    </a>
                    <p class="max-w-sm font-body text-body-md text-on-espresso/80">
                        Honest banquet discovery across Kathmandu, Lalitpur, and Bhaktapur — compare capacity, check dates, and reserve without an account.
                    </p>
                    <p class="font-eyebrow text-eyebrow uppercase text-marigold-gold">Kathmandu · Lalitpur · Bhaktapur</p>
                </div>

                <div class="flex flex-col gap-2 md:col-span-3">
                    <h2 class="font-eyebrow text-eyebrow uppercase text-marigold-gold">Quick links</h2>
                    <a href="{{ route('home') }}" class="inline-flex min-h-11 items-center font-body text-body-sm text-on-espresso/85 hover:text-marigold-gold">Home</a>
                    <a href="{{ route('banquets.index') }}" class="inline-flex min-h-11 items-center font-body text-body-sm text-on-espresso/85 hover:text-marigold-gold">Browse venues</a>
                    @foreach (\App\Enums\District::cases() as $district)
                        <a href="{{ route('banquets.index', ['district' => $district->value]) }}" class="inline-flex min-h-11 items-center font-body text-body-sm text-on-espresso/85 hover:text-marigold-gold">
                            {{ $district->label() }} venues
                        </a>
                    @endforeach
                    <a href="{{ route('contact') }}" class="inline-flex min-h-11 items-center font-body text-body-sm text-on-espresso/85 hover:text-marigold-gold">Contact</a>
                </div>

                <div class="flex flex-col gap-2 md:col-span-4">
                    <h2 class="font-eyebrow text-eyebrow uppercase text-marigold-gold">Contact details</h2>

                    @if ($contactLinks['tel'] ?? null)
                        <a href="{{ $contactLinks['tel'] }}" class="inline-flex min-h-11 items-center gap-2 font-body text-body-sm text-on-espresso/85 tabular-nums hover:text-marigold-gold">
                            <x-icon name="phone" class="h-4 w-4 shrink-0 text-marigold-gold" />
                            {{ $site['phone'] ?? '' }}
                        </a>
                    @endif

                    @if ($contactLinks['whatsapp'] ?? null)
                        <a href="{{ $contactLinks['whatsapp'] }}" target="_blank" rel="noopener" class="inline-flex min-h-11 items-center gap-2 font-body text-body-sm text-on-espresso/85 hover:text-marigold-gold">
                            <x-icon name="chat" class="h-4 w-4 shrink-0 text-marigold-gold" />
                            WhatsApp
                        </a>
                    @endif

                    @if (! empty($site['email']))
                        <a href="mailto:{{ $site['email'] }}" class="inline-flex min-h-11 items-center gap-2 font-body text-body-sm text-on-espresso/85 hover:text-marigold-gold">
                            <x-icon name="mail" class="h-4 w-4 shrink-0 text-marigold-gold" />
                            {{ $site['email'] }}
                        </a>
                    @endif

                    @if (! empty($site['address']))
                        <p class="flex items-start gap-2 pt-1 font-body text-body-sm text-on-espresso/85">
                            <x-icon name="map-pin" class="mt-0.5 h-4 w-4 shrink-0 text-marigold-gold" />
                            <span>{{ $site['address'] }}</span>
                        </p>
                    @endif
                </div>
            </div>

            <div class="border-t border-gold-hairline/20">
                <div class="mx-auto flex max-w-7xl flex-col gap-2 px-5 pt-5 pb-[calc(1.25rem+env(safe-area-inset-bottom))] font-body text-body-sm text-on-espresso/70 sm:flex-row sm:items-center sm:justify-between sm:px-6 lg:px-8">
                    <p>&copy; {{ date('Y') }} {{ config('app.name', 'The Banquet') }}. All rights reserved.</p>
                    <p>Made for Kathmandu Valley</p>
                </div>
            </div>
        </footer>
    </body>
</html>
