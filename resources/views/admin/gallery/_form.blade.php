@php
    $editing = $image->exists;
    $showBanquetSelect = auth()->user()->isSuperAdmin() && ! $editing;
@endphp

<form method="POST" enctype="multipart/form-data" action="{{ $editing ? route('admin.gallery.update', $image) : route('admin.gallery.store') }}" class="space-y-6">
    @csrf
    @if ($editing)
        @method('PATCH')
    @endif

    <div class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-stone-200 sm:p-6">
        <h2 class="font-display text-xl font-semibold text-stone-900">Image details</h2>

        <div class="mt-5 grid gap-5 sm:grid-cols-2">
            <div class="sm:col-span-2">
                <label for="banquet_id" class="block text-sm font-medium text-stone-700">Venue <span class="text-rose-600">*</span></label>

                @if ($showBanquetSelect)
                    <select id="banquet_id" name="banquet_id" required class="mt-1.5 block min-h-11 w-full rounded-lg border-stone-300 bg-white text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                        @foreach ($banquets as $banquetOption)
                            <option value="{{ $banquetOption->getKey() }}" @selected((int) old('banquet_id', $selectedBanquet?->getKey()) === $banquetOption->getKey())>
                                {{ $banquetOption->name }} · {{ $banquetOption->district->label() }}
                            </option>
                        @endforeach
                    </select>
                @else
                    <input type="hidden" name="banquet_id" value="{{ $selectedBanquet?->getKey() }}">
                    <p class="mt-1.5 flex min-h-11 items-center rounded-lg bg-stone-50 px-3 text-sm font-medium text-stone-800 ring-1 ring-stone-200">
                        {{ $selectedBanquet?->name }}
                    </p>
                @endif
                <x-input-error :messages="$errors->get('banquet_id')" class="mt-1" />
            </div>

            <div class="sm:col-span-2">
                <label for="path" class="block text-sm font-medium text-stone-700">Image path or URL</label>
                <input id="path" name="path" type="text" value="{{ old('path', $image->path) }}" placeholder="/images/venues/example.jpg or https://..." class="mt-1.5 block min-h-11 w-full rounded-lg border-stone-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                <p class="mt-1 text-xs text-stone-500">Required on create unless you upload a file.</p>
                <x-input-error :messages="$errors->get('path')" class="mt-1" />
            </div>

            <div class="sm:col-span-2">
                <label for="image" class="block text-sm font-medium text-stone-700">Upload image</label>
                <input id="image" name="image" type="file" accept="image/jpeg,image/png,image/webp" class="mt-1.5 block w-full rounded-lg border border-stone-300 bg-white px-3 py-2 text-sm text-stone-700 file:mr-3 file:rounded-md file:border-0 file:bg-brand-50 file:px-3 file:py-2 file:text-sm file:font-semibold file:text-brand-700">
                <p class="mt-1 text-xs text-stone-500">JPG, PNG, or WebP, up to 4 MB. An upload replaces the path.</p>
                <x-input-error :messages="$errors->get('image')" class="mt-1" />
            </div>

            @if ($editing && $image->path)
                <div class="sm:col-span-2">
                    <p class="text-sm font-medium text-stone-700">Current image</p>
                    <div class="mt-2 overflow-hidden rounded-xl bg-stone-100 ring-1 ring-stone-200">
                        <img src="{{ $image->url() }}" alt="{{ $image->alt_text ?: 'Current gallery image' }}" class="aspect-[16/9] w-full object-cover">
                    </div>
                </div>
            @endif

            <div class="sm:col-span-2">
                <label for="alt_text" class="block text-sm font-medium text-stone-700">Alt text</label>
                <input id="alt_text" name="alt_text" type="text" value="{{ old('alt_text', $image->alt_text) }}" placeholder="Describe the photo for accessibility" class="mt-1.5 block min-h-11 w-full rounded-lg border-stone-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                <x-input-error :messages="$errors->get('alt_text')" class="mt-1" />
            </div>

            <div>
                <label for="sort_order" class="block text-sm font-medium text-stone-700">Sort order</label>
                <input id="sort_order" name="sort_order" type="number" min="0" value="{{ old('sort_order', $image->sort_order ?? 0) }}" class="mt-1.5 block min-h-11 w-full rounded-lg border-stone-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                <x-input-error :messages="$errors->get('sort_order')" class="mt-1" />
            </div>

            <div class="flex items-end">
                <div>
                    <input type="hidden" name="is_active" value="0">
                    <label class="inline-flex min-h-11 items-center gap-2 text-sm font-medium text-stone-700">
                        <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $image->is_active)) class="h-5 w-5 rounded border-stone-300 text-brand-700 focus:ring-brand-500">
                        Active (visible publicly)
                    </label>
                </div>
            </div>
        </div>
    </div>

    <div class="flex flex-wrap items-center gap-3">
        <button type="submit" class="inline-flex min-h-11 items-center justify-center rounded-lg bg-brand-700 px-5 text-sm font-semibold text-white hover:bg-brand-800">
            {{ $editing ? 'Save changes' : 'Add image' }}
        </button>
        <a href="{{ route('admin.gallery.index') }}" class="inline-flex min-h-11 items-center justify-center rounded-lg bg-white px-5 text-sm font-semibold text-stone-700 ring-1 ring-stone-300 hover:bg-stone-50">
            Cancel
        </a>
    </div>
</form>
