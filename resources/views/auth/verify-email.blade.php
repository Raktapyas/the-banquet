<x-guest-layout
    title="Verify email"
    eyebrow="Email verification"
    heading="Verify your email."
    subheading="Before getting started, please verify your email address by clicking the link we just emailed you. If you did not receive the email, we will gladly send you another."
>
    <div class="flex flex-col gap-4">
        @if (session('status') == 'verification-link-sent')
            <div class="flex items-start gap-2.5 rounded-2xl border border-himalayan-pine/60 bg-himalayan-pine/25 px-4 py-3 font-body text-body-sm text-pine-tint" role="status">
                <x-icon name="check-circle" class="mt-0.5 h-4 w-4 shrink-0" />
                <span>A new verification link has been sent to the email address you provided during registration.</span>
            </div>
        @endif

        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <form method="POST" action="{{ route('verification.send') }}">
                @csrf

                <button
                    type="submit"
                    class="inline-flex min-h-12 w-full items-center justify-center rounded-full bg-marigold-gold px-6 font-label text-label-lg text-on-marigold-gold transition-all duration-state-change hover:brightness-105 focus:outline-none focus:ring-2 focus:ring-marigold-gold/50 sm:w-auto"
                >
                    Resend Verification Email
                </button>
            </form>

            <form method="POST" action="{{ route('logout') }}">
                @csrf

                <button
                    type="submit"
                    class="inline-flex min-h-11 w-full items-center justify-center rounded-full border border-gold-hairline/35 px-5 font-label text-label-md text-on-espresso transition-colors duration-state-change hover:border-marigold-gold focus:outline-none focus:ring-2 focus:ring-marigold-gold/50 sm:w-auto"
                >
                    Log Out
                </button>
            </form>
        </div>
    </div>
</x-guest-layout>
