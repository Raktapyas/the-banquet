<x-guest-layout
    title="Forgot password"
    eyebrow="Password reset"
    heading="Forgot your password?"
    subheading="Enter your email address and we will send you a password reset link."
>
    <div class="flex flex-col gap-4">
        @if (session('status'))
            <div class="flex items-start gap-2.5 rounded-2xl border border-himalayan-pine/60 bg-himalayan-pine/25 px-4 py-3 font-body text-body-sm text-pine-tint" role="status">
                <x-icon name="check-circle" class="mt-0.5 h-4 w-4 shrink-0" />
                <span>{{ session('status') }}</span>
            </div>
        @endif

        <form method="POST" action="{{ route('password.email') }}" class="flex flex-col gap-4">
            @csrf

            <div class="flex flex-col gap-1.5">
                <label for="email" class="font-label text-label-md text-on-espresso">Email address</label>
                <input
                    id="email"
                    name="email"
                    type="email"
                    value="{{ old('email') }}"
                    placeholder="admin@thebanquet.com.np"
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

            <button
                type="submit"
                class="mt-1 inline-flex min-h-12 w-full items-center justify-center rounded-full bg-marigold-gold font-label text-label-lg text-on-marigold-gold transition-all duration-state-change hover:brightness-105 focus:outline-none focus:ring-2 focus:ring-marigold-gold/50"
            >
                Email Password Reset Link
            </button>
        </form>
    </div>
</x-guest-layout>
