@php
    $deleteErrors = $errors->userDeletion;
    $deleteModalOpen = $deleteErrors->isNotEmpty();
@endphp

<section class="flex flex-col gap-4 rounded-3xl border border-terracotta/65 p-6 danger-zone-card lg:p-7">
    <div class="flex flex-col gap-1.5">
        <span class="font-eyebrow text-eyebrow uppercase text-terracotta">Danger zone</span>
        <h2 class="font-headline text-headline-sm text-on-espresso">Delete account</h2>
        <p class="font-body text-body-sm text-on-espresso-muted text-pretty">
            Once deleted, your admin profile and active console sessions are permanently removed and cannot be recovered.
        </p>
    </div>

    <div
        x-data="{ open: @js($deleteModalOpen) }"
        x-effect="document.body.classList.toggle('overflow-hidden', open)"
        @keydown.escape.window="open = false"
    >
        <button
            type="button"
            x-on:click="open = true; $nextTick(() => $refs.deletePassword?.focus())"
            class="inline-flex min-h-11 items-center justify-center self-start rounded-full border border-terracotta px-5 font-label text-label-md text-terracotta transition-colors duration-state-change hover:bg-terracotta hover:text-on-terracotta focus:outline-none focus:ring-2 focus:ring-terracotta/45"
        >
            Delete account
        </button>

        <div
            x-show="open"
            x-cloak
            role="dialog"
            aria-modal="true"
            aria-labelledby="delete-account-title"
            class="fixed inset-0 z-50 flex items-start justify-center overflow-y-auto bg-espresso-deep/80 px-4 py-16 backdrop-blur-sm sm:px-6 sm:pt-32"
            x-on:click.self="open = false"
        >
            <div
                x-show="open"
                x-transition:enter="ease-out duration-300"
                x-transition:enter-start="opacity-0 translate-y-4"
                x-transition:enter-end="opacity-100 translate-y-0"
                x-transition:leave="ease-in duration-200"
                x-transition:leave-start="opacity-100 translate-y-0"
                x-transition:leave-end="opacity-0 translate-y-4"
                class="flex w-full max-w-md flex-col gap-5 rounded-3xl border border-terracotta/45 bg-espresso-panel p-7 ledger-shadow lg:p-8"
            >
                <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-full border border-terracotta/45 bg-terracotta/15">
                    <x-icon name="alert-triangle" class="h-6 w-6 text-terracotta" />
                </div>

                <div class="flex flex-col gap-2">
                    <h2 id="delete-account-title" class="font-headline text-headline-sm text-on-espresso">Delete this account?</h2>
                    <p class="font-body text-body-sm text-on-espresso-muted text-pretty">
                        This action is permanent and cannot be undone. Once your account is deleted, all of its resources and data will be permanently deleted. Please enter your password to confirm.
                    </p>
                </div>

                <form method="post" action="{{ route('profile.destroy') }}" class="flex flex-col gap-5">
                    @csrf
                    @method('delete')

                    <div class="flex flex-col gap-1.5">
                        <label for="delete_account_password" class="font-label text-label-md text-on-espresso">Confirm your password</label>
                        <input
                            id="delete_account_password"
                            name="password"
                            type="password"
                            x-ref="deletePassword"
                            placeholder="Enter your password"
                            autocomplete="current-password"
                            @class([
                                'min-h-12 w-full rounded-md border bg-espresso px-4 text-body-md text-on-espresso placeholder:text-on-espresso-muted/70 focus:ring-2 focus:outline-none',
                                'border-terracotta focus:border-terracotta focus:ring-terracotta/35' => $deleteErrors->has('password'),
                                'border-gold-hairline/40 focus:border-marigold-gold focus:ring-marigold-gold/40' => ! $deleteErrors->has('password'),
                            ])
                            @if ($deleteErrors->has('password')) aria-invalid="true" aria-describedby="delete-password-error" @endif
                        >
                        @if ($deleteErrors->has('password'))
                            <span id="delete-password-error" role="alert" class="flex items-center gap-1.5 pt-0.5 font-body text-body-sm text-terracotta">
                                <x-icon name="alert-circle" class="h-4 w-4 shrink-0" />
                                <span>{{ $deleteErrors->first('password') }}</span>
                            </span>
                        @endif
                    </div>

                    <div class="flex items-center justify-end gap-3 pt-1">
                        <button
                            type="button"
                            x-on:click="open = false"
                            class="inline-flex min-h-11 items-center justify-center rounded-full border border-gold-hairline/35 px-5 font-label text-label-md text-on-espresso transition-colors duration-state-change hover:border-marigold-gold focus:outline-none focus:ring-2 focus:ring-marigold-gold/50"
                        >
                            Cancel
                        </button>
                        <button
                            type="submit"
                            class="inline-flex min-h-11 items-center justify-center rounded-full bg-terracotta px-6 font-label text-label-md text-on-terracotta transition-transform duration-state-change hover:-translate-y-0.5 hover:brightness-105 focus:outline-none focus:ring-2 focus:ring-terracotta/50"
                        >
                            Delete permanently
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</section>
