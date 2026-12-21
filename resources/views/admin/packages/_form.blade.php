@php
    $editing = $package->exists;
    $featuresValue = old('features', implode("\n", is_array($package->features) ? $package->features : []));
    $showBanquetSelect = auth()->user()->isSuperAdmin() && ! $editing;
    $inputClass = 'mt-1.5 block min-h-11 w-full rounded-2xl border-gold-hairline/25 bg-espresso text-sm text-on-espresso placeholder:text-on-espresso-muted/45 shadow-sm focus:border-marigold-gold focus:ring-marigold-gold/25';
    $selectClass = 'mt-1.5 block min-h-11 w-full rounded-2xl border-gold-hairline/25 bg-espresso text-sm text-on-espresso shadow-sm focus:border-marigold-gold focus:ring-marigold-gold/25';
    $textareaClass = 'mt-1.5 block w-full rounded-2xl border-gold-hairline/25 bg-espresso text-sm text-on-espresso placeholder:text-on-espresso-muted/45 shadow-sm focus:border-marigold-gold focus:ring-marigold-gold/25';
    $labelClass = 'block font-label text-label-md text-on-espresso-muted';
    $hintClass = 'mt-1 font-body text-body-sm text-on-espresso-muted/75';
@endphp

<form method="POST" action="{{ $editing ? route('admin.packages.update', $package) : route('admin.packages.store') }}" class="flex flex-col gap-6">
    @csrf
    @if ($editing)
        @method('PUT')
    @endif

    <div class="rounded-3xl border border-gold-hairline/25 bg-espresso-panel p-5 ledger-shadow sm:p-6">
        <div class="flex flex-col gap-1 border-b border-gold-hairline/20 pb-4">
            <span class="font-eyebrow text-eyebrow uppercase text-marigold-gold">Menu Item</span>
            <h2 class="font-headline text-headline-sm text-on-espresso">Package details</h2>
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

            <div>
                <label for="name" class="{{ $labelClass }}">Name <span class="text-terracotta">*</span></label>
                <input id="name" name="name" type="text" required value="{{ old('name', $package->name) }}" class="{{ $inputClass }}">
                <x-input-error :messages="$errors->get('name')" class="mt-1 !text-terracotta" />
            </div>

            <div>
                <label for="slug" class="{{ $labelClass }}">Slug</label>
                <input id="slug" name="slug" type="text" value="{{ old('slug', $package->slug) }}" placeholder="auto-generated from name" class="{{ $inputClass }}">
                <x-input-error :messages="$errors->get('slug')" class="mt-1 !text-terracotta" />
            </div>

            <div>
                <label for="type" class="{{ $labelClass }}">Type <span class="text-terracotta">*</span></label>
                <select id="type" name="type" required class="{{ $selectClass }}">
                    @foreach ($types as $type)
                        <option value="{{ $type->value }}" @selected(old('type', $package->type?->value) === $type->value)>
                            {{ $type->label() }}
                        </option>
                    @endforeach
                </select>
                <x-input-error :messages="$errors->get('type')" class="mt-1 !text-terracotta" />
            </div>

            <div>
                <label for="price_per_plate" class="{{ $labelClass }}">Price per plate (NPR) <span class="text-terracotta">*</span></label>
                <input id="price_per_plate" name="price_per_plate" type="number" min="0" step="0.01" required value="{{ old('price_per_plate', $package->price_per_plate ?? 0) }}" class="{{ $inputClass }}">
                <x-input-error :messages="$errors->get('price_per_plate')" class="mt-1 !text-terracotta" />
            </div>

            <div>
                <label for="image_path" class="{{ $labelClass }}">Image path or URL</label>
                <input id="image_path" name="image_path" type="text" value="{{ old('image_path', $package->image_path) }}" class="{{ $inputClass }}">
                <x-input-error :messages="$errors->get('image_path')" class="mt-1 !text-terracotta" />
            </div>

            <div>
                <label for="sort_order" class="{{ $labelClass }}">Sort order</label>
                <input id="sort_order" name="sort_order" type="number" min="0" value="{{ old('sort_order', $package->sort_order ?? 0) }}" class="{{ $inputClass }}">
                <x-input-error :messages="$errors->get('sort_order')" class="mt-1 !text-terracotta" />
            </div>

            <div class="sm:col-span-2">
                <label for="description" class="{{ $labelClass }}">Description</label>
                <textarea id="description" name="description" rows="4" class="{{ $textareaClass }}">{{ old('description', $package->description) }}</textarea>
                <x-input-error :messages="$errors->get('description')" class="mt-1 !text-terracotta" />
            </div>

            <div class="sm:col-span-2">
                <label for="features" class="{{ $labelClass }}">Features</label>
                <textarea id="features" name="features" rows="4" placeholder="One per line, e.g.&#10;Hall included&#10;Stage decoration" class="{{ $textareaClass }}">{{ $featuresValue }}</textarea>
                <p class="{{ $hintClass }}">Separate with new lines or commas.</p>
                <x-input-error :messages="$errors->get('features')" class="mt-1 !text-terracotta" />
            </div>
        </div>

        <div class="mt-5 flex flex-col gap-3 border-t border-gold-hairline/20 pt-5">
            <div>
                <input type="hidden" name="includes_hall" value="0">
                <label class="inline-flex min-h-11 items-center gap-2.5 font-body text-body-md text-on-espresso">
                    <input type="checkbox" name="includes_hall" value="1" @checked(old('includes_hall', $package->includes_hall)) class="h-5 w-5 rounded border-gold-hairline/40 text-marigold-gold focus:ring-marigold-gold/40">
                    Includes the hall (waives hall charge)
                </label>
                <x-input-error :messages="$errors->get('includes_hall')" class="mt-1 !text-terracotta" />
            </div>

            <div>
                <input type="hidden" name="is_active" value="0">
                <label class="inline-flex min-h-11 items-center gap-2.5 font-body text-body-md text-on-espresso">
                    <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $package->is_active)) class="h-5 w-5 rounded border-gold-hairline/40 text-marigold-gold focus:ring-marigold-gold/40">
                    Active (visible on the public site)
                </label>
                <x-input-error :messages="$errors->get('is_active')" class="mt-1 !text-terracotta" />
            </div>
        </div>
    </div>

    <div class="flex flex-wrap items-center gap-3">
        <button type="submit" class="inline-flex min-h-11 items-center justify-center rounded-full bg-marigold-gold px-5 font-label text-label-md text-on-marigold-gold transition-transform duration-state-change hover:-translate-y-0.5 hover:brightness-105">
            {{ $editing ? 'Save changes' : 'Create package' }}
        </button>
        <a href="{{ route('admin.packages.index') }}" class="inline-flex min-h-11 items-center justify-center rounded-full border border-gold-hairline/30 bg-espresso px-5 font-label text-label-md text-on-espresso transition-colors duration-state-change hover:border-gold-hairline/55">
            Cancel
        </a>
    </div>
</form>
