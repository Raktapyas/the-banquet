@php
    $editing = $image->exists;
    $showBanquetSelect = auth()->user()->isSuperAdmin() && ! $editing;
    $inputClass = 'mt-1.5 block min-h-11 w-full rounded-2xl border-gold-hairline/25 bg-espresso text-sm text-on-espresso placeholder:text-on-espresso-muted/45 shadow-sm focus:border-marigold-gold focus:ring-marigold-gold/25';
    $selectClass = 'mt-1.5 block min-h-11 w-full rounded-2xl border-gold-hairline/25 bg-espresso text-sm text-on-espresso shadow-sm focus:border-marigold-gold focus:ring-marigold-gold/25';
    $labelClass = 'block font-label text-label-md text-on-espresso-muted';
    $hintClass = 'mt-1 font-body text-body-sm text-on-espresso-muted/75';
@endphp

<form method="POST" enctype="multipart/form-data" action="{{ $editing ? route('admin.gallery.update', $image) : route('admin.gallery.store') }}" class="flex flex-col gap-6">
    @csrf
    @if ($editing)
        @method('PATCH')
    @endif

    <div class="rounded-3xl border border-gold-hairline/25 bg-espresso-panel p-5 ledger-shadow sm:p-6">
        <div class="flex flex-col gap-1 border-b border-gold-hairline/20 pb-4">
            <span class="font-eyebrow text-eyebrow uppercase text-marigold-gold">Photo</span>
            <h2 class="font-headline text-headline-sm text-on-espresso">Image details</h2>
        </div>

        <div class="mt-5 grid gap-5 sm:grid-cols-2">
            <div class="sm:col-span-2">
                <label for="banquet_id" class="{{ $labelClass }}">Venue <span class="text-terracotta">*</span></label>

                @if ($showBanquetSelect)
                    <select id="banquet_id" name="banquet_id" required class="{{ $selectClass }}">
                        @foreach ($banquets as $banquetOption)
                            <option value="{{ $banquetOption->getKey() }}" @selected((int) old('banquet_id', $selectedBanquet?->getKey()) === $banquetOption->getKey())>
                                {{ $banquetOption->name }} · {{ $banquetOption->district->label() }}
                            </option>
                        @endforeach
                    </select>
                @else
                    <input type="hidden" name="banquet_id" value="{{ $selectedBanquet?->getKey() }}">
                    <p class="mt-1.5 flex min-h-11 items-center rounded-2xl border border-gold-hairline/20 bg-espresso px-3 font-label text-label-md text-on-espresso">
                        {{ $selectedBanquet?->name }}
                    </p>
                @endif
                <x-input-error :messages="$errors->get('banquet_id')" class="mt-1 !text-terracotta" />
            </div>

            <div class="sm:col-span-2">
                <label for="path" class="{{ $labelClass }}">Image path or URL</label>
                <input id="path" name="path" type="text" value="{{ old('path', $image->path) }}" placeholder="/images/venues/example.jpg or https://..." class="{{ $inputClass }}">
                <p class="{{ $hintClass }}">Required on create unless you upload a file.</p>
                <x-input-error :messages="$errors->get('path')" class="mt-1 !text-terracotta" />
            </div>

            <div class="sm:col-span-2">
                <label for="image" class="{{ $labelClass }}">Upload image</label>
                <input id="image" name="image" type="file" accept="image/jpeg,image/png,image/webp" class="mt-1.5 block w-full rounded-2xl border border-gold-hairline/25 bg-espresso px-3 py-2 text-sm text-on-espresso file:mr-3 file:rounded-full file:border-0 file:bg-marigold-gold/15 file:px-3 file:py-2 file:font-label file:text-label-md file:text-marigold-gold">
                <p class="{{ $hintClass }}">JPG, PNG, or WebP, up to 4 MB. An upload replaces the path.</p>
                <x-input-error :messages="$errors->get('image')" class="mt-1 !text-terracotta" />
            </div>

            @if ($editing && $image->path)
                <div class="sm:col-span-2">
                    <p class="{{ $labelClass }}">Current image</p>
                    <div class="mt-2 overflow-hidden rounded-2xl border border-gold-hairline/20 bg-espresso">
                        <img src="{{ $image->url() }}" alt="{{ $image->alt_text ?: 'Current gallery image' }}" class="aspect-[16/9] w-full object-cover">
                    </div>
                </div>
            @endif

            <div class="sm:col-span-2">
                <label for="alt_text" class="{{ $labelClass }}">Alt text</label>
                <input id="alt_text" name="alt_text" type="text" value="{{ old('alt_text', $image->alt_text) }}" placeholder="Describe the photo for accessibility" class="{{ $inputClass }}">
                <x-input-error :messages="$errors->get('alt_text')" class="mt-1 !text-terracotta" />
            </div>

            <div>
                <label for="sort_order" class="{{ $labelClass }}">Sort order</label>
                <input id="sort_order" name="sort_order" type="number" min="0" value="{{ old('sort_order', $image->sort_order ?? 0) }}" class="{{ $inputClass }}">
                <x-input-error :messages="$errors->get('sort_order')" class="mt-1 !text-terracotta" />
            </div>

            <div class="flex items-end">
                <div>
                    <input type="hidden" name="is_active" value="0">
                    <label class="inline-flex min-h-11 items-center gap-2.5 font-body text-body-md text-on-espresso">
                        <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $image->is_active)) class="h-5 w-5 rounded border-gold-hairline/40 text-marigold-gold focus:ring-marigold-gold/40">
                        Active (visible publicly)
                    </label>
                </div>
            </div>
        </div>
    </div>

    <div class="flex flex-wrap items-center gap-3">
        <button type="submit" class="inline-flex min-h-11 items-center justify-center rounded-full bg-marigold-gold px-5 font-label text-label-md text-on-marigold-gold transition-transform duration-state-change hover:-translate-y-0.5 hover:brightness-105">
            {{ $editing ? 'Save changes' : 'Add image' }}
        </button>
        <a href="{{ route('admin.gallery.index') }}" class="inline-flex min-h-11 items-center justify-center rounded-full border border-gold-hairline/30 bg-espresso px-5 font-label text-label-md text-on-espresso transition-colors duration-state-change hover:border-gold-hairline/55">
            Cancel
        </a>
    </div>
</form>
