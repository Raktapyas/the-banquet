@extends('layouts.admin')

@section('title', 'Add gallery image')

@section('content')
    <div class="space-y-6">
        <div>
            <a href="{{ route('admin.gallery.index') }}" class="inline-flex min-h-9 items-center gap-1.5 text-sm font-semibold text-brand-700">
                ← Back to gallery
            </a>
            <h1 class="mt-2 font-display text-3xl font-semibold tracking-tight text-stone-900">Add gallery image</h1>
            <p class="mt-1 text-sm text-stone-600">Use a path, URL, or upload an image file.</p>
        </div>

        @include('admin.gallery._form')
    </div>
@endsection
