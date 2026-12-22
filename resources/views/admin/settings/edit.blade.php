@extends('layouts.admin')

@section('title', 'Site settings')

@section('content')
    <div class="flex flex-col gap-6">
        <div class="flex flex-col gap-2 border-b border-gold-hairline/25 pb-6">
            <span class="font-eyebrow text-eyebrow uppercase text-marigold-gold">Platform</span>
            <h1 class="font-headline text-headline-lg-mobile text-on-espresso md:text-headline-lg">Site settings</h1>
            <p class="max-w-prose font-body text-body-md text-on-espresso-muted">Global contact details and map shown across the public site.</p>
        </div>

        @php
            $inputClass = 'mt-1.5 block min-h-11 w-full rounded-2xl border-gold-hairline/25 bg-espresso text-sm text-on-espresso placeholder:text-on-espresso-muted/45 shadow-sm focus:border-marigold-gold focus:ring-marigold-gold/25';
            $labelClass = 'block font-label text-label-md text-on-espresso-muted';
            $hintClass = 'mt-1 font-body text-body-sm text-on-espresso-muted/75';
        @endphp

        <form method="POST" enctype="multipart/form-data" action="{{ route('admin.settings.update') }}" class="flex flex-col gap-6">
            @csrf
            @method('PUT')

            <div class="grid grid-cols-1 items-start gap-6 lg:grid-cols-2">
                <section class="rounded-3xl border border-gold-hairline/25 bg-espresso-panel p-5 ledger-shadow sm:p-6">
                    <div class="flex flex-col gap-1 border-b border-gold-hairline/20 pb-4">
                        <span class="font-eyebrow text-eyebrow uppercase text-marigold-gold">Identity</span>
                        <h2 class="font-headline text-headline-sm text-on-espresso">Brand</h2>
                    </div>

                    <div class="mt-5 grid gap-5">
                        <div>
                            <label for="site_name" class="{{ $labelClass }}">Site name <span class="text-terracotta">*</span></label>
                            <input id="site_name" name="site_name" type="text" required value="{{ old('site_name', $settings['site_name'] ?? '') }}" class="{{ $inputClass }}">
                            <x-input-error :messages="$errors->get('site_name')" class="mt-1 !text-terracotta" />
                        </div>

                        <div>
                            <label for="tagline" class="{{ $labelClass }}">Tagline</label>
                            <input id="tagline" name="tagline" type="text" value="{{ old('tagline', $settings['tagline'] ?? '') }}" class="{{ $inputClass }}">
                            <x-input-error :messages="$errors->get('tagline')" class="mt-1 !text-terracotta" />
                        </div>

                        <div>
                            <label for="site_logo_file" class="{{ $labelClass }}">Site logo</label>

                            @php $logoUrl = \App\Models\SiteSetting::publicUrl($settings['site_logo'] ?? null); @endphp

                            @if ($logoUrl)
                                <div class="mt-2 flex items-center rounded-2xl border border-gold-hairline/20 bg-surface px-3 py-2">
                                    <img src="{{ $logoUrl }}" alt="Current site logo" class="h-10 w-auto max-w-[180px] object-contain">
                                </div>
                            @endif

                            <input id="site_logo_file" name="site_logo_file" type="file" accept="image/jpeg,image/png,image/webp" class="mt-2 block w-full rounded-2xl border border-gold-hairline/25 bg-espresso px-3 py-2 text-sm text-on-espresso file:mr-3 file:rounded-full file:border-0 file:bg-marigold-gold/15 file:px-3 file:py-2 file:font-label file:text-label-md file:text-marigold-gold">
                            <p class="{{ $hintClass }}">JPG, PNG, or WebP, up to 4 MB. Replaces the sparkles mark and wordmark site-wide.</p>
                            <x-input-error :messages="$errors->get('site_logo_file')" class="mt-1 !text-terracotta" />

                            @if ($logoUrl)
                                <div class="mt-3">
                                    <input type="hidden" name="remove_site_logo" value="0">
                                    <label class="inline-flex min-h-11 items-center gap-2.5 font-body text-body-md text-on-espresso">
                                        <input type="checkbox" name="remove_site_logo" value="1" @checked(old('remove_site_logo')) class="h-5 w-5 rounded border-gold-hairline/40 text-marigold-gold focus:ring-marigold-gold/40">
                                        Remove current logo
                                    </label>
                                    <x-input-error :messages="$errors->get('remove_site_logo')" class="mt-1 !text-terracotta" />
                                </div>
                            @endif
                        </div>
                    </div>
                </section>

                <section class="rounded-3xl border border-gold-hairline/25 bg-espresso-panel p-5 ledger-shadow sm:p-6">
                    <div class="flex flex-col gap-1 border-b border-gold-hairline/20 pb-4">
                        <span class="font-eyebrow text-eyebrow uppercase text-marigold-gold">Reach us</span>
                        <h2 class="font-headline text-headline-sm text-on-espresso">Contact</h2>
                    </div>

                    <div class="mt-5 grid gap-5 sm:grid-cols-2">
                        <div>
                            <label for="phone" class="{{ $labelClass }}">Phone</label>
                            <input id="phone" name="phone" type="text" value="{{ old('phone', $settings['phone'] ?? '') }}" placeholder="+977 ..." class="{{ $inputClass }}">
                            <p class="{{ $hintClass }}">Placeholder numbers are for demo only; replace with the real office number.</p>
                            <x-input-error :messages="$errors->get('phone')" class="mt-1 !text-terracotta" />
                        </div>

                        <div>
                            <label for="email" class="{{ $labelClass }}">Email</label>
                            <input id="email" name="email" type="email" value="{{ old('email', $settings['email'] ?? '') }}" class="{{ $inputClass }}">
                            <x-input-error :messages="$errors->get('email')" class="mt-1 !text-terracotta" />
                        </div>

                        <div>
                            <label for="whatsapp" class="{{ $labelClass }}">WhatsApp number</label>
                            <input id="whatsapp" name="whatsapp" type="text" value="{{ old('whatsapp', $settings['whatsapp'] ?? '') }}" placeholder="9779800000000" class="{{ $inputClass }}">
                            <p class="{{ $hintClass }}">Digits only, with country code.</p>
                            <x-input-error :messages="$errors->get('whatsapp')" class="mt-1 !text-terracotta" />
                        </div>

                        <div>
                            <label for="viber" class="{{ $labelClass }}">Viber number</label>
                            <input id="viber" name="viber" type="text" value="{{ old('viber', $settings['viber'] ?? '') }}" placeholder="9779800000000" class="{{ $inputClass }}">
                            <p class="{{ $hintClass }}">Digits only, with country code.</p>
                            <x-input-error :messages="$errors->get('viber')" class="mt-1 !text-terracotta" />
                        </div>

                        <div class="sm:col-span-2">
                            <label for="address" class="{{ $labelClass }}">Address</label>
                            <textarea id="address" name="address" rows="2" class="mt-1.5 block w-full rounded-2xl border-gold-hairline/25 bg-espresso text-sm text-on-espresso placeholder:text-on-espresso-muted/45 shadow-sm focus:border-marigold-gold focus:ring-marigold-gold/25">{{ old('address', $settings['address'] ?? '') }}</textarea>
                            <x-input-error :messages="$errors->get('address')" class="mt-1 !text-terracotta" />
                        </div>

                        <div class="sm:col-span-2">
                            <label for="map_embed_url" class="{{ $labelClass }}">Google Map embed URL</label>
                            <input id="map_embed_url" name="map_embed_url" type="url" value="{{ old('map_embed_url', $settings['map_embed_url'] ?? '') }}" placeholder="https://www.google.com/maps?q=...&output=embed" class="{{ $inputClass }}">
                            <x-input-error :messages="$errors->get('map_embed_url')" class="mt-1 !text-terracotta" />
                        </div>
                    </div>
                </section>
            </div>

            <div class="flex flex-wrap items-center gap-3">
                <button type="submit" class="inline-flex min-h-11 items-center justify-center rounded-full bg-marigold-gold px-5 font-label text-label-md text-on-marigold-gold transition-transform duration-state-change hover:-translate-y-0.5 hover:brightness-105">
                    Save settings
                </button>
            </div>
        </form>
    </div>
@endsection
