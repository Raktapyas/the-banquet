@php
    $editing = $admin->exists;
    $inputClass = 'mt-1.5 block min-h-11 w-full rounded-2xl border-gold-hairline/25 bg-espresso text-sm text-on-espresso placeholder:text-on-espresso-muted/45 shadow-sm focus:border-marigold-gold focus:ring-marigold-gold/25';
    $selectClass = 'mt-1.5 block min-h-11 w-full rounded-2xl border-gold-hairline/25 bg-espresso text-sm text-on-espresso shadow-sm focus:border-marigold-gold focus:ring-marigold-gold/25';
    $labelClass = 'block font-label text-label-md text-on-espresso-muted';
    $hintClass = 'mt-1 font-body text-body-sm text-on-espresso-muted/75';
@endphp

<form method="POST" action="{{ $editing ? route('admin.admins.update', $admin) : route('admin.admins.store') }}" class="flex flex-col gap-6">
    @csrf
    @if ($editing)
        @method('PUT')
    @endif

    <div class="rounded-3xl border border-gold-hairline/25 bg-espresso-panel p-5 ledger-shadow sm:p-6">
        <div class="flex flex-col gap-1 border-b border-gold-hairline/20 pb-4">
            <span class="font-eyebrow text-eyebrow uppercase text-marigold-gold">Credentials</span>
            <h2 class="font-headline text-headline-sm text-on-espresso">Account details</h2>
        </div>

        <div class="mt-5 grid gap-5 sm:grid-cols-2">
            <div>
                <label for="name" class="{{ $labelClass }}">Name <span class="text-terracotta">*</span></label>
                <input id="name" name="name" type="text" required value="{{ old('name', $admin->name) }}" class="{{ $inputClass }}">
                <x-input-error :messages="$errors->get('name')" class="mt-1 !text-terracotta" />
            </div>

            <div>
                <label for="email" class="{{ $labelClass }}">Email <span class="text-terracotta">*</span></label>
                <input id="email" name="email" type="email" required value="{{ old('email', $admin->email) }}" class="{{ $inputClass }}">
                <x-input-error :messages="$errors->get('email')" class="mt-1 !text-terracotta" />
            </div>

            <div>
                <label for="password" class="{{ $labelClass }}">
                    Password @unless ($editing)<span class="text-terracotta">*</span>@endunless
                </label>
                <input id="password" name="password" type="password" @required(! $editing) autocomplete="new-password" class="{{ $inputClass }}">
                <p class="{{ $hintClass }}">
                    {{ $editing ? 'Leave blank to keep the current password.' : 'At least 8 characters.' }}
                </p>
                <x-input-error :messages="$errors->get('password')" class="mt-1 !text-terracotta" />
            </div>

            <div>
                <label for="password_confirmation" class="{{ $labelClass }}">Confirm password @unless ($editing)<span class="text-terracotta">*</span>@endunless</label>
                <input id="password_confirmation" name="password_confirmation" type="password" @required(! $editing) autocomplete="new-password" class="{{ $inputClass }}">
            </div>

            <div class="sm:col-span-2">
                <label for="banquet_id" class="{{ $labelClass }}">Assigned venue <span class="text-terracotta">*</span></label>
                <select id="banquet_id" name="banquet_id" required class="{{ $selectClass }}">
                    <option value="">Select a venue</option>
                    @foreach ($banquets as $banquetOption)
                        <option value="{{ $banquetOption->getKey() }}" @selected((int) old('banquet_id', $admin->banquet_id) === $banquetOption->getKey())>
                            {{ $banquetOption->name }} · {{ $banquetOption->district->label() }}
                        </option>
                    @endforeach
                </select>
                <p class="{{ $hintClass }}">Only venues without an assigned banquet admin are listed.</p>
                <x-input-error :messages="$errors->get('banquet_id')" class="mt-1 !text-terracotta" />
            </div>
        </div>
    </div>

    <div class="flex flex-wrap items-center gap-3">
        <button type="submit" class="inline-flex min-h-11 items-center justify-center rounded-full bg-marigold-gold px-5 font-label text-label-md text-on-marigold-gold transition-transform duration-state-change hover:-translate-y-0.5 hover:brightness-105">
            {{ $editing ? 'Save changes' : 'Create account' }}
        </button>
        <a href="{{ route('admin.admins.index') }}" class="inline-flex min-h-11 items-center justify-center rounded-full border border-gold-hairline/30 bg-espresso px-5 font-label text-label-md text-on-espresso transition-colors duration-state-change hover:border-gold-hairline/55">
            Cancel
        </a>
    </div>
</form>
