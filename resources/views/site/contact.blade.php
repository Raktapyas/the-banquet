@extends('layouts.public')

@section('title', 'Contact')
@section('meta_description', 'Call, WhatsApp, Viber, or email The Banquet to plan your event in Kathmandu Valley.')

@section('content')
    <section class="bg-brand-950 text-white">
        <div class="mx-auto max-w-6xl px-4 py-12 sm:px-6 sm:py-16 lg:px-8">
            <p class="text-xs font-semibold uppercase tracking-widest text-amber-300">We're here to help</p>
            <h1 class="mt-2 max-w-2xl font-display text-3xl font-semibold sm:text-5xl">Talk to The Banquet</h1>
            <p class="mt-4 max-w-xl text-base leading-relaxed text-stone-200 sm:text-lg">
                Questions about a venue, a package, or a date? Call or message us — we usually reply quickly during business hours.
            </p>
        </div>
    </section>

    <div class="mx-auto max-w-6xl px-4 py-10 sm:px-6 lg:px-8">
        @if ($venue)
            <div class="mb-8 flex flex-col gap-4 rounded-2xl bg-brand-50 p-5 ring-1 ring-brand-200 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-widest text-brand-700">Enquiring about</p>
                    <p class="mt-1 font-display text-xl font-semibold text-stone-900">{{ $venue->name }}</p>
                    <p class="text-sm text-stone-600">
                        {{ $venue->area ? $venue->area.', ' : '' }}{{ $venue->district->label() }}
                    </p>
                </div>

                <a href="{{ route('banquets.show', $venue) }}" class="inline-flex min-h-11 items-center justify-center gap-1.5 rounded-xl bg-white px-4 text-sm font-semibold text-brand-700 ring-1 ring-brand-200 hover:bg-brand-100">
                    View venue
                    <x-icon name="arrow-right" class="h-4 w-4" />
                </a>
            </div>
        @endif

        <div class="grid gap-8 lg:grid-cols-5">
            <div class="space-y-4 lg:col-span-2">
                @if ($contactLinks['tel'] ?? null)
                    <a href="{{ $contactLinks['tel'] }}" class="flex min-h-16 items-center gap-4 rounded-2xl bg-white p-5 shadow-sm ring-1 ring-stone-200 transition hover:shadow-md">
                        <span class="inline-flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-brand-700 text-white">
                            <x-icon name="phone" class="h-5 w-5" />
                        </span>
                        <span>
                            <span class="block text-xs font-semibold uppercase tracking-wide text-stone-500">Call us</span>
                            <span class="mt-0.5 block text-base font-semibold text-stone-900">{{ $site['phone'] ?? '' }}</span>
                        </span>
                    </a>
                @endif

                @if ($contactLinks['whatsapp'] ?? null)
                    <a href="{{ $contactLinks['whatsapp'] }}" target="_blank" rel="noopener" class="flex min-h-16 items-center gap-4 rounded-2xl bg-white p-5 shadow-sm ring-1 ring-stone-200 transition hover:shadow-md">
                        <span class="inline-flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-emerald-600 text-white">
                            <x-icon name="chat" class="h-5 w-5" />
                        </span>
                        <span>
                            <span class="block text-xs font-semibold uppercase tracking-wide text-stone-500">WhatsApp</span>
                            <span class="mt-0.5 block text-base font-semibold text-stone-900">{{ $site['whatsapp'] ?? $site['phone'] ?? '' }}</span>
                        </span>
                    </a>
                @endif

                @if ($contactLinks['viber'] ?? null)
                    <a href="{{ $contactLinks['viber'] }}" class="flex min-h-16 items-center gap-4 rounded-2xl bg-white p-5 shadow-sm ring-1 ring-stone-200 transition hover:shadow-md">
                        <span class="inline-flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-violet-600 text-white">
                            <x-icon name="phone" class="h-5 w-5" />
                        </span>
                        <span>
                            <span class="block text-xs font-semibold uppercase tracking-wide text-stone-500">Viber</span>
                            <span class="mt-0.5 block text-base font-semibold text-stone-900">{{ $site['viber'] ?? $site['phone'] ?? '' }}</span>
                        </span>
                    </a>
                @endif

                @if (! empty($site['email']))
                    <a href="mailto:{{ $site['email'] }}" class="flex min-h-16 items-center gap-4 rounded-2xl bg-white p-5 shadow-sm ring-1 ring-stone-200 transition hover:shadow-md">
                        <span class="inline-flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-stone-800 text-white">
                            <x-icon name="mail" class="h-5 w-5" />
                        </span>
                        <span>
                            <span class="block text-xs font-semibold uppercase tracking-wide text-stone-500">Email</span>
                            <span class="mt-0.5 block break-all text-base font-semibold text-stone-900">{{ $site['email'] }}</span>
                        </span>
                    </a>
                @endif

                <div class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-stone-200">
                    <div class="flex items-start gap-3">
                        <span class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-stone-100 text-stone-700">
                            <x-icon name="map-pin" class="h-5 w-5" />
                        </span>
                        <div>
                            <p class="text-xs font-semibold uppercase tracking-wide text-stone-500">Address</p>
                            <p class="mt-1 text-sm font-medium text-stone-900">{{ $site['address'] ?? 'Kathmandu Valley, Nepal' }}</p>
                        </div>
                    </div>
                </div>
            </div>

            <div class="lg:col-span-3">
                <div class="overflow-hidden rounded-2xl bg-stone-100 shadow-sm ring-1 ring-stone-200">
                    <iframe
                        src="{{ $contactLinks['mapEmbed'] }}"
                        title="Map showing The Banquet service area in Kathmandu Valley"
                        class="aspect-[4/3] w-full border-0 sm:aspect-[16/10]"
                        loading="lazy"
                        referrerpolicy="no-referrer-when-downgrade"
                        allowfullscreen
                    ></iframe>
                </div>
                <p class="mt-3 text-xs text-stone-500">
                    Serving Kathmandu, Lalitpur, and Bhaktapur only. The map shows the Kathmandu Valley service area.
                </p>
            </div>
        </div>

        <section class="mt-10 grid gap-6 rounded-2xl bg-white p-5 shadow-sm ring-1 ring-stone-200 sm:grid-cols-[auto_1fr] sm:items-center sm:p-6" aria-labelledby="share-heading">
            <x-qr-code :text="route('home')" label="QR code to open The Banquet" class="h-44 w-44 justify-self-center sm:justify-self-start" />
            <div>
                <p class="text-xs font-semibold uppercase tracking-widest text-brand-700">Share The Banquet</p>
                <h2 id="share-heading" class="mt-1 font-display text-2xl font-semibold text-stone-900">Scan to open the site on your phone</h2>
                <p class="mt-2 max-w-xl text-sm leading-relaxed text-stone-600">
                    Point your phone camera at the code to open The Banquet. Share it with friends or add it to event invites.
                </p>
                <p class="mt-3 text-sm">
                    <a href="{{ route('home') }}" class="inline-flex min-h-11 items-center break-all rounded-lg font-semibold text-brand-700 hover:text-brand-800">{{ route('home') }}</a>
                </p>
            </div>
        </section>
    </div>
@endsection
