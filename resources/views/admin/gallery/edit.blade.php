@extends('layouts.admin')

@section('title', 'Edit gallery image')

@section('content')
    <div class="flex flex-col gap-6">
        <div class="flex flex-col gap-2">
            <a href="{{ route('admin.gallery.index') }}" class="inline-flex min-h-9 items-center gap-1.5 self-start font-label text-label-md text-marigold-gold hover:underline">
                ← Back to gallery
            </a>
            <span class="font-eyebrow text-eyebrow uppercase text-marigold-gold">Portfolio</span>
            <h1 class="font-headline text-headline-lg-mobile text-on-espresso md:text-headline-lg">Edit gallery image</h1>
            <p class="font-body text-body-md text-on-espresso-muted">{{ $selectedBanquet?->name }}</p>
        </div>

        @include('admin.gallery._form')

        <div class="rounded-3xl border border-terracotta/35 bg-terracotta/5 p-5 sm:p-6">
            <span class="font-eyebrow text-eyebrow uppercase text-terracotta">Danger zone</span>
            <h2 class="mt-1 font-headline text-headline-sm text-on-espresso">Delete image</h2>
            <p class="mt-1 font-body text-body-sm text-on-espresso-muted">Removes the image from the gallery and public venue page.</p>
            <form method="POST" action="{{ route('admin.gallery.destroy', $image) }}" class="mt-4" onsubmit="return confirm('Remove this image?');">
                @csrf
                @method('DELETE')
                <button type="submit" class="inline-flex min-h-11 items-center rounded-full border border-terracotta/60 bg-terracotta/15 px-5 font-label text-label-md text-terracotta transition-colors duration-state-change hover:bg-terracotta/25">
                    Delete image
                </button>
            </form>
        </div>
    </div>
@endsection
