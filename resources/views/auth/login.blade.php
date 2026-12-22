<x-guest-layout
    title="Admin sign in"
    eyebrow="Sign in"
    heading="Welcome back."
    subheading="Use your admin account to continue."
>
    <div class="flex flex-col gap-4">
        @if (session('status'))
            <div class="flex items-start gap-2.5 rounded-2xl border border-himalayan-pine/60 bg-himalayan-pine/25 px-4 py-3 font-body text-body-sm text-pine-tint" role="status">
                <x-icon name="check-circle" class="mt-0.5 h-4 w-4 shrink-0" />
                <span>{{ session('status') }}</span>
            </div>
        @endif

        <form method="POST" action="{{ route('login') }}" class="flex flex-col gap-4">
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

            <div class="flex flex-col gap-1.5" x-data="{ visible: false }">
                <label for="password" class="font-label text-label-md text-on-espresso">Password</label>
                <div class="relative">
                    <input
                        id="password"
                        name="password"
                        type="password"
                        x-bind:type="visible ? 'text' : 'password'"
                        placeholder="Enter your password"
                        required
                        autocomplete="current-password"
                        @class([
                            'min-h-12 w-full rounded-md border bg-espresso py-2 pl-4 pr-11 text-body-md text-on-espresso placeholder:text-on-espresso-muted/70 focus:ring-2 focus:outline-none',
                            'border-terracotta focus:border-terracotta focus:ring-terracotta/35' => $errors->has('password'),
                            'border-outline-variant focus:border-marigold-gold focus:ring-marigold-gold/35' => ! $errors->has('password'),
                        ])
                        @error('password') aria-invalid="true" aria-describedby="password-error" @enderror
                    >
                    <button
                        type="button"
                        x-on:click="visible = ! visible"
                        x-bind:aria-label="visible ? 'Hide password' : 'Show password'"
                        aria-label="Show password"
                        class="absolute right-1.5 top-1/2 flex h-9 w-9 -translate-y-1/2 items-center justify-center rounded-md text-on-espresso-muted hover:text-on-espresso focus:outline-none focus:ring-2 focus:ring-marigold-gold/40"
                    >
                        <x-icon name="eye" class="h-5 w-5" x-show="! visible" />
                        <x-icon name="eye-off" class="h-5 w-5" x-show="visible" x-cloak />
                    </button>
                </div>
                @error('password')
                    <span id="password-error" role="alert" class="flex items-center gap-1.5 pt-0.5 font-body text-body-sm text-terracotta">
                        <x-icon name="alert-circle" class="h-4 w-4 shrink-0" />
                        <span>{{ $message }}</span>
                    </span>
                @enderror
            </div>

            <div class="flex items-center justify-between gap-3 pt-0.5">
                <label for="remember_me" class="inline-flex min-h-[44px] cursor-pointer select-none items-center gap-2.5">
                    <input
                        id="remember_me"
                        type="checkbox"
                        name="remember"
                        class="h-4 w-4 rounded border-gold-hairline/40 bg-espresso text-marigold-gold focus:ring-marigold-gold/35"
                    >
                    <span class="font-body text-body-sm text-on-espresso-muted">Remember me</span>
                </label>

                @if (Route::has('password.request'))
                    <a href="{{ route('password.request') }}" class="inline-flex min-h-[44px] items-center font-label text-label-md text-terracotta hover:underline">
                        Forgot password?
                    </a>
                @endif
            </div>

            <button
                type="submit"
                class="mt-1 inline-flex min-h-12 w-full items-center justify-center rounded-full bg-marigold-gold font-label text-label-lg text-on-marigold-gold transition-all duration-state-change hover:brightness-105 focus:outline-none focus:ring-2 focus:ring-marigold-gold/50"
            >
                Sign in
            </button>
        </form>
    </div>
</x-guest-layout>
