@use('App\Enums\BanquetStatus')
@use('App\Enums\BookingStatus')
@use('App\Models\Banquet')
@use('App\Models\Booking')

@php
    $user = auth()->user();
    $isSuper = $user->isSuperAdmin();
    $myVenue = $isSuper ? null : $user->banquet;
    $pendingStatuses = [BookingStatus::PendingPayment, BookingStatus::PendingApproval];

    $pendingVenueCount = $isSuper
        ? Banquet::query()->where('status', BanquetStatus::Pending)->count()
        : 0;

    $pendingBookingCount = $isSuper
        ? Booking::query()->whereIn('status', $pendingStatuses)->count()
        : ($myVenue ? $myVenue->bookings()->whereIn('status', $pendingStatuses)->count() : 0);

    $venueCounts = $myVenue
        ? [
            'packages' => $myVenue->packages()->count(),
            'gallery' => $myVenue->galleryImages()->count(),
            'blocked' => $myVenue->blockedDates()->whereDate('date', '>=', today())->count(),
        ]
        : [];

    $itemClass = fn (bool $active): string => 'group flex min-h-11 items-center justify-between gap-3 rounded-2xl border px-3 font-label text-label-lg transition-colors duration-state-change '
        .($active
            ? 'border-gold-hairline/35 bg-primary/80 text-on-espresso'
            : 'border-transparent text-on-espresso-muted hover:bg-espresso-panel hover:text-on-espresso');

    $iconClass = fn (bool $active): string => 'h-5 w-5 shrink-0 '.($active ? 'text-marigold-gold' : 'text-on-espresso-muted group-hover:text-marigold-gold');
@endphp

<nav aria-label="Admin navigation" class="flex flex-col gap-7">
    <div class="flex flex-col gap-1.5">
        <span class="px-3 pb-1 font-eyebrow text-eyebrow uppercase text-on-espresso-muted/75">Manage</span>

        <a href="{{ route('dashboard') }}" @class([$itemClass(request()->routeIs('dashboard'))])>
            <span class="flex items-center gap-3">
                <x-icon name="dashboard" :class="$iconClass(request()->routeIs('dashboard'))" />
                <span>Overview</span>
            </span>
            @if (request()->routeIs('dashboard'))
                <span class="h-2 w-2 rounded-full bg-marigold-gold" aria-hidden="true"></span>
            @endif
        </a>

        @if ($isSuper)
            <a href="{{ route('admin.banquets.index') }}" @class([$itemClass(request()->routeIs('admin.banquets.*'))])>
                <span class="flex items-center gap-3">
                    <x-icon name="building" :class="$iconClass(request()->routeIs('admin.banquets.*'))" />
                    <span>Venues</span>
                </span>
                @if ($pendingVenueCount > 0)
                    <span class="font-label text-label-md tabular-nums text-marigold-gold">{{ number_format($pendingVenueCount) }}</span>
                @endif
            </a>
        @else
            <a href="{{ $myVenue ? route('admin.banquets.edit', $myVenue) : route('admin.banquets.index') }}" @class([$itemClass(request()->routeIs('admin.banquets.*'))])>
                <span class="flex items-center gap-3">
                    <x-icon name="building" :class="$iconClass(request()->routeIs('admin.banquets.*'))" />
                    <span>My venue</span>
                </span>
            </a>
        @endif

        <a href="{{ route('admin.packages.index') }}" @class([$itemClass(request()->routeIs('admin.packages.*'))])>
            <span class="flex items-center gap-3">
                <x-icon name="package" :class="$iconClass(request()->routeIs('admin.packages.*'))" />
                <span>Packages</span>
            </span>
            @if (! $isSuper && isset($venueCounts['packages']))
                <span class="font-label text-label-md tabular-nums text-on-espresso-muted">{{ number_format($venueCounts['packages']) }}</span>
            @endif
        </a>

        <a href="{{ route('admin.gallery.index') }}" @class([$itemClass(request()->routeIs('admin.gallery.*'))])>
            <span class="flex items-center gap-3">
                <x-icon name="photo" :class="$iconClass(request()->routeIs('admin.gallery.*'))" />
                <span>Gallery</span>
            </span>
            @if (! $isSuper && isset($venueCounts['gallery']))
                <span class="font-label text-label-md tabular-nums text-on-espresso-muted">{{ number_format($venueCounts['gallery']) }}</span>
            @endif
        </a>

        <a href="{{ route('admin.blocked-dates.index') }}" @class([$itemClass(request()->routeIs('admin.blocked-dates.*'))])>
            <span class="flex items-center gap-3">
                <x-icon name="calendar-x" :class="$iconClass(request()->routeIs('admin.blocked-dates.*'))" />
                <span>Blocked dates</span>
            </span>
            @if (! $isSuper && isset($venueCounts['blocked']))
                <span class="font-label text-label-md tabular-nums text-on-espresso-muted">{{ number_format($venueCounts['blocked']) }}</span>
            @endif
        </a>

        <a href="{{ route('admin.bookings.index') }}" @class([$itemClass(request()->routeIs('admin.bookings.*'))])>
            <span class="flex items-center gap-3">
                <x-icon name="calendar" :class="$iconClass(request()->routeIs('admin.bookings.*'))" />
                <span>Bookings</span>
            </span>
            @if ($pendingBookingCount > 0)
                <span class="font-label text-label-md tabular-nums text-on-espresso-muted">{{ number_format($pendingBookingCount) }}</span>
            @endif
        </a>

        <a href="{{ route('admin.payments.index') }}" @class([$itemClass(request()->routeIs('admin.payments.*'))])>
            <span class="flex items-center gap-3">
                <x-icon name="wallet" :class="$iconClass(request()->routeIs('admin.payments.*'))" />
                <span>Payments</span>
            </span>
        </a>
    </div>

    @if ($isSuper)
        <div class="mx-3 border-t border-gold-hairline/20" aria-hidden="true"></div>

        <div class="flex flex-col gap-1.5">
            <span class="px-3 pb-1 font-eyebrow text-eyebrow uppercase text-on-espresso-muted/75">Platform</span>

            <a href="{{ route('admin.settings.edit') }}" @class([$itemClass(request()->routeIs('admin.settings.*'))])>
                <span class="flex items-center gap-3">
                    <x-icon name="sliders" :class="$iconClass(request()->routeIs('admin.settings.*'))" />
                    <span>Site settings</span>
                </span>
            </a>

            <a href="{{ route('admin.admins.index') }}" @class([$itemClass(request()->routeIs('admin.admins.*'))])>
                <span class="flex items-center gap-3">
                    <x-icon name="shield-check" :class="$iconClass(request()->routeIs('admin.admins.*'))" />
                    <span>Admin accounts</span>
                </span>
            </a>
        </div>
    @endif
</nav>
