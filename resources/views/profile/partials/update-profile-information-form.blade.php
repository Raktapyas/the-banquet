@php
    $labelClass = 'font-label text-label-md text-on-espresso';
    $inputClass = 'min-h-12 w-full rounded-md border bg-espresso px-4 text-body-md text-on-espresso placeholder:text-on-espresso-muted/70 focus:ring-2 focus:outline-none';
    $errorClass = 'flex items-center gap-1.5 pt-0.5 font-body text-body-sm text-terracotta';
@endphp

<section class="flex flex-col gap-5 rounded-3xl border border-gold-hairline/25 bg-espresso-panel p-6 ledger-shadow lg:p-7">
    <div class="flex flex-col gap-1 border-b border-gold-hairline/20 pb-3">
        <h2 class="font-headline text-headline-sm text-on-espresso">Profile information</h2>
    </div>

    <form id="send-verification" method="post" action="{{ route('verification.send') }}">
        @csrf
    </form>

    <form method="post" action="{{ route('profile.update') }}" class="flex flex-col gap-4">
        @csrf
        @method('patch')

        <div class="flex flex-col gap-1.5">
            <label for="name" class="{{ $labelClass }}">Full name</label>
            <input
                id="name"
                name="name"
                type="text"
                value="{{ old('name', $user->name) }}"
                placeholder="Enter your full name"
                required
                autofocus
                autocomplete="name"
                @class([
                    $inputClass,
                    'border-terracotta focus:border-terracotta focus:ring-terracotta/35' => $errors->has('name'),
                    'border-gold-hairline/40 focus:border-marigold-gold focus:ring-marigold-gold/40' => ! $errors->has('name'),
                ])
                @error('name') aria-invalid="true" aria-describedby="name-error" @enderror
            >
            @error('name')
                <span id="name-error" role="alert" class="{{ $errorClass }}">
                    <x-icon name="alert-circle" class="h-4 w-4 shrink-0" />
                    <span>{{ $message }}</span>
                </span>
            @enderror
        </div>

        <div class="flex flex-col gap-1.5">
            <label for="email" class="{{ $labelClass }}">Email address</label>
            <input
                id="email"
                name="email"
                type="email"
                value="{{ old('email', $user->email) }}"
                placeholder="admin@thebanquet.com.np"
                required
                autocomplete="username"
                @class([
                    $inputClass,
                    'border-terracotta focus:border-terracotta focus:ring-terracotta/35' => $errors->has('email'),
                    'border-gold-hairline/40 focus:border-marigold-gold focus:ring-marigold-gold/40' => ! $errors->has('email'),
                ])
                @error('email') aria-invalid="true" aria-describedby="email-error" @enderror
            >
            @error('email')
                <span id="email-error" role="alert" class="{{ $errorClass }}">
                    <x-icon name="alert-circle" class="h-4 w-4 shrink-0" />
                    <span>{{ $message }}</span>
                </span>
            @enderror
        </div>

        @if ($user->email_verified_at)
            <div class="flex items-center gap-2.5 rounded-lg border border-gold-hairline/25 bg-espresso-deep px-4 py-3">
                <x-icon name="shield-check" class="h-5 w-5 shrink-0 text-marigold-gold" />
                <span class="font-body text-body-sm text-on-espresso-muted">
                    Email verified · Updating your address sends a fresh verification link.
                </span>
            </div>
        @else
            <div class="flex flex-col gap-2 rounded-lg border border-gold-hairline/25 bg-espresso-deep px-4 py-3">
                <div class="flex items-center gap-2.5">
                    <x-icon name="mail" class="h-5 w-5 shrink-0 text-marigold-gold" />
                    <span class="font-body text-body-sm text-on-espresso-muted">Your email address is unverified.</span>
                </div>

                <button
                    form="send-verification"
                    type="submit"
                    class="self-start font-label text-label-md text-terracotta hover:underline focus:outline-none focus:ring-2 focus:ring-terracotta/45"
                >
                    Click here to re-send the verification email.
                </button>

                @if (session('status') === 'verification-link-sent')
                    <p class="font-body text-body-sm text-pine-tint">A new verification link has been sent to your email address.</p>
                @endif
            </div>
        @endif

        <div class="flex items-center justify-end gap-4 pt-1">
            @if (session('status') === 'profile-updated')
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
                Save changes
            </button>
        </div>
    </form>
</section>
