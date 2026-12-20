@extends('layouts.admin')

@section('title', 'Edit gallery image')

@section('content')
    <div class="space-y-6">
        <div>
            <a href="{{ route('admin.gallery.index') }}" class="inline-flex min-h-9 items-center gap-1.5 text-sm font-semibold text-brand-700">
                ← Back to gallery
            </a>
            <h1 class="mt-2 font-display text-3xl font-semibold tracking-tight text-stone-900">Edit gallery image</h1>
            <p class="mt-1 text-sm text-stone-600">{{ $selectedBanquet?->name }}</p>
        </div>

        @include('admin.gallery._form')

        <div class="rounded-2xl border border-rose-200 bg-rose-50 p-5 sm:p-6">
            <h2 class="font-display text-xl font-semibold text-rose-900">Delete image</h2>
            <p class="mt-1 text-sm text-rose-800">Removes the image from the gallery and public venue page.</p>
            <form method="POST" action="{{ route('admin.gallery.destroy', $image) }}" class="mt-4" onsubmit="return confirm('Remove this image?');">
                @csrf
                @method('DELETE')
                <button type="submit" class="inline-flex min-h-11 items-center rounded-lg bg-rose-700 px-4 text-sm font-semibold text-white hover:bg-rose-800">
                    Delete image
                </button>
            </form>
        </div>
    </div>
@endsection
