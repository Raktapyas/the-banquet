@extends('layouts.admin')

@section('title', 'Gallery')

@section('content')
    <div class="flex flex-col gap-6">
        <div class="flex flex-col justify-between gap-4 border-b border-gold-hairline/25 pb-6 md:flex-row md:items-end">
            <div class="flex flex-col gap-2">
                <span class="font-eyebrow text-eyebrow uppercase text-marigold-gold">Portfolio</span>
                <h1 class="font-headline text-headline-lg-mobile text-on-espresso md:text-headline-lg">Gallery</h1>
                <p class="max-w-prose font-body text-body-md text-on-espresso-muted">Photos shown on venue detail pages and the homepage gallery preview.</p>
            </div>

            <a href="{{ route('admin.gallery.create') }}" class="inline-flex min-h-11 items-center justify-center gap-2 self-start rounded-full bg-marigold-gold px-5 font-label text-label-md text-on-marigold-gold transition-transform duration-state-change hover:-translate-y-0.5 hover:brightness-105 md:self-auto">
                <x-icon name="plus" class="h-4 w-4" />
                Add image
            </a>
        </div>

        @if ($images->isEmpty())
            <div class="flex flex-col items-center rounded-3xl border border-dashed border-gold-hairline/30 bg-espresso-panel p-10 text-center ledger-shadow">
                <span class="inline-flex h-12 w-12 items-center justify-center rounded-full border border-gold-hairline/35 bg-espresso text-marigold-gold">
                    <x-icon name="photo" class="h-6 w-6" />
                </span>
                <h2 class="mt-4 font-headline text-headline-sm text-on-espresso">No gallery images yet</h2>
                <p class="mx-auto mt-2 max-w-md font-body text-body-sm text-on-espresso-muted">Add photos by path, URL, or upload.</p>
                <a href="{{ route('admin.gallery.create') }}" class="mt-5 inline-flex min-h-11 items-center justify-center rounded-full bg-marigold-gold px-5 font-label text-label-md text-on-marigold-gold transition-transform duration-state-change hover:-translate-y-0.5 hover:brightness-105">
                    Add image
                </a>
            </div>
        @else
            <div class="grid grid-cols-1 gap-5 sm:grid-cols-2 xl:grid-cols-3">
                @foreach ($images as $image)
                    <article class="flex flex-col overflow-hidden rounded-3xl border border-gold-hairline/25 bg-espresso-panel ledger-shadow">
                        <div class="relative aspect-[4/3] bg-espresso">
                            <img src="{{ $image->url() }}" alt="{{ $image->alt_text ?: 'Gallery image' }}" class="h-full w-full object-cover" loading="lazy">
                            <div class="absolute left-3 top-3">
                                @if ($image->is_active)
                                    <span class="inline-flex items-center rounded-full bg-himalayan-pine px-2.5 py-1 font-label text-label-md text-on-himalayan-pine">Published</span>
                                @else
                                    <span class="inline-flex items-center rounded-full border border-gold-hairline/30 bg-espresso-deep/85 px-2.5 py-1 font-label text-label-md text-on-espresso-muted">Hidden</span>
                                @endif
                            </div>
                        </div>
                        <div class="flex flex-1 flex-col p-4">
                            <p class="font-title text-title-md text-on-espresso">{{ $image->alt_text ?: 'No alt text' }}</p>
                            <p class="mt-0.5 font-body text-body-sm text-on-espresso-muted">{{ $image->banquet?->name }} · order {{ $image->sort_order }}</p>
                            <p class="mt-2 truncate font-body text-body-sm text-on-espresso-muted/75">{{ $image->path }}</p>
                            <div class="mt-4 flex items-center gap-2 border-t border-gold-hairline/15 pt-3">
                                <a href="{{ route('admin.gallery.edit', $image) }}" class="inline-flex min-h-10 flex-1 items-center justify-center rounded-full border border-gold-hairline/25 px-3 font-label text-label-md text-on-espresso transition-colors duration-state-change hover:border-gold-hairline/55">
                                    Edit
                                </a>
                                <form method="POST" action="{{ route('admin.gallery.destroy', $image) }}" class="flex-1" onsubmit="return confirm('Remove this image?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="inline-flex min-h-10 w-full items-center justify-center rounded-full border border-terracotta/45 px-3 font-label text-label-md text-terracotta transition-colors duration-state-change hover:bg-terracotta/10">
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
            {{ $images->links('admin.partials.pagination') }}
        </div>
    </div>
@endsection
