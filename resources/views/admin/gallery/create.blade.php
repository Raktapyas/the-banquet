@extends('layouts.admin')

@section('title', 'Add gallery image')

@section('content')
    <div class="flex flex-col gap-6">
        <div class="flex flex-col gap-2">
            <a href="{{ route('admin.gallery.index') }}" class="inline-flex min-h-9 items-center gap-1.5 self-start font-label text-label-md text-marigold-gold hover:underline">
                ← Back to gallery
            </a>
            <span class="font-eyebrow text-eyebrow uppercase text-marigold-gold">Portfolio</span>
            <h1 class="font-headline text-headline-lg-mobile text-on-espresso md:text-headline-lg">Add gallery image</h1>
            <p class="max-w-prose font-body text-body-md text-on-espresso-muted">Use a path, URL, or upload an image file.</p>
        </div>

        @include('admin.gallery._form')
    </div>
@endsection
