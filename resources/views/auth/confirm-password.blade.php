<x-guest-layout
    title="Confirm password"
    eyebrow="Secure area"
    heading="Confirm your password."
    subheading="This is a secure area of the application. Please confirm your password before continuing."
>
    <form method="POST" action="{{ route('password.confirm') }}" class="flex flex-col gap-4">
        @csrf

        <div class="flex flex-col gap-1.5">
            <label for="password" class="font-label text-label-md text-on-espresso">Password</label>
            <input
                id="password"
                name="password"
                type="password"
                placeholder="Enter your password"
                required
                autocomplete="current-password"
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

        <button
            type="submit"
            class="mt-1 inline-flex min-h-12 w-full items-center justify-center rounded-full bg-marigold-gold font-label text-label-lg text-on-marigold-gold transition-all duration-state-change hover:brightness-105 focus:outline-none focus:ring-2 focus:ring-marigold-gold/50"
        >
            Confirm
        </button>
    </form>
</x-guest-layout>
