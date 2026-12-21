@extends('layouts.admin')

@section('title', 'Venues')

@section('content')
    <div class="flex flex-col gap-6">
        <div class="flex flex-col justify-between gap-4 border-b border-gold-hairline/25 pb-6 md:flex-row md:items-end">
            <div class="flex flex-col gap-2">
                <span class="font-eyebrow text-eyebrow uppercase text-marigold-gold">Directory</span>
                <h1 class="font-headline text-headline-lg-mobile text-on-espresso md:text-headline-lg">Venues</h1>
                <p class="max-w-prose font-body text-body-md text-on-espresso-muted">
                    @if (auth()->user()->isSuperAdmin())
                        Review, approve, and manage every banquet on the platform.
                    @else
                        Manage your venue's public listing details.
                    @endif
                </p>
            </div>

            @can('create', App\Models\Banquet::class)
                <a href="{{ route('admin.banquets.create') }}" class="inline-flex min-h-11 items-center justify-center gap-2 self-start rounded-full bg-marigold-gold px-5 font-label text-label-md text-on-marigold-gold transition-transform duration-state-change hover:-translate-y-0.5 hover:brightness-105 md:self-auto">
                    <x-icon name="plus" class="h-4 w-4" />
                    New venue
                </a>
            @endcan
        </div>

        <div class="flex flex-wrap gap-2" role="navigation" aria-label="Filter venues by status">
            <a
                href="{{ route('admin.banquets.index') }}"
                @class([
                    'inline-flex min-h-11 items-center rounded-full border px-4 font-label text-label-md transition-colors duration-state-change',
                    'border-marigold-gold bg-marigold-gold text-on-marigold-gold' => $status === null,
                    'border-gold-hairline/25 bg-espresso-panel text-on-espresso-muted hover:border-gold-hairline/55 hover:text-on-espresso' => $status !== null,
                ])
            >
                All
            </a>
            @foreach ($statuses as $option)
                <a
                    href="{{ route('admin.banquets.index', ['status' => $option->value]) }}"
                    @class([
                        'inline-flex min-h-11 items-center rounded-full border px-4 font-label text-label-md transition-colors duration-state-change',
                        'border-marigold-gold bg-marigold-gold text-on-marigold-gold' => $status === $option,
                        'border-gold-hairline/25 bg-espresso-panel text-on-espresso-muted hover:border-gold-hairline/55 hover:text-on-espresso' => $status !== $option,
                    ])
                >
                    {{ $option->label() }}
                </a>
            @endforeach
        </div>

        <div class="overflow-hidden rounded-3xl border border-gold-hairline/25 bg-espresso-panel ledger-shadow">
            @if ($banquets->isEmpty())
                <div class="flex flex-col items-center p-10 text-center">
                    <span class="inline-flex h-12 w-12 items-center justify-center rounded-full border border-gold-hairline/35 bg-espresso text-marigold-gold">
                        <x-icon name="building" class="h-6 w-6" />
                    </span>
                    <h2 class="mt-4 font-headline text-headline-sm text-on-espresso">No venues found</h2>
                    <p class="mx-auto mt-2 max-w-md font-body text-body-sm text-on-espresso-muted">
                        @if ($status)
                            No venues match this status filter.
                        @else
                            No venues have been created yet.
                        @endif
                    </p>
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="min-w-full border-collapse text-left">
                        <thead>
                            <tr class="border-b border-gold-hairline/20">
                                <th class="py-3.5 pl-6 pr-3 font-eyebrow text-eyebrow uppercase text-on-espresso-muted">Venue</th>
                                <th class="px-3 py-3.5 font-eyebrow text-eyebrow uppercase text-on-espresso-muted">District</th>
                                <th class="px-3 py-3.5 font-eyebrow text-eyebrow uppercase text-on-espresso-muted">Capacity</th>
                                <th class="px-3 py-3.5 font-eyebrow text-eyebrow uppercase text-on-espresso-muted">Status</th>
                                <th class="px-3 py-3.5 font-eyebrow text-eyebrow uppercase text-on-espresso-muted">Content</th>
                                <th class="py-3.5 pl-3 pr-6 text-right font-eyebrow text-eyebrow uppercase text-on-espresso-muted">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gold-hairline/15">
                            @foreach ($banquets as $banquet)
                                @php $cover = $banquet->coverImageUrl(); @endphp
                                <tr class="transition-colors duration-state-change hover:bg-espresso/50">
                                    <td class="py-4 pl-6 pr-3">
                                        <div class="flex items-center gap-3">
                                            @if ($cover)
                                                <img src="{{ $cover }}" alt="Photo of {{ $banquet->name }}" width="112" height="112" loading="lazy" decoding="async" class="h-14 w-14 shrink-0 rounded-2xl border border-gold-hairline/25 object-cover">
                                            @else
                                                <span class="flex h-14 w-14 shrink-0 items-center justify-center rounded-2xl border border-gold-hairline/25 bg-gradient-to-br from-primary via-brand-800 to-terracotta font-headline text-title-lg text-white/90">
                                                    {{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($banquet->name, 0, 1)) }}
                                                </span>
                                            @endif
                                            <div class="min-w-0">
                                                <a href="{{ route('admin.banquets.edit', $banquet) }}" class="font-title text-title-md text-on-espresso hover:text-marigold-gold">{{ $banquet->name }}</a>
                                                <p class="mt-0.5 truncate font-body text-body-sm text-on-espresso-muted">
                                                    {{ $banquet->area ? $banquet->area.' · ' : '' }}/{{ $banquet->slug }}
                                                </p>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="whitespace-nowrap px-3 py-4">
                                        <x-admin.district-badge :district="$banquet->district" />
                                    </td>
                                    <td class="whitespace-nowrap px-3 py-4 font-body text-body-sm tabular-nums text-on-espresso">{{ number_format($banquet->capacity) }} guests</td>
                                    <td class="px-3 py-4">
                                        <x-admin.status-badge :status="$banquet->status" />
                                    </td>
                                    <td class="whitespace-nowrap px-3 py-4 font-body text-body-sm tabular-nums text-on-espresso-muted">
                                        {{ $banquet->packages_count }} packages · {{ $banquet->gallery_images_count }} images
                                    </td>
                                    <td class="py-4 pl-3 pr-6">
                                        <div class="flex flex-wrap items-center justify-end gap-2">
                                            @if ($banquet->isApproved())
                                                <a href="{{ route('banquets.show', $banquet) }}" class="inline-flex min-h-9 items-center rounded-full px-3 font-label text-label-md text-on-espresso-muted transition-colors duration-state-change hover:text-on-espresso">
                                                    View
                                                </a>
                                            @endif
                                            <a href="{{ route('admin.banquets.edit', $banquet) }}" class="inline-flex min-h-9 items-center rounded-full border border-gold-hairline/25 px-3 font-label text-label-md text-on-espresso transition-colors duration-state-change hover:border-gold-hairline/55">
                                                Edit
                                            </a>
                                            @can('approve', $banquet)
                                                @if ($banquet->status !== App\Enums\BanquetStatus::Approved)
                                                    <form method="POST" action="{{ route('admin.banquets.approve', $banquet) }}">
                                                        @csrf
                                                        <button type="submit" class="inline-flex min-h-9 items-center rounded-full bg-marigold-gold px-3.5 font-label text-label-md text-on-marigold-gold transition-transform duration-state-change hover:-translate-y-0.5 hover:brightness-105">
                                                            Approve
                                                        </button>
                                                    </form>
                                                @endif
                                            @endcan
                                            @can('reject', $banquet)
                                                @if ($banquet->status !== App\Enums\BanquetStatus::Rejected)
                                                    <form method="POST" action="{{ route('admin.banquets.reject', $banquet) }}">
                                                        @csrf
                                                        <button type="submit" class="inline-flex min-h-9 items-center rounded-full border border-terracotta/45 px-3 font-label text-label-md text-terracotta transition-colors duration-state-change hover:bg-terracotta/10">
                                                            Reject
                                                        </button>
                                                    </form>
                                                @endif
                                            @endcan
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>

        <div>
            {{ $banquets->links('admin.partials.pagination') }}
        </div>
    </div>
@endsection
