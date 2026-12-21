<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="scroll-smooth">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>@hasSection('title'){{ trim($__env->yieldContent('title')) }} — @endif Admin — The Banquet</title>

        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700|playfair-display:500,600,700&display=swap" rel="stylesheet" />

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="min-h-screen bg-stone-100 font-sans text-stone-900 antialiased" x-data="{ sidebarOpen: false }" @keydown.escape.window="sidebarOpen = false">
        <a href="#admin-content" class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-50 focus:rounded-lg focus:bg-brand-700 focus:px-4 focus:py-3 focus:text-sm focus:font-semibold focus:text-white">
            Skip to content
        </a>

        <div class="flex min-h-screen">
            <aside class="hidden w-64 shrink-0 flex-col bg-brand-950 lg:sticky lg:top-0 lg:flex lg:h-screen">
                <div class="flex h-16 items-center gap-2.5 border-b border-white/10 px-5">
                    <span class="inline-flex h-9 w-9 items-center justify-center rounded-xl bg-white/10 text-amber-200">
                        <x-icon name="sparkles" class="h-5 w-5" />
                    </span>
                    <div class="leading-tight">
                        <span class="block font-display text-base font-semibold text-white">The Banquet</span>
                        <span class="block text-[10px] font-medium uppercase tracking-widest text-stone-400">Admin panel</span>
                    </div>
                </div>

                <div class="flex-1 overflow-y-auto p-4">
                    @include('admin._nav')
                </div>

                <div class="border-t border-white/10 p-4">
                    <p class="truncate px-3 text-xs font-medium text-stone-300">{{ auth()->user()->name }}</p>
                    <p class="truncate px-3 text-[11px] text-stone-500">{{ auth()->user()->role->label() }}</p>
                </div>
            </aside>

            <div x-show="sidebarOpen" x-cloak class="fixed inset-0 z-40 lg:hidden" aria-hidden="true">
                <div class="absolute inset-0 bg-black/50" @click="sidebarOpen = false"></div>
                <aside id="admin-sidebar" class="absolute inset-y-0 left-0 flex w-72 max-w-[85vw] flex-col bg-brand-950 shadow-xl">
                    <div class="flex h-16 items-center justify-between border-b border-white/10 px-4">
                        <div class="flex items-center gap-2.5">
                            <span class="inline-flex h-9 w-9 items-center justify-center rounded-xl bg-white/10 text-amber-200">
                                <x-icon name="sparkles" class="h-5 w-5" />
                            </span>
                            <span class="font-display text-base font-semibold text-white">The Banquet Admin</span>
                        </div>
                        <button type="button" @click="sidebarOpen = false" class="inline-flex h-11 w-11 items-center justify-center rounded-lg text-stone-300 hover:bg-white/10">
                            <span class="sr-only">Close navigation</span>
                            <x-icon name="close" class="h-5 w-5" />
                        </button>
                    </div>
                    <div class="flex-1 overflow-y-auto p-4">
                        @include('admin._nav')
                    </div>
                </aside>
            </div>

            <div class="flex min-w-0 flex-1 flex-col">
                <header class="sticky top-0 z-30 flex h-16 items-center gap-3 border-b border-stone-200 bg-white/95 px-4 backdrop-blur sm:px-6 lg:px-8">
                    <button type="button" @click="sidebarOpen = true" :aria-expanded="sidebarOpen.toString()" aria-controls="admin-sidebar" class="inline-flex h-11 w-11 items-center justify-center rounded-lg text-stone-700 ring-1 ring-stone-200 lg:hidden">
                        <span class="sr-only">Open navigation</span>
                        <x-icon name="menu" class="h-5 w-5" />
                    </button>

                    <p class="min-w-0 flex-1 truncate font-display text-lg font-semibold text-stone-900">@yield('title', 'Admin')</p>

                    <a href="{{ route('home') }}" class="hidden min-h-10 items-center gap-1.5 rounded-lg px-3 text-sm font-medium text-stone-600 hover:bg-stone-100 sm:inline-flex">
                        View site
                        <x-icon name="arrow-up-right" class="h-4 w-4" />
                    </a>

                    <a href="{{ route('profile.edit') }}" class="hidden min-h-10 items-center rounded-lg px-3 text-sm font-medium text-stone-600 hover:bg-stone-100 md:inline-flex">
                        {{ auth()->user()->name }}
                    </a>

                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="inline-flex min-h-10 items-center rounded-lg px-3 text-sm font-semibold text-stone-700 ring-1 ring-stone-300 hover:bg-stone-50">
                            Log out
                        </button>
                    </form>
                </header>

                <main id="admin-content" class="flex-1 p-4 sm:p-6 lg:p-8">
                    <div class="mx-auto max-w-6xl space-y-6">
                        @if (session('status'))
                            <div class="rounded-xl bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800 ring-1 ring-emerald-200" role="status">
                                {{ session('status') }}
                            </div>
                        @endif

                        @if (session('error'))
                            <div class="rounded-xl bg-rose-50 px-4 py-3 text-sm font-medium text-rose-800 ring-1 ring-rose-200" role="alert">
                                {{ session('error') }}
                            </div>
                        @endif

                        @if ($errors->any() && ! request()->routeIs('admin.*.create') && ! request()->routeIs('admin.*.edit'))
                            <div class="rounded-xl bg-rose-50 px-4 py-3 text-sm text-rose-800 ring-1 ring-rose-200" role="alert">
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
