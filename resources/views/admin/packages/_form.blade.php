@php
    $editing = $package->exists;
    $featuresValue = old('features', implode("\n", is_array($package->features) ? $package->features : []));
    $showBanquetSelect = auth()->user()->isSuperAdmin() && ! $editing;
@endphp

<form method="POST" action="{{ $editing ? route('admin.packages.update', $package) : route('admin.packages.store') }}" class="space-y-6">
    @csrf
    @if ($editing)
        @method('PUT')
    @endif

    <div class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-stone-200 sm:p-6">
        <h2 class="font-display text-xl font-semibold text-stone-900">Package details</h2>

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

            <div>
                <label for="name" class="block text-sm font-medium text-stone-700">Name <span class="text-rose-600">*</span></label>
                <input id="name" name="name" type="text" required value="{{ old('name', $package->name) }}" class="mt-1.5 block min-h-11 w-full rounded-lg border-stone-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                <x-input-error :messages="$errors->get('name')" class="mt-1" />
            </div>

            <div>
                <label for="slug" class="block text-sm font-medium text-stone-700">Slug</label>
                <input id="slug" name="slug" type="text" value="{{ old('slug', $package->slug) }}" placeholder="auto-generated from name" class="mt-1.5 block min-h-11 w-full rounded-lg border-stone-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                <x-input-error :messages="$errors->get('slug')" class="mt-1" />
            </div>

            <div>
                <label for="type" class="block text-sm font-medium text-stone-700">Type <span class="text-rose-600">*</span></label>
                <select id="type" name="type" required class="mt-1.5 block min-h-11 w-full rounded-lg border-stone-300 bg-white text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                    @foreach ($types as $type)
                        <option value="{{ $type->value }}" @selected(old('type', $package->type?->value) === $type->value)>
                            {{ $type->label() }}
                        </option>
                    @endforeach
                </select>
                <x-input-error :messages="$errors->get('type')" class="mt-1" />
            </div>

            <div>
                <label for="price_per_plate" class="block text-sm font-medium text-stone-700">Price per plate (NPR) <span class="text-rose-600">*</span></label>
                <input id="price_per_plate" name="price_per_plate" type="number" min="0" step="0.01" required value="{{ old('price_per_plate', $package->price_per_plate ?? 0) }}" class="mt-1.5 block min-h-11 w-full rounded-lg border-stone-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                <x-input-error :messages="$errors->get('price_per_plate')" class="mt-1" />
            </div>

            <div>
                <label for="image_path" class="block text-sm font-medium text-stone-700">Image path or URL</label>
                <input id="image_path" name="image_path" type="text" value="{{ old('image_path', $package->image_path) }}" class="mt-1.5 block min-h-11 w-full rounded-lg border-stone-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                <x-input-error :messages="$errors->get('image_path')" class="mt-1" />
            </div>

            <div>
                <label for="sort_order" class="block text-sm font-medium text-stone-700">Sort order</label>
                <input id="sort_order" name="sort_order" type="number" min="0" value="{{ old('sort_order', $package->sort_order ?? 0) }}" class="mt-1.5 block min-h-11 w-full rounded-lg border-stone-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                <x-input-error :messages="$errors->get('sort_order')" class="mt-1" />
            </div>

            <div class="sm:col-span-2">
                <label for="description" class="block text-sm font-medium text-stone-700">Description</label>
                <textarea id="description" name="description" rows="4" class="mt-1.5 block w-full rounded-lg border-stone-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">{{ old('description', $package->description) }}</textarea>
                <x-input-error :messages="$errors->get('description')" class="mt-1" />
            </div>

            <div class="sm:col-span-2">
                <label for="features" class="block text-sm font-medium text-stone-700">Features</label>
                <textarea id="features" name="features" rows="4" placeholder="One per line, e.g.&#10;Hall included&#10;Stage decoration" class="mt-1.5 block w-full rounded-lg border-stone-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">{{ $featuresValue }}</textarea>
                <p class="mt-1 text-xs text-stone-500">Separate with new lines or commas.</p>
                <x-input-error :messages="$errors->get('features')" class="mt-1" />
            </div>
        </div>

        <div class="mt-5 space-y-3">
            <div>
                <input type="hidden" name="includes_hall" value="0">
                <label class="inline-flex min-h-11 items-center gap-2 text-sm font-medium text-stone-700">
                    <input type="checkbox" name="includes_hall" value="1" @checked(old('includes_hall', $package->includes_hall)) class="h-5 w-5 rounded border-stone-300 text-brand-700 focus:ring-brand-500">
                    Includes the hall (waives hall charge)
                </label>
                <x-input-error :messages="$errors->get('includes_hall')" class="mt-1" />
            </div>

            <div>
                <input type="hidden" name="is_active" value="0">
                <label class="inline-flex min-h-11 items-center gap-2 text-sm font-medium text-stone-700">
                    <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $package->is_active)) class="h-5 w-5 rounded border-stone-300 text-brand-700 focus:ring-brand-500">
                    Active (visible on the public site)
                </label>
                <x-input-error :messages="$errors->get('is_active')" class="mt-1" />
            </div>
        </div>
    </div>

    <div class="flex flex-wrap items-center gap-3">
        <button type="submit" class="inline-flex min-h-11 items-center justify-center rounded-lg bg-brand-700 px-5 text-sm font-semibold text-white hover:bg-brand-800">
            {{ $editing ? 'Save changes' : 'Create package' }}
        </button>
        <a href="{{ route('admin.packages.index') }}" class="inline-flex min-h-11 items-center justify-center rounded-lg bg-white px-5 text-sm font-semibold text-stone-700 ring-1 ring-stone-300 hover:bg-stone-50">
            Cancel
        </a>
    </div>
</form>
