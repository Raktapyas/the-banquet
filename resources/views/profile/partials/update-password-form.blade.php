@php
    $labelClass = 'font-label text-label-md text-on-espresso';
    $inputClass = 'min-h-12 w-full rounded-md border bg-espresso px-4 text-body-md text-on-espresso placeholder:text-on-espresso-muted/70 focus:ring-2 focus:outline-none';
    $errorClass = 'flex items-center gap-1.5 pt-0.5 font-body text-body-sm text-terracotta';
    $passwordErrors = $errors->updatePassword;
@endphp

<section class="flex flex-col gap-5 rounded-3xl border border-gold-hairline/25 bg-espresso-panel p-6 ledger-shadow lg:p-7">
    <div class="flex flex-col gap-1 border-b border-gold-hairline/20 pb-3">
        <h2 class="font-headline text-headline-sm text-on-espresso">Password &amp; security</h2>
    </div>

    <form method="post" action="{{ route('password.update') }}" class="flex flex-col gap-4">
        @csrf
        @method('put')

        <div class="flex flex-col gap-1.5">
            <label for="update_password_current_password" class="{{ $labelClass }}">Current password</label>
            <input
                id="update_password_current_password"
                name="current_password"
                type="password"
                placeholder="Enter current password"
                autocomplete="current-password"
                @class([
                    $inputClass,
                    'border-terracotta focus:border-terracotta focus:ring-terracotta/35' => $passwordErrors->has('current_password'),
                    'border-gold-hairline/40 focus:border-marigold-gold focus:ring-marigold-gold/40' => ! $passwordErrors->has('current_password'),
                ])
                @if ($passwordErrors->has('current_password')) aria-invalid="true" aria-describedby="current-password-error" @endif
            >
            @if ($passwordErrors->has('current_password'))
                <span id="current-password-error" role="alert" class="{{ $errorClass }}">
                    <x-icon name="alert-circle" class="h-4 w-4 shrink-0" />
                    <span>{{ $passwordErrors->first('current_password') }}</span>
                </span>
            @endif
        </div>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <div class="flex flex-col gap-1.5">
                <label for="update_password_password" class="{{ $labelClass }}">New password</label>
                <input
                    id="update_password_password"
                    name="password"
                    type="password"
                    placeholder="Minimum 8 characters"
                    autocomplete="new-password"
                    @class([
                        $inputClass,
                        'border-terracotta focus:border-terracotta focus:ring-terracotta/35' => $passwordErrors->has('password'),
                        'border-gold-hairline/40 focus:border-marigold-gold focus:ring-marigold-gold/40' => ! $passwordErrors->has('password'),
                    ])
                    @if ($passwordErrors->has('password')) aria-invalid="true" aria-describedby="new-password-error" @endif
                >
                @if ($passwordErrors->has('password'))
                    <span id="new-password-error" role="alert" class="{{ $errorClass }}">
                        <x-icon name="alert-circle" class="h-4 w-4 shrink-0" />
                        <span>{{ $passwordErrors->first('password') }}</span>
                    </span>
                @endif
            </div>

            <div class="flex flex-col gap-1.5">
                <label for="update_password_password_confirmation" class="{{ $labelClass }}">Confirm new password</label>
                <input
                    id="update_password_password_confirmation"
                    name="password_confirmation"
                    type="password"
                    placeholder="Repeat new password"
                    autocomplete="new-password"
                    class="{{ $inputClass }} border-gold-hairline/40 focus:border-marigold-gold focus:ring-marigold-gold/40"
                >
            </div>
        </div>

        @if ($passwordErrors->has('password_confirmation'))
            <span role="alert" class="{{ $errorClass }}">
                <x-icon name="alert-circle" class="h-4 w-4 shrink-0" />
                <span>{{ $passwordErrors->first('password_confirmation') }}</span>
            </span>
        @endif

        <div class="flex items-center justify-end gap-4 pt-1">
            @if (session('status') === 'password-updated')
                <span
                    x-data="{ show: true }"
                    x-show="show"
                    x-transition
                    x-init="setTimeout(() => show = false, 3000)"
                    role="status"
                    class="inline-flex items-center gap-1.5 font-label text-label-md text-pine-tint"
                >
                    <x-icon name="check-circle" class="h-4 w-4" />
                    <span>Saved.</span>
                </span>
            @endif

            <button
                type="submit"
                class="inline-flex min-h-11 items-center justify-center rounded-full bg-marigold-gold px-6 font-label text-label-md text-on-marigold-gold transition-transform duration-state-change hover:-translate-y-0.5 hover:brightness-105 focus:outline-none focus:ring-2 focus:ring-marigold-gold/50"
            >
                Update password
            </button>
        </div>
    </form>
</section>
