@extends('layouts.admin')

@section('title', 'Packages')

@section('content')
    <div class="flex flex-col gap-6">
        <div class="flex flex-col justify-between gap-4 border-b border-gold-hairline/25 pb-6 md:flex-row md:items-end">
            <div class="flex flex-col gap-2">
                <span class="font-eyebrow text-eyebrow uppercase text-marigold-gold">Menu</span>
                <h1 class="font-headline text-headline-lg-mobile text-on-espresso md:text-headline-lg">Packages</h1>
                <p class="max-w-prose font-body text-body-md text-on-espresso-muted">
                    Wedding, party, and corporate packages with per-plate pricing.
                </p>
            </div>

            <a href="{{ route('admin.packages.create') }}" class="inline-flex min-h-11 items-center justify-center gap-2 self-start rounded-full bg-marigold-gold px-5 font-label text-label-md text-on-marigold-gold transition-transform duration-state-change hover:-translate-y-0.5 hover:brightness-105 md:self-auto">
                <x-icon name="plus" class="h-4 w-4" />
                Add package
            </a>
        </div>

        @if ($packages->isEmpty())
            <div class="flex flex-col items-center rounded-3xl border border-dashed border-gold-hairline/30 bg-espresso-panel p-10 text-center ledger-shadow">
                <span class="inline-flex h-12 w-12 items-center justify-center rounded-full border border-gold-hairline/35 bg-espresso text-marigold-gold">
                    <x-icon name="package" class="h-6 w-6" />
                </span>
                <h2 class="mt-4 font-headline text-headline-sm text-on-espresso">No packages yet</h2>
                <p class="mx-auto mt-2 max-w-md font-body text-body-sm text-on-espresso-muted">Add a wedding, party, or corporate package for your venue.</p>
                <a href="{{ route('admin.packages.create') }}" class="mt-5 inline-flex min-h-11 items-center justify-center rounded-full bg-marigold-gold px-5 font-label text-label-md text-on-marigold-gold transition-transform duration-state-change hover:-translate-y-0.5 hover:brightness-105">
                    Add package
                </a>
            </div>
        @else
            <div class="grid grid-cols-1 gap-5 md:grid-cols-2 xl:grid-cols-3">
                @foreach ($packages as $package)
                    <article class="flex flex-col justify-between gap-5 rounded-3xl border border-gold-hairline/25 bg-espresso-panel p-6 ledger-shadow transition-transform duration-state-change hover:-translate-y-0.5">
                        <div class="flex flex-col gap-4">
                            <div class="flex items-start justify-between gap-3">
                                <div class="flex flex-col gap-1">
                                    <span class="font-eyebrow text-eyebrow uppercase text-marigold-gold">{{ $package->type->label() }}</span>
                                    <a href="{{ route('admin.packages.edit', $package) }}" class="font-headline text-headline-sm text-on-espresso hover:text-marigold-gold">{{ $package->name }}</a>
                                </div>
                                @if ($package->is_active)
                                    <span class="inline-flex shrink-0 items-center rounded-full bg-himalayan-pine px-2.5 py-1 font-label text-label-md text-on-himalayan-pine">Active</span>
                                @else
                                    <span class="inline-flex shrink-0 items-center rounded-full border border-gold-hairline/25 bg-espresso px-2.5 py-1 font-label text-label-md text-on-espresso-muted">Hidden</span>
                                @endif
                            </div>

                            <p class="font-body text-body-sm text-on-espresso-muted">
                                {{ $package->banquet?->name }} · /{{ $package->slug }} · order {{ $package->sort_order }}
                            </p>

                            <div class="flex items-baseline gap-2 border-t border-gold-hairline/15 pt-4">
                                <span class="font-label text-label-md uppercase text-marigold-gold">NPR</span>
                                <span class="font-headline text-headline-md tabular-nums text-on-espresso">{{ number_format((float) $package->price_per_plate) }}</span>
                                <span class="font-body text-body-sm text-on-espresso-muted">/ plate</span>
                            </div>

                            <dl class="grid grid-cols-2 gap-3 font-body text-body-sm">
                                <div class="rounded-2xl border border-gold-hairline/15 bg-espresso px-3 py-2.5">
                                    <dt class="font-eyebrow text-eyebrow uppercase text-on-espresso-muted">Hall</dt>
                                    <dd class="mt-1 font-label text-label-md text-on-espresso">{{ $package->includes_hall ? 'Included' : 'Separate' }}</dd>
                                </div>
                                <div class="rounded-2xl border border-gold-hairline/15 bg-espresso px-3 py-2.5">
                                    <dt class="font-eyebrow text-eyebrow uppercase text-on-espresso-muted">Sort order</dt>
                                    <dd class="mt-1 font-label text-label-md tabular-nums text-on-espresso">{{ $package->sort_order }}</dd>
                                </div>
                            </dl>
                        </div>

                        <div class="flex items-center justify-between gap-2 border-t border-gold-hairline/15 pt-4">
                            <a href="{{ route('admin.packages.edit', $package) }}" class="inline-flex min-h-10 items-center rounded-full border border-gold-hairline/25 px-4 font-label text-label-md text-on-espresso transition-colors duration-state-change hover:border-gold-hairline/55">
                                Edit
                            </a>
                            <form method="POST" action="{{ route('admin.packages.destroy', $package) }}" onsubmit="return confirm('Delete this package?');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="inline-flex min-h-10 items-center rounded-full border border-terracotta/45 px-4 font-label text-label-md text-terracotta transition-colors duration-state-change hover:bg-terracotta/10">
                                    Delete
                                </button>
                            </form>
                        </div>
                    </article>
                @endforeach
            </div>
        @endif

        <div>
            {{ $packages->links('admin.partials.pagination') }}
        </div>
    </div>
@endsection
