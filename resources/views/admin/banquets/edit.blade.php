@extends('layouts.admin')

@section('title', 'Edit '.$banquet->name)

@section('content')
    <div class="flex flex-col gap-6">
        <div class="flex flex-col gap-4">
            <a href="{{ route('admin.banquets.index') }}" class="inline-flex min-h-9 items-center gap-1.5 self-start font-label text-label-md text-marigold-gold hover:underline">
                ← Back to venues
            </a>
            <div class="flex flex-col justify-between gap-4 border-b border-gold-hairline/25 pb-6 md:flex-row md:items-end">
                <div class="flex flex-col gap-2">
                    <div class="flex flex-wrap items-center gap-2">
                        <h1 class="font-headline text-headline-lg-mobile text-on-espresso md:text-headline-lg">{{ $banquet->name }}</h1>
                        <x-admin.status-badge :status="$banquet->status" />
                    </div>
                    <div class="flex flex-wrap items-center gap-2 font-body text-body-sm text-on-espresso-muted">
                        <x-admin.district-badge :district="$banquet->district" />
                        <span>{{ $banquet->area ? $banquet->area.', ' : '' }}{{ $banquet->district->label() }}</span>
                    </div>
                </div>

                <div class="flex flex-wrap gap-2.5">
                    @if ($banquet->isApproved())
                        <a href="{{ route('banquets.show', $banquet) }}" class="inline-flex min-h-11 items-center gap-1.5 rounded-full border border-gold-hairline/30 bg-espresso px-4 font-label text-label-md text-on-espresso transition-colors duration-state-change hover:border-gold-hairline/55">
                            View public page
                            <x-icon name="arrow-up-right" class="h-4 w-4 text-marigold-gold" />
                        </a>
                    @endif

                    @can('approve', $banquet)
                        @if ($banquet->status !== App\Enums\BanquetStatus::Approved)
                            <form method="POST" action="{{ route('admin.banquets.approve', $banquet) }}">
                                @csrf
                                <button type="submit" class="inline-flex min-h-11 items-center rounded-full bg-marigold-gold px-5 font-label text-label-md text-on-marigold-gold transition-transform duration-state-change hover:-translate-y-0.5 hover:brightness-105">
                                    Approve venue
                                </button>
                            </form>
                        @endif
                    @endcan

                    @can('reject', $banquet)
                        @if ($banquet->status !== App\Enums\BanquetStatus::Rejected)
                            <form method="POST" action="{{ route('admin.banquets.reject', $banquet) }}">
                                @csrf
                                <button type="submit" class="inline-flex min-h-11 items-center rounded-full border border-terracotta/45 bg-espresso px-4 font-label text-label-md text-terracotta transition-colors duration-state-change hover:bg-terracotta/10">
                                    Reject venue
                                </button>
                            </form>
                        @endif
                    @endcan
                </div>
            </div>

            @if (auth()->user()->isBanquetAdmin())
                <p class="rounded-2xl border border-marigold-gold/35 bg-primary/25 px-4 py-3 font-body text-body-sm text-on-espresso-muted">
                    Changes save immediately. Public visibility is controlled by The Banquet team's approval.
                </p>
            @endif
        </div>

        @include('admin.banquets._form', ['banquet' => $banquet, 'districts' => $districts])

        @can('delete', $banquet)
            <div class="rounded-3xl border border-terracotta/35 bg-terracotta/5 p-5 sm:p-6">
                <span class="font-eyebrow text-eyebrow uppercase text-terracotta">Danger zone</span>
                <h2 class="mt-1 font-headline text-headline-sm text-on-espresso">Delete venue</h2>
                <p class="mt-1 font-body text-body-sm text-on-espresso-muted">Soft-deletes the venue so it is removed from public listings and admin management.</p>
                <form method="POST" action="{{ route('admin.banquets.destroy', $banquet) }}" class="mt-4" onsubmit="return confirm('Delete this venue?');">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="inline-flex min-h-11 items-center rounded-full border border-terracotta/60 bg-terracotta/15 px-5 font-label text-label-md text-terracotta transition-colors duration-state-change hover:bg-terracotta/25">
                        Delete venue
                    </button>
                </form>
            </div>
        @endcan
    </div>
@endsection
