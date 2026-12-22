@php
    $user = auth()->user();
    $isSuper = $user->isSuperAdmin();
@endphp

<div class="flex min-h-0 flex-1 flex-col">
    <div class="flex items-center justify-between gap-3 border-b border-gold-hairline/20 px-6 pb-6 pt-7">
        <div class="flex items-center gap-3">
            @if ($siteLogoUrl)
                <span class="flex flex-col gap-1.5">
                    <span class="inline-flex items-center rounded-2xl border border-gold-hairline/35 bg-surface px-2.5 py-2">
                        <img src="{{ $siteLogoUrl }}" alt="{{ $siteName }}" class="h-8 w-auto max-w-[140px] object-contain">
                    </span>
                    <span class="font-devanagari-sans text-body-sm text-marigold-gold/90">स्वागतम् · {{ $isSuper ? 'Console' : 'Venue Desk' }}</span>
                </span>
            @else
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-2xl border border-gold-hairline/35 bg-primary">
                    <x-icon name="sparkles" class="h-5 w-5 text-marigold-gold" />
                </span>
                <span class="flex flex-col leading-tight">
                    <span class="font-headline text-title-lg tracking-tight text-on-espresso">{{ $siteName }}</span>
                    <span class="font-devanagari-sans text-body-sm text-marigold-gold/90">स्वागतम् · {{ $isSuper ? 'Console' : 'Venue Desk' }}</span>
                </span>
            @endif
        </div>

        @if (! empty($closeButton))
            <button
                type="button"
                @click="sidebarOpen = false"
                class="inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl border border-gold-hairline/25 text-on-espresso-muted transition-colors duration-state-change hover:border-gold-hairline/55 hover:text-on-espresso"
            >
                <span class="sr-only">Close navigation</span>
                <x-icon name="close" class="h-5 w-5" />
            </button>
        @endif
    </div>

    <div class="flex-1 overflow-y-auto px-4 py-6">
        @include('admin._nav')
    </div>
</div>

<div class="flex flex-col gap-3 border-t border-gold-hairline/20 p-4">
    <a
        href="{{ route('profile.edit') }}"
        class="flex items-center gap-3 rounded-2xl border border-gold-hairline/25 bg-espresso-panel p-3.5 transition-colors duration-state-change hover:border-gold-hairline/50"
    >
        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full border border-gold-hairline/40 bg-primary font-headline text-title-md text-marigold-gold">
            {{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($user->name, 0, 1)) }}
        </span>
        <span class="flex min-w-0 flex-col">
            <span class="truncate font-title text-title-md leading-snug text-on-espresso">{{ $user->name }}</span>
            <span class="font-eyebrow text-eyebrow uppercase text-marigold-gold">{{ $user->role->label() }}</span>
        </span>
    </a>

    <form method="POST" action="{{ route('logout') }}">
        @csrf
        <button
            type="submit"
            class="flex min-h-11 w-full items-center justify-between gap-3 rounded-2xl border border-gold-hairline/25 px-3.5 font-label text-label-md text-on-espresso-muted transition-colors duration-state-change hover:border-gold-hairline/50 hover:text-on-espresso"
        >
            <span class="flex items-center gap-2.5">
                <x-icon name="logout" class="h-4 w-4 text-marigold-gold" />
                <span>Log out</span>
            </span>
            <x-icon name="chevron-right" class="h-4 w-4 text-on-espresso-muted" />
        </button>
    </form>

    <a
        href="{{ route('home') }}"
        class="flex min-h-11 items-center justify-between gap-3 rounded-2xl border border-gold-hairline/25 px-3.5 font-label text-label-md text-on-espresso-muted transition-colors duration-state-change hover:border-gold-hairline/50 hover:text-on-espresso"
    >
        <span>View public site</span>
        <x-icon name="arrow-up-right" class="h-4 w-4 text-marigold-gold" />
    </a>
</div>
