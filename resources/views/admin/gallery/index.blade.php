@extends('layouts.admin')

@section('title', 'Gallery')

@section('content')
    <div class="space-y-6">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <h1 class="font-display text-3xl font-semibold tracking-tight text-stone-900">Gallery</h1>
                <p class="mt-1 text-sm text-stone-600">Photos shown on venue detail pages and the homepage gallery preview.</p>
            </div>

            <a href="{{ route('admin.gallery.create') }}" class="inline-flex min-h-11 items-center justify-center gap-2 rounded-lg bg-brand-700 px-4 text-sm font-semibold text-white hover:bg-brand-800">
                <x-icon name="sparkles" class="h-4 w-4" />
                Add image
            </a>
        </div>

        @if ($images->isEmpty())
            <div class="rounded-2xl bg-white p-10 text-center shadow-sm ring-1 ring-stone-200">
                <span class="mx-auto inline-flex h-12 w-12 items-center justify-center rounded-full bg-stone-100 text-stone-600">
                    <x-icon name="check" class="h-6 w-6" />
                </span>
                <h2 class="mt-4 font-display text-xl font-semibold text-stone-900">No gallery images yet</h2>
                <p class="mx-auto mt-2 max-w-md text-sm text-stone-600">Add photos by path, URL, or upload.</p>
                <a href="{{ route('admin.gallery.create') }}" class="mt-5 inline-flex min-h-11 items-center justify-center rounded-lg bg-brand-700 px-5 text-sm font-semibold text-white hover:bg-brand-800">
                    Add image
                </a>
            </div>
        @else
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($images as $image)
                    <article class="flex flex-col overflow-hidden rounded-2xl bg-white shadow-sm ring-1 ring-stone-200">
                        <div class="relative aspect-[4/3] bg-stone-100">
                            <img src="{{ $image->url() }}" alt="{{ $image->alt_text ?: 'Gallery image' }}" class="h-full w-full object-cover" loading="lazy">
                            <div class="absolute left-3 top-3">
                                @if ($image->is_active)
                                    <span class="inline-flex items-center rounded-full bg-emerald-600 px-2.5 py-1 text-xs font-semibold text-white">Active</span>
                                @else
                                    <span class="inline-flex items-center rounded-full bg-stone-700 px-2.5 py-1 text-xs font-semibold text-white">Hidden</span>
                                @endif
                            </div>
                        </div>
                        <div class="flex flex-1 flex-col p-4">
                            <p class="font-semibold text-stone-900">{{ $image->alt_text ?: 'No alt text' }}</p>
                            <p class="mt-0.5 text-xs text-stone-500">{{ $image->banquet?->name }} · order {{ $image->sort_order }}</p>
                            <p class="mt-2 truncate text-xs text-stone-500">{{ $image->path }}</p>
                            <div class="mt-4 flex items-center gap-2 border-t border-stone-100 pt-3">
                                <a href="{{ route('admin.gallery.edit', $image) }}" class="inline-flex min-h-10 flex-1 items-center justify-center rounded-lg px-3 text-sm font-semibold text-brand-700 hover:bg-brand-50">
                                    Edit
                                </a>
                                <form method="POST" action="{{ route('admin.gallery.destroy', $image) }}" class="flex-1" onsubmit="return confirm('Remove this image?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="inline-flex min-h-10 w-full items-center justify-center rounded-lg px-3 text-sm font-semibold text-rose-700 hover:bg-rose-50">
                                        Delete
                                    </button>
                                </form>
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>
        @endif

        <div>
            {{ $images->links() }}
        </div>
    </div>
@endsection
