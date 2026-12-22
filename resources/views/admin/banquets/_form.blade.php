@php
    $editing = $banquet->exists;
    $amenitiesValue = old('amenities', implode("\n", is_array($banquet->amenities) ? $banquet->amenities : []));
    $inputClass = 'mt-1.5 block min-h-11 w-full rounded-2xl border-gold-hairline/25 bg-espresso text-sm text-on-espresso placeholder:text-on-espresso-muted/45 shadow-sm focus:border-marigold-gold focus:ring-marigold-gold/25';
    $selectClass = 'mt-1.5 block min-h-11 w-full rounded-2xl border-gold-hairline/25 bg-espresso text-sm text-on-espresso shadow-sm focus:border-marigold-gold focus:ring-marigold-gold/25';
    $textareaClass = 'mt-1.5 block w-full rounded-2xl border-gold-hairline/25 bg-espresso text-sm text-on-espresso placeholder:text-on-espresso-muted/45 shadow-sm focus:border-marigold-gold focus:ring-marigold-gold/25';
    $labelClass = 'block font-label text-label-md text-on-espresso-muted';
    $hintClass = 'mt-1 font-body text-body-sm text-on-espresso-muted/75';
@endphp

<form method="POST" enctype="multipart/form-data" action="{{ $editing ? route('admin.banquets.update', $banquet) : route('admin.banquets.store') }}" class="flex flex-col gap-6">
    @csrf
    @if ($editing)
        @method('PUT')
    @endif

    <div class="rounded-3xl border border-gold-hairline/25 bg-espresso-panel p-5 ledger-shadow sm:p-6">
        <div class="flex flex-col gap-1 border-b border-gold-hairline/20 pb-4">
            <span class="font-eyebrow text-eyebrow uppercase text-marigold-gold">Profile</span>
            <h2 class="font-headline text-headline-sm text-on-espresso">Basic details</h2>
            <p class="font-body text-body-sm text-on-espresso-muted">Only the venue name, area, and district are real. Verify placeholder pricing and capacity before approval.</p>
        </div>

        <div class="mt-5 grid gap-5 sm:grid-cols-2">
            <div>
                <label for="name" class="{{ $labelClass }}">Venue name <span class="text-terracotta">*</span></label>
                <input id="name" name="name" type="text" required value="{{ old('name', $banquet->name) }}" class="{{ $inputClass }}">
                <x-input-error :messages="$errors->get('name')" class="mt-1 !text-terracotta" />
            </div>

            <div>
                <label for="slug" class="{{ $labelClass }}">Slug</label>
                <input id="slug" name="slug" type="text" value="{{ old('slug', $banquet->slug) }}" placeholder="auto-generated from name" class="{{ $inputClass }}">
                <p class="{{ $hintClass }}">Used in the public URL: /banquets/your-slug</p>
                <x-input-error :messages="$errors->get('slug')" class="mt-1 !text-terracotta" />
            </div>

            <div>
                <label for="area" class="{{ $labelClass }}">Area</label>
                <input id="area" name="area" type="text" value="{{ old('area', $banquet->area) }}" placeholder="e.g. Naxal" class="{{ $inputClass }}">
                <x-input-error :messages="$errors->get('area')" class="mt-1 !text-terracotta" />
            </div>

            <div>
                <label for="district" class="{{ $labelClass }}">District <span class="text-terracotta">*</span></label>
                <select id="district" name="district" required class="{{ $selectClass }}">
                    <option value="">Select a district</option>
                    @foreach ($districts as $district)
                        <option value="{{ $district->value }}" @selected(old('district', $banquet->district?->value) === $district->value)>
                            {{ $district->label() }}
                        </option>
                    @endforeach
                </select>
                <p class="{{ $hintClass }}">Only Kathmandu, Lalitpur, and Bhaktapur are supported.</p>
                <x-input-error :messages="$errors->get('district')" class="mt-1 !text-terracotta" />
            </div>

            <div>
                <label for="capacity" class="{{ $labelClass }}">Guest capacity <span class="text-terracotta">*</span></label>
                <input id="capacity" name="capacity" type="number" min="1" required value="{{ old('capacity', $banquet->capacity) }}" class="{{ $inputClass }}">
                <x-input-error :messages="$errors->get('capacity')" class="mt-1 !text-terracotta" />
            </div>

            <div>
                <label for="price_range" class="{{ $labelClass }}">Price range label</label>
                <input id="price_range" name="price_range" type="text" value="{{ old('price_range', $banquet->price_range) }}" placeholder="e.g. NPR 1,800–2,800 per plate" class="{{ $inputClass }}">
                <x-input-error :messages="$errors->get('price_range')" class="mt-1 !text-terracotta" />
            </div>

            <div>
                <label for="hall_charge" class="{{ $labelClass }}">Hall charge (NPR) <span class="text-terracotta">*</span></label>
                <input id="hall_charge" name="hall_charge" type="number" min="0" step="0.01" required value="{{ old('hall_charge', $banquet->hall_charge ?? 0) }}" class="{{ $inputClass }}">
                <x-input-error :messages="$errors->get('hall_charge')" class="mt-1 !text-terracotta" />
            </div>

            <div>
                <label for="phone" class="{{ $labelClass }}">Venue phone</label>
                <input id="phone" name="phone" type="text" value="{{ old('phone', $banquet->phone) }}" placeholder="Leave blank to use the site phone" class="{{ $inputClass }}">
                <p class="{{ $hintClass }}">Do not enter a real number unless verified.</p>
                <x-input-error :messages="$errors->get('phone')" class="mt-1 !text-terracotta" />
            </div>

            <div class="sm:col-span-2">
                <label for="description" class="{{ $labelClass }}">Description</label>
                <textarea id="description" name="description" rows="5" class="{{ $textareaClass }}">{{ old('description', $banquet->description) }}</textarea>
                <x-input-error :messages="$errors->get('description')" class="mt-1 !text-terracotta" />
            </div>
        </div>

        <div class="mt-5 grid gap-5 sm:grid-cols-2">
            <div>
                <label for="amenities" class="{{ $labelClass }}">Amenities</label>
                <textarea id="amenities" name="amenities" rows="4" placeholder="One per line, e.g.&#10;Parking&#10;Catering" class="{{ $textareaClass }}">{{ $amenitiesValue }}</textarea>
                <p class="{{ $hintClass }}">Separate with new lines or commas.</p>
                <x-input-error :messages="$errors->get('amenities')" class="mt-1 !text-terracotta" />
            </div>

            <div>
                <label for="cover_image" class="{{ $labelClass }}">Cover image path or URL</label>
                <input id="cover_image" name="cover_image" type="text" value="{{ old('cover_image', $banquet->cover_image) }}" placeholder="/images/venues/example.jpg" class="{{ $inputClass }}">
                <p class="{{ $hintClass }}">Optional fallback. An uploaded cover file replaces this path.</p>
                <x-input-error :messages="$errors->get('cover_image')" class="mt-1 !text-terracotta" />
            </div>
        </div>

        <div class="mt-5 grid gap-5 sm:grid-cols-2">
            <div class="sm:col-span-2">
                <label for="cover_image_file" class="{{ $labelClass }}">Upload cover photo</label>
                <input id="cover_image_file" name="cover_image_file" type="file" accept="image/jpeg,image/png,image/webp" class="mt-1.5 block w-full rounded-2xl border border-gold-hairline/25 bg-espresso px-3 py-2 text-sm text-on-espresso file:mr-3 file:rounded-full file:border-0 file:bg-marigold-gold/15 file:px-3 file:py-2 file:font-label file:text-label-md file:text-marigold-gold">
                <p class="{{ $hintClass }}">JPG, PNG, or WebP, up to 4 MB. Uploading replaces the cover image path.</p>
                <x-input-error :messages="$errors->get('cover_image_file')" class="mt-1 !text-terracotta" />
            </div>

            @if ($banquet->coverImageUrl())
                <div class="sm:col-span-2">
                    <p class="{{ $labelClass }}">Current cover</p>
                    <div class="mt-2 overflow-hidden rounded-2xl border border-gold-hairline/20 bg-espresso">
                        <img src="{{ $banquet->coverImageUrl() }}" alt="Current cover photo for {{ $banquet->name }}" class="aspect-[16/9] w-full object-cover">
                    </div>
                </div>
            @endif
        </div>
    </div>

    <div class="rounded-3xl border border-gold-hairline/25 bg-espresso-panel p-5 ledger-shadow sm:p-6">
        <div class="flex flex-col gap-1 border-b border-gold-hairline/20 pb-4">
            <span class="font-eyebrow text-eyebrow uppercase text-on-espresso-muted">Location</span>
            <h2 class="font-headline text-headline-sm text-on-espresso">Location &amp; map</h2>
            <p class="font-body text-body-sm text-on-espresso-muted">Leave these blank until the real phone number, coordinates, and map URL are verified.</p>
        </div>

        <div class="mt-5 grid gap-5 sm:grid-cols-2">
            <div>
                <label for="latitude" class="{{ $labelClass }}">Latitude</label>
                <input id="latitude" name="latitude" type="number" step="any" value="{{ old('latitude', $banquet->latitude) }}" class="{{ $inputClass }}">
                <x-input-error :messages="$errors->get('latitude')" class="mt-1 !text-terracotta" />
            </div>

            <div>
                <label for="longitude" class="{{ $labelClass }}">Longitude</label>
                <input id="longitude" name="longitude" type="number" step="any" value="{{ old('longitude', $banquet->longitude) }}" class="{{ $inputClass }}">
                <x-input-error :messages="$errors->get('longitude')" class="mt-1 !text-terracotta" />
            </div>

            <div class="sm:col-span-2">
                <label for="map_url" class="{{ $labelClass }}">Google Maps embed URL</label>
                <input id="map_url" name="map_url" type="url" value="{{ old('map_url', $banquet->map_url) }}" placeholder="https://www.google.com/maps/embed?pb=..." class="{{ $inputClass }}">
                <x-input-error :messages="$errors->get('map_url')" class="mt-1 !text-terracotta" />
            </div>

            <div class="sm:col-span-2">
                <label for="place_id" class="{{ $labelClass }}">Google Place ID</label>
                <input id="place_id" name="place_id" type="text" value="{{ old('place_id', $banquet->place_id) }}" class="{{ $inputClass }}">
                <x-input-error :messages="$errors->get('place_id')" class="mt-1 !text-terracotta" />
            </div>
        </div>
    </div>

    <div class="flex flex-wrap items-center gap-3">
        <button type="submit" class="inline-flex min-h-11 items-center justify-center rounded-full bg-marigold-gold px-5 font-label text-label-md text-on-marigold-gold transition-transform duration-state-change hover:-translate-y-0.5 hover:brightness-105">
            {{ $editing ? 'Save changes' : 'Create venue' }}
        </button>
        <a href="{{ route('admin.banquets.index') }}" class="inline-flex min-h-11 items-center justify-center rounded-full border border-gold-hairline/30 bg-espresso px-5 font-label text-label-md text-on-espresso transition-colors duration-state-change hover:border-gold-hairline/55">
            Cancel
        </a>
    </div>
</form>
