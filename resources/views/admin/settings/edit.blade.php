@extends('layouts.admin')

@section('title', 'Site settings')

@section('content')
    <div class="space-y-6">
        <div>
            <h1 class="font-display text-3xl font-semibold tracking-tight text-stone-900">Site settings</h1>
            <p class="mt-1 text-sm text-stone-600">Global contact details and map shown across the public site.</p>
        </div>

        <form method="POST" action="{{ route('admin.settings.update') }}" class="space-y-6">
            @csrf
            @method('PUT')

            <div class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-stone-200 sm:p-6">
                <h2 class="font-display text-xl font-semibold text-stone-900">Brand</h2>

                <div class="mt-5 grid gap-5 sm:grid-cols-2">
                    <div>
                        <label for="site_name" class="block text-sm font-medium text-stone-700">Site name <span class="text-rose-600">*</span></label>
                        <input id="site_name" name="site_name" type="text" required value="{{ old('site_name', $settings['site_name'] ?? '') }}" class="mt-1.5 block min-h-11 w-full rounded-lg border-stone-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                        <x-input-error :messages="$errors->get('site_name')" class="mt-1" />
                    </div>

                    <div>
                        <label for="tagline" class="block text-sm font-medium text-stone-700">Tagline</label>
                        <input id="tagline" name="tagline" type="text" value="{{ old('tagline', $settings['tagline'] ?? '') }}" class="mt-1.5 block min-h-11 w-full rounded-lg border-stone-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                        <x-input-error :messages="$errors->get('tagline')" class="mt-1" />
                    </div>
                </div>
            </div>

            <div class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-stone-200 sm:p-6">
                <h2 class="font-display text-xl font-semibold text-stone-900">Contact</h2>

                <div class="mt-5 grid gap-5 sm:grid-cols-2">
                    <div>
                        <label for="phone" class="block text-sm font-medium text-stone-700">Phone</label>
                        <input id="phone" name="phone" type="text" value="{{ old('phone', $settings['phone'] ?? '') }}" placeholder="+977 ..." class="mt-1.5 block min-h-11 w-full rounded-lg border-stone-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                        <p class="mt-1 text-xs text-stone-500">Placeholder numbers are for demo only; replace with the real office number.</p>
                        <x-input-error :messages="$errors->get('phone')" class="mt-1" />
                    </div>

                    <div>
                        <label for="email" class="block text-sm font-medium text-stone-700">Email</label>
                        <input id="email" name="email" type="email" value="{{ old('email', $settings['email'] ?? '') }}" class="mt-1.5 block min-h-11 w-full rounded-lg border-stone-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                        <x-input-error :messages="$errors->get('email')" class="mt-1" />
                    </div>

                    <div>
                        <label for="whatsapp" class="block text-sm font-medium text-stone-700">WhatsApp number</label>
                        <input id="whatsapp" name="whatsapp" type="text" value="{{ old('whatsapp', $settings['whatsapp'] ?? '') }}" placeholder="9779800000000" class="mt-1.5 block min-h-11 w-full rounded-lg border-stone-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                        <p class="mt-1 text-xs text-stone-500">Digits only, with country code.</p>
                        <x-input-error :messages="$errors->get('whatsapp')" class="mt-1" />
                    </div>

                    <div>
                        <label for="viber" class="block text-sm font-medium text-stone-700">Viber number</label>
                        <input id="viber" name="viber" type="text" value="{{ old('viber', $settings['viber'] ?? '') }}" placeholder="9779800000000" class="mt-1.5 block min-h-11 w-full rounded-lg border-stone-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                        <p class="mt-1 text-xs text-stone-500">Digits only, with country code.</p>
                        <x-input-error :messages="$errors->get('viber')" class="mt-1" />
                    </div>

                    <div class="sm:col-span-2">
                        <label for="address" class="block text-sm font-medium text-stone-700">Address</label>
                        <textarea id="address" name="address" rows="2" class="mt-1.5 block w-full rounded-lg border-stone-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">{{ old('address', $settings['address'] ?? '') }}</textarea>
                        <x-input-error :messages="$errors->get('address')" class="mt-1" />
                    </div>

                    <div class="sm:col-span-2">
                        <label for="map_embed_url" class="block text-sm font-medium text-stone-700">Google Map embed URL</label>
                        <input id="map_embed_url" name="map_embed_url" type="url" value="{{ old('map_embed_url', $settings['map_embed_url'] ?? '') }}" placeholder="https://www.google.com/maps?q=...&output=embed" class="mt-1.5 block min-h-11 w-full rounded-lg border-stone-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                        <x-input-error :messages="$errors->get('map_embed_url')" class="mt-1" />
                    </div>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-3">
                <button type="submit" class="inline-flex min-h-11 items-center justify-center rounded-lg bg-brand-700 px-5 text-sm font-semibold text-white hover:bg-brand-800">
                    Save settings
                </button>
            </div>
        </form>
    </div>
@endsection
