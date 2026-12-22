<x-guest-layout
    title="Reset password"
    eyebrow="New password"
    heading="Reset your password."
    subheading="Choose a strong new password for your admin account."
>
    <form method="POST" action="{{ route('password.store') }}" class="flex flex-col gap-4">
        @csrf

        <input type="hidden" name="token" value="{{ $request->route('token') }}">

        <div class="flex flex-col gap-1.5">
            <label for="email" class="font-label text-label-md text-on-espresso">Email address</label>
            <input
                id="email"
                name="email"
                type="email"
                value="{{ old('email', $request->email) }}"
                required
                autofocus
                autocomplete="username"
                @class([
                    'min-h-12 w-full rounded-md border bg-espresso px-4 text-body-md text-on-espresso placeholder:text-on-espresso-muted/70 focus:ring-2 focus:outline-none',
                    'border-terracotta focus:border-terracotta focus:ring-terracotta/35' => $errors->has('email'),
                    'border-outline-variant focus:border-marigold-gold focus:ring-marigold-gold/35' => ! $errors->has('email'),
                ])
                @error('email') aria-invalid="true" aria-describedby="email-error" @enderror
            >
            @error('email')
                <span id="email-error" role="alert" class="flex items-center gap-1.5 pt-0.5 font-body text-body-sm text-terracotta">
                    <x-icon name="alert-circle" class="h-4 w-4 shrink-0" />
                    <span>{{ $message }}</span>
                </span>
            @enderror
        </div>

        <div class="flex flex-col gap-1.5">
            <label for="password" class="font-label text-label-md text-on-espresso">Password</label>
            <input
                id="password"
                name="password"
                type="password"
                placeholder="New password"
                required
                autocomplete="new-password"
                @class([
                    'min-h-12 w-full rounded-md border bg-espresso px-4 text-body-md text-on-espresso placeholder:text-on-espresso-muted/70 focus:ring-2 focus:outline-none',
                    'border-terracotta focus:border-terracotta focus:ring-terracotta/35' => $errors->has('password'),
                    'border-outline-variant focus:border-marigold-gold focus:ring-marigold-gold/35' => ! $errors->has('password'),
                ])
                @error('password') aria-invalid="true" aria-describedby="password-error" @enderror
            >
            @error('password')
                <span id="password-error" role="alert" class="flex items-center gap-1.5 pt-0.5 font-body text-body-sm text-terracotta">
                    <x-icon name="alert-circle" class="h-4 w-4 shrink-0" />
                    <span>{{ $message }}</span>
                </span>
            @enderror
        </div>

        <div class="flex flex-col gap-1.5">
            <label for="password_confirmation" class="font-label text-label-md text-on-espresso">Confirm password</label>
            <input
                id="password_confirmation"
                name="password_confirmation"
                type="password"
                placeholder="Repeat new password"
                required
                autocomplete="new-password"
                @class([
                    'min-h-12 w-full rounded-md border bg-espresso px-4 text-body-md text-on-espresso placeholder:text-on-espresso-muted/70 focus:ring-2 focus:outline-none',
                    'border-terracotta focus:border-terracotta focus:ring-terracotta/35' => $errors->has('password_confirmation'),
                    'border-outline-variant focus:border-marigold-gold focus:ring-marigold-gold/35' => ! $errors->has('password_confirmation'),
                ])
                @error('password_confirmation') aria-invalid="true" aria-describedby="password-confirmation-error" @enderror
            >
            @error('password_confirmation')
                <span id="password-confirmation-error" role="alert" class="flex items-center gap-1.5 pt-0.5 font-body text-body-sm text-terracotta">
                    <x-icon name="alert-circle" class="h-4 w-4 shrink-0" />
                    <span>{{ $message }}</span>
                </span>
            @enderror
        </div>

        <button
            type="submit"
            class="mt-1 inline-flex min-h-12 w-full items-center justify-center rounded-full bg-marigold-gold font-label text-label-lg text-on-marigold-gold transition-all duration-state-change hover:brightness-105 focus:outline-none focus:ring-2 focus:ring-marigold-gold/50"
        >
            Reset Password
        </button>
    </form>
</x-guest-layout>
