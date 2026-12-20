@php
    $editing = $admin->exists;
@endphp

<form method="POST" action="{{ $editing ? route('admin.admins.update', $admin) : route('admin.admins.store') }}" class="space-y-6">
    @csrf
    @if ($editing)
        @method('PUT')
    @endif

    <div class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-stone-200 sm:p-6">
        <h2 class="font-display text-xl font-semibold text-stone-900">Account details</h2>

        <div class="mt-5 grid gap-5 sm:grid-cols-2">
            <div>
                <label for="name" class="block text-sm font-medium text-stone-700">Name <span class="text-rose-600">*</span></label>
                <input id="name" name="name" type="text" required value="{{ old('name', $admin->name) }}" class="mt-1.5 block min-h-11 w-full rounded-lg border-stone-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                <x-input-error :messages="$errors->get('name')" class="mt-1" />
            </div>

            <div>
                <label for="email" class="block text-sm font-medium text-stone-700">Email <span class="text-rose-600">*</span></label>
                <input id="email" name="email" type="email" required value="{{ old('email', $admin->email) }}" class="mt-1.5 block min-h-11 w-full rounded-lg border-stone-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                <x-input-error :messages="$errors->get('email')" class="mt-1" />
            </div>

            <div>
                <label for="password" class="block text-sm font-medium text-stone-700">
                    Password @unless ($editing)<span class="text-rose-600">*</span>@endunless
                </label>
                <input id="password" name="password" type="password" @required(! $editing) autocomplete="new-password" class="mt-1.5 block min-h-11 w-full rounded-lg border-stone-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                <p class="mt-1 text-xs text-stone-500">
                    {{ $editing ? 'Leave blank to keep the current password.' : 'At least 8 characters.' }}
                </p>
                <x-input-error :messages="$errors->get('password')" class="mt-1" />
            </div>

            <div>
                <label for="password_confirmation" class="block text-sm font-medium text-stone-700">Confirm password @unless ($editing)<span class="text-rose-600">*</span>@endunless</label>
                <input id="password_confirmation" name="password_confirmation" type="password" @required(! $editing) autocomplete="new-password" class="mt-1.5 block min-h-11 w-full rounded-lg border-stone-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
            </div>

            <div class="sm:col-span-2">
                <label for="banquet_id" class="block text-sm font-medium text-stone-700">Assigned venue <span class="text-rose-600">*</span></label>
                <select id="banquet_id" name="banquet_id" required class="mt-1.5 block min-h-11 w-full rounded-lg border-stone-300 bg-white text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                    <option value="">Select a venue</option>
                    @foreach ($banquets as $banquetOption)
                        <option value="{{ $banquetOption->getKey() }}" @selected((int) old('banquet_id', $admin->banquet_id) === $banquetOption->getKey())>
                            {{ $banquetOption->name }} · {{ $banquetOption->district->label() }}
                        </option>
                    @endforeach
                </select>
                <p class="mt-1 text-xs text-stone-500">Only venues without an assigned banquet admin are listed.</p>
                <x-input-error :messages="$errors->get('banquet_id')" class="mt-1" />
            </div>
        </div>
    </div>

    <div class="flex flex-wrap items-center gap-3">
        <button type="submit" class="inline-flex min-h-11 items-center justify-center rounded-lg bg-brand-700 px-5 text-sm font-semibold text-white hover:bg-brand-800">
            {{ $editing ? 'Save changes' : 'Create account' }}
        </button>
        <a href="{{ route('admin.admins.index') }}" class="inline-flex min-h-11 items-center justify-center rounded-lg bg-white px-5 text-sm font-semibold text-stone-700 ring-1 ring-stone-300 hover:bg-stone-50">
            Cancel
        </a>
    </div>
</form>
