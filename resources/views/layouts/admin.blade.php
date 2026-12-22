<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="scroll-smooth">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>@hasSection('title'){{ trim($__env->yieldContent('title')) }} — @endif Admin — The Banquet</title>

        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700|fraunces:500,600,700|noto-sans-devanagari:500,600&display=swap" rel="stylesheet" />

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body
        class="admin-shell min-h-screen bg-espresso-deep font-body text-on-espresso antialiased selection:bg-marigold-gold selection:text-on-marigold-gold"
        x-data="{ sidebarOpen: false }"
        @keydown.escape.window="sidebarOpen = false"
    >
        <a href="#admin-content" class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-[60] focus:rounded-full focus:bg-marigold-gold focus:px-4 focus:py-3 focus:font-label focus:text-label-md focus:text-on-marigold-gold">
            Skip to content
        </a>

        @php
            $adminUser = auth()->user();
            $consoleLabel = $adminUser->isSuperAdmin() ? 'Console' : 'My venue';
            $siteLogoUrl = \App\Models\SiteSetting::logoUrl();
            $siteName = \App\Models\SiteSetting::value('site_name', 'The Banquet');
        @endphp

        <div class="flex min-h-screen flex-col xl:flex-row candlelit-grain">
            <aside class="hidden w-[260px] shrink-0 flex-col justify-between border-r border-gold-hairline/25 bg-espresso xl:sticky xl:top-0 xl:flex xl:h-screen">
                @include('admin._sidebar')
            </aside>

            <div x-show="sidebarOpen" x-cloak class="fixed inset-0 z-50 xl:hidden" role="dialog" aria-modal="true" aria-label="Admin navigation">
                <div class="absolute inset-0 bg-espresso-deep/80 backdrop-blur-sm" @click="sidebarOpen = false"></div>
                <aside id="admin-sidebar" class="absolute inset-y-0 left-0 flex w-[280px] max-w-[85vw] flex-col justify-between border-r border-gold-hairline/25 bg-espresso shadow-2xl">
                    @include('admin._sidebar', ['closeButton' => true])
                </aside>
            </div>

            <div class="flex min-w-0 flex-1 flex-col">
                <header class="sticky top-0 z-30 flex items-center justify-between gap-4 border-b border-gold-hairline/20 bg-espresso-deep/95 px-4 py-3.5 backdrop-blur sm:px-6 lg:px-10">
                    <div class="flex min-w-0 items-center gap-4">
                        <button
                            type="button"
                            @click="sidebarOpen = true"
                            :aria-expanded="sidebarOpen.toString()"
                            aria-controls="admin-sidebar"
                            class="inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl border border-gold-hairline/30 bg-espresso-panel text-on-espresso transition-colors duration-state-change hover:border-marigold-gold xl:hidden"
                        >
                            <span class="sr-only">Open navigation</span>
                            <x-icon name="menu" class="h-5 w-5" />
                        </button>

                        <div class="flex min-w-0 flex-col gap-1 sm:flex-row sm:items-center sm:gap-3">
                            <span class="truncate font-label text-label-md text-on-espresso">
                                <span class="hidden text-on-espresso-muted sm:inline">{{ $consoleLabel }}</span>
                                <span class="mx-2 hidden text-gold-hairline/60 sm:inline" aria-hidden="true">/</span>
                                <span>@yield('title', 'Overview')</span>
                            </span>
                            <span class="hidden text-gold-hairline/35 sm:inline-block" aria-hidden="true">·</span>
                            <span class="hidden font-body text-body-sm tabular-nums text-on-espresso-muted sm:inline-block">{{ now()->format('l, j M Y') }}</span>
                        </div>
                    </div>

                    <div class="flex shrink-0 items-center gap-2.5">
                        <a href="{{ route('profile.edit') }}" class="hidden min-h-11 items-center rounded-full border border-gold-hairline/25 px-4 font-label text-label-md text-on-espresso-muted transition-colors duration-state-change hover:border-gold-hairline/55 hover:text-on-espresso md:inline-flex">
                            {{ $adminUser->name }}
                        </a>

                        <a href="{{ route('home') }}" class="inline-flex min-h-11 items-center gap-2 rounded-full bg-marigold-gold px-5 font-label text-label-md text-on-marigold-gold transition-transform duration-state-change hover:-translate-y-0.5 hover:brightness-105">
                            <span>View public site</span>
                            <x-icon name="arrow-up-right" class="h-4 w-4" />
                        </a>
                    </div>
                </header>

                <main id="admin-content" class="flex-1 px-4 py-6 sm:px-6 lg:px-10 lg:py-8">
                    <div class="mx-auto flex w-full max-w-[1280px] flex-col gap-6">
                        @php
                            $inlineStatuses = ['profile-updated', 'password-updated', 'verification-link-sent'];
                            $showStatusBanner = session('status') && ! in_array(session('status'), $inlineStatuses, true);
                        @endphp

                        @if ($showStatusBanner)
                            <div class="rounded-2xl border border-himalayan-pine/60 bg-himalayan-pine/25 px-4 py-3 font-body text-body-sm text-[#B9DCC9]" role="status">
                                {{ session('status') }}
                            </div>
                        @endif

                        @if (session('error'))
                            <div class="rounded-2xl border border-terracotta/50 bg-terracotta/10 px-4 py-3 font-body text-body-sm text-terracotta" role="alert">
                                {{ session('error') }}
                            </div>
                        @endif

                        @if ($errors->any() && ! request()->routeIs('admin.*.create') && ! request()->routeIs('admin.*.edit') && ! request()->routeIs('profile.*'))
                            <div class="rounded-2xl border border-terracotta/50 bg-terracotta/10 px-4 py-3 font-body text-body-sm text-terracotta" role="alert">
                                Please fix the highlighted fields below.
                            </div>
                        @endif

                        @yield('content')
                    </div>
                </main>
            </div>
        </div>
    </body>
</html>
