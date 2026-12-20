@extends('layouts.admin')

@section('title', 'Edit '.$banquet->name)

@section('content')
    <div class="space-y-6">
        <div>
            <a href="{{ route('admin.banquets.index') }}" class="inline-flex min-h-9 items-center gap-1.5 text-sm font-semibold text-brand-700">
                ← Back to venues
            </a>
            <div class="mt-2 flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                <div>
                    <div class="flex flex-wrap items-center gap-2">
                        <h1 class="font-display text-3xl font-semibold tracking-tight text-stone-900">{{ $banquet->name }}</h1>
                        <x-admin.status-badge :status="$banquet->status" />
                    </div>
                    <div class="mt-2 flex flex-wrap items-center gap-2 text-sm text-stone-600">
                        <x-district-badge :district="$banquet->district" />
                        <span>{{ $banquet->area ? $banquet->area.', ' : '' }}{{ $banquet->district->label() }}</span>
                    </div>
                </div>

                <div class="flex flex-wrap gap-2">
                    @if ($banquet->isApproved())
                        <a href="{{ route('banquets.show', $banquet) }}" class="inline-flex min-h-11 items-center gap-1.5 rounded-lg bg-white px-4 text-sm font-semibold text-brand-700 ring-1 ring-stone-300 hover:bg-stone-50">
                            View public page
                            <x-icon name="arrow-up-right" class="h-4 w-4" />
                        </a>
                    @endif

                    @can('approve', $banquet)
                        @if ($banquet->status !== App\Enums\BanquetStatus::Approved)
                            <form method="POST" action="{{ route('admin.banquets.approve', $banquet) }}">
                                @csrf
                                <button type="submit" class="inline-flex min-h-11 items-center rounded-lg bg-emerald-600 px-4 text-sm font-semibold text-white hover:bg-emerald-700">
                                    Approve venue
                                </button>
                            </form>
                        @endif
                    @endcan

                    @can('reject', $banquet)
                        @if ($banquet->status !== App\Enums\BanquetStatus::Rejected)
                            <form method="POST" action="{{ route('admin.banquets.reject', $banquet) }}">
                                @csrf
                                <button type="submit" class="inline-flex min-h-11 items-center rounded-lg bg-white px-4 text-sm font-semibold text-rose-700 ring-1 ring-rose-200 hover:bg-rose-50">
                                    Reject venue
                                </button>
                            </form>
                        @endif
                    @endcan
                </div>
            </div>

            @if (auth()->user()->isBanquetAdmin())
                <p class="mt-3 rounded-xl bg-amber-50 px-4 py-3 text-sm text-amber-800 ring-1 ring-amber-200">
                    Changes save immediately. Public visibility is controlled by a super admin's approval.
                </p>
            @endif
        </div>

        @include('admin.banquets._form', ['banquet' => $banquet, 'districts' => $districts])

        @can('delete', $banquet)
            <div class="rounded-2xl border border-rose-200 bg-rose-50 p-5 sm:p-6">
                <h2 class="font-display text-xl font-semibold text-rose-900">Delete venue</h2>
                <p class="mt-1 text-sm text-rose-800">Soft-deletes the venue so it is removed from public listings and admin management.</p>
                <form method="POST" action="{{ route('admin.banquets.destroy', $banquet) }}" class="mt-4" onsubmit="return confirm('Delete this venue?');">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="inline-flex min-h-11 items-center rounded-lg bg-rose-700 px-4 text-sm font-semibold text-white hover:bg-rose-800">
                        Delete venue
                    </button>
                </form>
            </div>
        @endcan
    </div>
@endsection
