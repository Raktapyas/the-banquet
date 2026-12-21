@extends('layouts.admin')

@section('title', 'Edit '.$package->name)

@section('content')
    <div class="flex flex-col gap-6">
        <div class="flex flex-col gap-2">
            <a href="{{ route('admin.packages.index') }}" class="inline-flex min-h-9 items-center gap-1.5 self-start font-label text-label-md text-marigold-gold hover:underline">
                ← Back to packages
            </a>
            <span class="font-eyebrow text-eyebrow uppercase text-marigold-gold">Menu</span>
            <h1 class="font-headline text-headline-lg-mobile text-on-espresso md:text-headline-lg">{{ $package->name }}</h1>
            <p class="font-body text-body-md text-on-espresso-muted">{{ $package->banquet?->name }} · {{ $package->type->label() }}</p>
        </div>

        @include('admin.packages._form')

        <div class="rounded-3xl border border-terracotta/35 bg-terracotta/5 p-5 sm:p-6">
            <span class="font-eyebrow text-eyebrow uppercase text-terracotta">Danger zone</span>
            <h2 class="mt-1 font-headline text-headline-sm text-on-espresso">Delete package</h2>
            <p class="mt-1 font-body text-body-sm text-on-espresso-muted">Existing bookings keep their package snapshot.</p>
            <form method="POST" action="{{ route('admin.packages.destroy', $package) }}" class="mt-4" onsubmit="return confirm('Delete this package?');">
                @csrf
                @method('DELETE')
                <button type="submit" class="inline-flex min-h-11 items-center rounded-full border border-terracotta/60 bg-terracotta/15 px-5 font-label text-label-md text-terracotta transition-colors duration-state-change hover:bg-terracotta/25">
                    Delete package
                </button>
            </form>
        </div>
    </div>
@endsection
