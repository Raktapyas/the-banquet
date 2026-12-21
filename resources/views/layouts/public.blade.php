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
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700|playfair-display:500,600,700&display=swap" rel="stylesheet" />

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="flex min-h-screen flex-col bg-stone-50 font-sans text-stone-900 antialiased">
        <a href="#main-content" class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-50 focus:rounded-lg focus:bg-brand-700 focus:px-4 focus:py-3 focus:text-sm focus:font-semibold focus:text-white">
            Skip to content
        </a>

        <header x-data="{ open: false }" @keydown.escape.window="open = false" class="sticky top-0 z-40 border-b border-stone-200/80 bg-white/95 pt-[env(safe-area-inset-top)] backdrop-blur">
            <div class="mx-auto flex h-16 max-w-6xl items-center justify-between gap-4 px-4 sm:px-6 lg:px-8">
                <a href="{{ route('home') }}" class="flex min-h-11 items-center gap-2.5 rounded-lg" aria-label="The Banquet home">
                    <span class="inline-flex h-10 w-10 items-center justify-center rounded-xl bg-brand-900 text-amber-200 shadow-sm">
                        <x-icon name="sparkles" class="h-5 w-5" />
                    </span>
                    <span class="leading-tight">
                        <span class="block font-display text-lg font-semibold text-stone-900">The Banquet</span>
                        <span class="block text-[10px] font-medium uppercase tracking-widest text-stone-500">Kathmandu Valley</span>
                    </span>
                </a>

                <nav class="hidden items-center gap-1 md:flex" aria-label="Main navigation">
                    <a
                        href="{{ route('home') }}"
                        @class([
                            'inline-flex min-h-11 items-center rounded-lg px-3.5 text-sm font-medium transition',
                            'bg-brand-50 text-brand-800' => request()->routeIs('home'),
                            'text-stone-600 hover:bg-stone-100 hover:text-stone-900' => ! request()->routeIs('home'),
                        ])
                        @if (request()->routeIs('home')) aria-current="page" @endif
                    >
                        Home
                    </a>
                    <a
                        href="{{ route('banquets.index') }}"
                        @class([
                            'inline-flex min-h-11 items-center rounded-lg px-3.5 text-sm font-medium transition',
                            'bg-brand-50 text-brand-800' => request()->routeIs('banquets.*'),
                            'text-stone-600 hover:bg-stone-100 hover:text-stone-900' => ! request()->routeIs('banquets.*'),
                        ])
                        @if (request()->routeIs('banquets.*')) aria-current="page" @endif
                    >
                        Venues
                    </a>
                    <a
                        href="{{ route('contact') }}"
                        @class([
                            'inline-flex min-h-11 items-center rounded-lg px-3.5 text-sm font-medium transition',
                            'bg-brand-50 text-brand-800' => request()->routeIs('contact'),
                            'text-stone-600 hover:bg-stone-100 hover:text-stone-900' => ! request()->routeIs('contact'),
                        ])
                        @if (request()->routeIs('contact')) aria-current="page" @endif
                    >
                        Contact
                    </a>
                </nav>

                <div class="hidden items-center gap-2 md:flex">
                    @auth
                        <a href="{{ route('dashboard') }}" class="inline-flex min-h-11 items-center rounded-lg bg-brand-800 px-4 text-sm font-semibold text-white hover:bg-brand-900">
                            Dashboard
                        </a>
                    @else
                        <a href="{{ route('login') }}" class="inline-flex min-h-11 items-center rounded-lg px-4 text-sm font-semibold text-stone-700 ring-1 ring-stone-300 hover:bg-stone-50">
                            Login
                        </a>
                    @endauth
                </div>

                <button
                    type="button"
                    @click="open = ! open"
                    :aria-expanded="open.toString()"
                    aria-controls="mobile-menu"
                    class="inline-flex h-11 w-11 items-center justify-center rounded-lg text-stone-700 ring-1 ring-stone-200 md:hidden"
                >
                    <span class="sr-only">Toggle navigation</span>
                    <x-icon name="menu" x-show="! open" class="h-5 w-5" />
                    <x-icon name="close" x-show="open" x-cloak class="h-5 w-5" />
                </button>
            </div>

            <div id="mobile-menu" x-show="open" x-cloak x-transition.opacity class="border-t border-stone-200 bg-white md:hidden">
                <nav class="mx-auto max-w-6xl space-y-1 px-4 py-3" aria-label="Mobile navigation">
                    <a
                        href="{{ route('home') }}"
                        @class([
                            'flex min-h-12 items-center rounded-lg px-3 text-base font-medium',
                            'bg-brand-50 text-brand-800' => request()->routeIs('home'),
                            'text-stone-700' => ! request()->routeIs('home'),
                        ])
                    >
                        Home
                    </a>
                    <a
                        href="{{ route('banquets.index') }}"
                        @class([
                            'flex min-h-12 items-center rounded-lg px-3 text-base font-medium',
                            'bg-brand-50 text-brand-800' => request()->routeIs('banquets.*'),
                            'text-stone-700' => ! request()->routeIs('banquets.*'),
                        ])
                    >
                        Browse venues
                    </a>
                    <a
                        href="{{ route('contact') }}"
                        @class([
                            'flex min-h-12 items-center rounded-lg px-3 text-base font-medium',
                            'bg-brand-50 text-brand-800' => request()->routeIs('contact'),
                            'text-stone-700' => ! request()->routeIs('contact'),
                        ])
                    >
                        Contact
                    </a>

                    <div class="pt-2">
                        @auth
                            <a href="{{ route('dashboard') }}" class="flex min-h-12 items-center justify-center rounded-lg bg-brand-800 px-4 text-base font-semibold text-white">
                                Dashboard
                            </a>
                        @else
                            <a href="{{ route('login') }}" class="flex min-h-12 items-center justify-center rounded-lg text-base font-semibold text-stone-700 ring-1 ring-stone-300">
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

        <footer class="mt-16 bg-brand-950 text-stone-300">
            <div class="mx-auto grid max-w-6xl gap-10 px-4 py-12 sm:px-6 md:grid-cols-3 lg:px-8">
                <div>
                    <a href="{{ route('home') }}" class="inline-flex items-center gap-2.5 rounded-lg" aria-label="The Banquet home">
                        <span class="inline-flex h-10 w-10 items-center justify-center rounded-xl bg-white/10 text-amber-200">
                            <x-icon name="sparkles" class="h-5 w-5" />
                        </span>
                        <span class="font-display text-lg font-semibold text-white">The Banquet</span>
                    </a>
                    <p class="mt-4 max-w-xs text-sm leading-relaxed text-stone-400">
                        Compare banquet halls and packages across Kathmandu Valley, then book without an account.
                    </p>
                    <p class="mt-4 text-xs font-medium uppercase tracking-widest text-amber-300">Kathmandu · Lalitpur · Bhaktapur</p>
                </div>

                <div>
                    <h2 class="text-xs font-semibold uppercase tracking-widest text-amber-200">Explore</h2>
                    <ul class="mt-3 space-y-1 text-sm">
                        <li>
                            <a href="{{ route('home') }}" class="inline-flex min-h-11 items-center rounded-lg hover:text-white">Home</a>
                        </li>
                        <li>
                            <a href="{{ route('banquets.index') }}" class="inline-flex min-h-11 items-center rounded-lg hover:text-white">Browse venues</a>
                        </li>
                        @foreach (\App\Enums\District::cases() as $district)
                            <li>
                                <a href="{{ route('banquets.index', ['district' => $district->value]) }}" class="inline-flex min-h-11 items-center rounded-lg hover:text-white">
                                    {{ $district->label() }} venues
                                </a>
                            </li>
                        @endforeach
                        <li>
                            <a href="{{ route('contact') }}" class="inline-flex min-h-11 items-center rounded-lg hover:text-white">Contact</a>
                        </li>
                    </ul>
                </div>

                <div>
                    <h2 class="text-xs font-semibold uppercase tracking-widest text-amber-200">Talk to us</h2>
                    <ul class="mt-3 space-y-1 text-sm">
                        @if ($contactLinks['tel'] ?? null)
                            <li>
                                <a href="{{ $contactLinks['tel'] }}" class="inline-flex min-h-11 items-center gap-2 rounded-lg hover:text-white">
                                    <x-icon name="phone" class="h-4 w-4 text-amber-300" />
                                    {{ $site['phone'] ?? '' }}
                                </a>
                            </li>
                        @endif
                        @if ($contactLinks['whatsapp'] ?? null)
                            <li>
                                <a href="{{ $contactLinks['whatsapp'] }}" target="_blank" rel="noopener" class="inline-flex min-h-11 items-center gap-2 rounded-lg hover:text-white">
                                    <x-icon name="chat" class="h-4 w-4 text-amber-300" />
                                    WhatsApp
                                </a>
                            </li>
                        @endif
                        @if (! empty($site['email']))
                            <li>
                                <a href="mailto:{{ $site['email'] }}" class="inline-flex min-h-11 items-center gap-2 rounded-lg hover:text-white">
                                    <x-icon name="mail" class="h-4 w-4 text-amber-300" />
                                    {{ $site['email'] }}
                                </a>
                            </li>
                        @endif
                        @if (! empty($site['address']))
                            <li class="flex items-start gap-2 pt-1">
                                <x-icon name="map-pin" class="mt-0.5 h-4 w-4 shrink-0 text-amber-300" />
                                <span class="text-stone-400">{{ $site['address'] }}</span>
                            </li>
                        @endif
                    </ul>
                </div>
            </div>

            <div class="border-t border-white/10">
                <div class="mx-auto flex max-w-6xl flex-col gap-2 px-4 pt-5 pb-[calc(1.25rem+env(safe-area-inset-bottom))] text-xs text-stone-400 sm:flex-row sm:items-center sm:justify-between sm:px-6 lg:px-8">
                    <p>&copy; {{ date('Y') }} {{ config('app.name', 'The Banquet') }}. All rights reserved.</p>
                    <p>Serving Kathmandu, Lalitpur &amp; Bhaktapur.</p>
                </div>
            </div>
        </footer>
    </body>
</html>
