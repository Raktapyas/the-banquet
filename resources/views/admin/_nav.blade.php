@php
    $user = auth()->user();
    $linkClass = fn (bool $active): string => 'flex min-h-11 items-center gap-2.5 rounded-lg px-3 text-sm font-medium transition '
        .($active ? 'bg-brand-700 text-white shadow-sm' : 'text-stone-300 hover:bg-white/10 hover:text-white');
    $myVenue = $user->isBanquetAdmin() ? $user->banquet : null;
@endphp

<nav class="space-y-1" aria-label="Admin navigation">
    <a href="{{ route('dashboard') }}" class="{{ $linkClass(request()->routeIs('dashboard')) }}">
        <x-icon name="building" class="h-4 w-4 shrink-0" />
        Dashboard
    </a>

    @if ($user->isSuperAdmin())
        <a href="{{ route('admin.banquets.index') }}" class="{{ $linkClass(request()->routeIs('admin.banquets.*')) }}">
            <x-icon name="map-pin" class="h-4 w-4 shrink-0" />
            Venues
        </a>
    @else
        <a href="{{ $myVenue ? route('admin.banquets.edit', $myVenue) : route('admin.banquets.index') }}" class="{{ $linkClass(request()->routeIs('admin.banquets.*')) }}">
            <x-icon name="map-pin" class="h-4 w-4 shrink-0" />
            My venue
        </a>
    @endif

    <a href="{{ route('admin.packages.index') }}" class="{{ $linkClass(request()->routeIs('admin.packages.*')) }}">
        <x-icon name="sparkles" class="h-4 w-4 shrink-0" />
        Packages
    </a>

    <a href="{{ route('admin.gallery.index') }}" class="{{ $linkClass(request()->routeIs('admin.gallery.*')) }}">
        <x-icon name="check" class="h-4 w-4 shrink-0" />
        Gallery
    </a>

    <a href="{{ route('admin.blocked-dates.index') }}" class="{{ $linkClass(request()->routeIs('admin.blocked-dates.*')) }}">
        <x-icon name="calendar" class="h-4 w-4 shrink-0" />
        Blocked dates
    </a>

    <a href="{{ route('admin.bookings.index') }}" class="{{ $linkClass(request()->routeIs('admin.bookings.*')) }}">
        <x-icon name="clock" class="h-4 w-4 shrink-0" />
        Bookings
    </a>

    <a href="{{ route('admin.payments.index') }}" class="{{ $linkClass(request()->routeIs('admin.payments.*')) }}">
        <x-icon name="currency" class="h-4 w-4 shrink-0" />
        Payments
    </a>

    @if ($user->isSuperAdmin())
        <div class="!mt-6 border-t border-white/10 pt-4">
            <p class="px-3 text-[10px] font-semibold uppercase tracking-widest text-amber-300">Platform</p>
            <div class="mt-2 space-y-1">
                <a href="{{ route('admin.settings.edit') }}" class="{{ $linkClass(request()->routeIs('admin.settings.*')) }}">
                    <x-icon name="shield-check" class="h-4 w-4 shrink-0" />
                    Site settings
                </a>
                <a href="{{ route('admin.admins.index') }}" class="{{ $linkClass(request()->routeIs('admin.admins.*')) }}">
                    <x-icon name="users" class="h-4 w-4 shrink-0" />
                    Admin accounts
                </a>
            </div>
        </div>
    @endif
</nav>
