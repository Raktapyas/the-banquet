@php
    $editing = $banquet->exists;
    $amenitiesValue = old('amenities', implode("\n", is_array($banquet->amenities) ? $banquet->amenities : []));
@endphp

<form method="POST" action="{{ $editing ? route('admin.banquets.update', $banquet) : route('admin.banquets.store') }}" class="space-y-6">
    @csrf
    @if ($editing)
        @method('PUT')
    @endif

    <div class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-stone-200 sm:p-6">
        <h2 class="font-display text-xl font-semibold text-stone-900">Basic details</h2>
        <p class="mt-1 text-sm text-stone-600">Only the venue name, area, and district are real. Verify placeholder pricing and capacity before approval.</p>

        <div class="mt-5 grid gap-5 sm:grid-cols-2">
            <div>
                <label for="name" class="block text-sm font-medium text-stone-700">Venue name <span class="text-rose-600">*</span></label>
                <input id="name" name="name" type="text" required value="{{ old('name', $banquet->name) }}" class="mt-1.5 block min-h-11 w-full rounded-lg border-stone-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                <x-input-error :messages="$errors->get('name')" class="mt-1" />
            </div>

            <div>
                <label for="slug" class="block text-sm font-medium text-stone-700">Slug</label>
                <input id="slug" name="slug" type="text" value="{{ old('slug', $banquet->slug) }}" placeholder="auto-generated from name" class="mt-1.5 block min-h-11 w-full rounded-lg border-stone-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                <p class="mt-1 text-xs text-stone-500">Used in the public URL: /banquets/your-slug</p>
                <x-input-error :messages="$errors->get('slug')" class="mt-1" />
            </div>

            <div>
                <label for="area" class="block text-sm font-medium text-stone-700">Area</label>
                <input id="area" name="area" type="text" value="{{ old('area', $banquet->area) }}" placeholder="e.g. Naxal" class="mt-1.5 block min-h-11 w-full rounded-lg border-stone-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                <x-input-error :messages="$errors->get('area')" class="mt-1" />
            </div>

            <div>
                <label for="district" class="block text-sm font-medium text-stone-700">District <span class="text-rose-600">*</span></label>
                <select id="district" name="district" required class="mt-1.5 block min-h-11 w-full rounded-lg border-stone-300 bg-white text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                    <option value="">Select a district</option>
                    @foreach ($districts as $district)
                        <option value="{{ $district->value }}" @selected(old('district', $banquet->district?->value) === $district->value)>
                            {{ $district->label() }}
                        </option>
                    @endforeach
                </select>
                <p class="mt-1 text-xs text-stone-500">Only Kathmandu, Lalitpur, and Bhaktapur are supported.</p>
                <x-input-error :messages="$errors->get('district')" class="mt-1" />
            </div>

            <div>
                <label for="capacity" class="block text-sm font-medium text-stone-700">Guest capacity <span class="text-rose-600">*</span></label>
                <input id="capacity" name="capacity" type="number" min="1" required value="{{ old('capacity', $banquet->capacity) }}" class="mt-1.5 block min-h-11 w-full rounded-lg border-stone-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                <x-input-error :messages="$errors->get('capacity')" class="mt-1" />
            </div>

            <div>
                <label for="price_range" class="block text-sm font-medium text-stone-700">Price range label</label>
                <input id="price_range" name="price_range" type="text" value="{{ old('price_range', $banquet->price_range) }}" placeholder="e.g. NPR 1,800–2,800 per plate" class="mt-1.5 block min-h-11 w-full rounded-lg border-stone-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                <x-input-error :messages="$errors->get('price_range')" class="mt-1" />
            </div>

            <div>
                <label for="hall_charge" class="block text-sm font-medium text-stone-700">Hall charge (NPR) <span class="text-rose-600">*</span></label>
                <input id="hall_charge" name="hall_charge" type="number" min="0" step="0.01" required value="{{ old('hall_charge', $banquet->hall_charge ?? 0) }}" class="mt-1.5 block min-h-11 w-full rounded-lg border-stone-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                <x-input-error :messages="$errors->get('hall_charge')" class="mt-1" />
            </div>

            <div>
                <label for="phone" class="block text-sm font-medium text-stone-700">Venue phone</label>
                <input id="phone" name="phone" type="text" value="{{ old('phone', $banquet->phone) }}" placeholder="Leave blank to use the site phone" class="mt-1.5 block min-h-11 w-full rounded-lg border-stone-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                <p class="mt-1 text-xs text-stone-500">Do not enter a real number unless verified.</p>
                <x-input-error :messages="$errors->get('phone')" class="mt-1" />
            </div>
        </div>

        <div class="mt-5">
            <label for="description" class="block text-sm font-medium text-stone-700">Description</label>
            <textarea id="description" name="description" rows="5" class="mt-1.5 block w-full rounded-lg border-stone-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">{{ old('description', $banquet->description) }}</textarea>
            <x-input-error :messages="$errors->get('description')" class="mt-1" />
        </div>

        <div class="mt-5 grid gap-5 sm:grid-cols-2">
            <div>
                <label for="amenities" class="block text-sm font-medium text-stone-700">Amenities</label>
                <textarea id="amenities" name="amenities" rows="4" placeholder="One per line, e.g.&#10;Parking&#10;Catering" class="mt-1.5 block w-full rounded-lg border-stone-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">{{ $amenitiesValue }}</textarea>
                <p class="mt-1 text-xs text-stone-500">Separate with new lines or commas.</p>
                <x-input-error :messages="$errors->get('amenities')" class="mt-1" />
            </div>

            <div>
                <label for="cover_image" class="block text-sm font-medium text-stone-700">Cover image path or URL</label>
                <input id="cover_image" name="cover_image" type="text" value="{{ old('cover_image', $banquet->cover_image) }}" placeholder="/images/venues/example.jpg" class="mt-1.5 block min-h-11 w-full rounded-lg border-stone-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                <x-input-error :messages="$errors->get('cover_image')" class="mt-1" />
            </div>
        </div>
    </div>

    <div class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-stone-200 sm:p-6">
        <h2 class="font-display text-xl font-semibold text-stone-900">Location &amp; map</h2>
        <p class="mt-1 text-sm text-stone-600">Leave these blank until the real phone number, coordinates, and map URL are verified.</p>

        <div class="mt-5 grid gap-5 sm:grid-cols-2">
            <div>
                <label for="latitude" class="block text-sm font-medium text-stone-700">Latitude</label>
                <input id="latitude" name="latitude" type="number" step="any" value="{{ old('latitude', $banquet->latitude) }}" class="mt-1.5 block min-h-11 w-full rounded-lg border-stone-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                <x-input-error :messages="$errors->get('latitude')" class="mt-1" />
            </div>

            <div>
                <label for="longitude" class="block text-sm font-medium text-stone-700">Longitude</label>
                <input id="longitude" name="longitude" type="number" step="any" value="{{ old('longitude', $banquet->longitude) }}" class="mt-1.5 block min-h-11 w-full rounded-lg border-stone-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                <x-input-error :messages="$errors->get('longitude')" class="mt-1" />
            </div>

            <div class="sm:col-span-2">
                <label for="map_url" class="block text-sm font-medium text-stone-700">Google Maps embed URL</label>
                <input id="map_url" name="map_url" type="url" value="{{ old('map_url', $banquet->map_url) }}" placeholder="https://www.google.com/maps/embed?pb=..." class="mt-1.5 block min-h-11 w-full rounded-lg border-stone-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                <x-input-error :messages="$errors->get('map_url')" class="mt-1" />
            </div>

            <div class="sm:col-span-2">
                <label for="place_id" class="block text-sm font-medium text-stone-700">Google Place ID</label>
                <input id="place_id" name="place_id" type="text" value="{{ old('place_id', $banquet->place_id) }}" class="mt-1.5 block min-h-11 w-full rounded-lg border-stone-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                <x-input-error :messages="$errors->get('place_id')" class="mt-1" />
            </div>
        </div>
    </div>

    <div class="flex flex-wrap items-center gap-3">
        <button type="submit" class="inline-flex min-h-11 items-center justify-center rounded-lg bg-brand-700 px-5 text-sm font-semibold text-white hover:bg-brand-800">
            {{ $editing ? 'Save changes' : 'Create venue' }}
        </button>
        <a href="{{ route('admin.banquets.index') }}" class="inline-flex min-h-11 items-center justify-center rounded-lg bg-white px-5 text-sm font-semibold text-stone-700 ring-1 ring-stone-300 hover:bg-stone-50">
            Cancel
        </a>
    </div>
</form>
