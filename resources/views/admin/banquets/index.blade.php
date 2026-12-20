@extends('layouts.admin')

@section('title', 'Venues')

@section('content')
    <div class="space-y-6">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <h1 class="font-display text-3xl font-semibold tracking-tight text-stone-900">Venues</h1>
                <p class="mt-1 text-sm text-stone-600">
                    @if (auth()->user()->isSuperAdmin())
                        Review, approve, and manage every banquet on the platform.
                    @else
                        Manage your venue's public listing details.
                    @endif
                </p>
            </div>

            @can('create', App\Models\Banquet::class)
                <a href="{{ route('admin.banquets.create') }}" class="inline-flex min-h-11 items-center justify-center gap-2 rounded-lg bg-brand-700 px-4 text-sm font-semibold text-white hover:bg-brand-800">
                    <x-icon name="sparkles" class="h-4 w-4" />
                    New venue
                </a>
            @endcan
        </div>

        <div class="flex flex-wrap gap-2" role="navigation" aria-label="Filter venues by status">
            <a
                href="{{ route('admin.banquets.index') }}"
                @class([
                    'inline-flex min-h-11 items-center rounded-full px-4 text-sm font-semibold ring-1 transition',
                    'bg-brand-800 text-white ring-brand-800' => $status === null,
                    'bg-white text-stone-700 ring-stone-200 hover:bg-stone-50' => $status !== null,
                ])
            >
                All
            </a>
            @foreach ($statuses as $option)
                <a
                    href="{{ route('admin.banquets.index', ['status' => $option->value]) }}"
                    @class([
                        'inline-flex min-h-11 items-center rounded-full px-4 text-sm font-semibold ring-1 transition',
                        'bg-brand-800 text-white ring-brand-800' => $status === $option,
                        'bg-white text-stone-700 ring-stone-200 hover:bg-stone-50' => $status !== $option,
                    ])
                >
                    {{ $option->label() }}
                </a>
            @endforeach
        </div>

        <div class="overflow-hidden rounded-2xl bg-white shadow-sm ring-1 ring-stone-200">
            @if ($banquets->isEmpty())
                <div class="p-10 text-center">
                    <span class="mx-auto inline-flex h-12 w-12 items-center justify-center rounded-full bg-stone-100 text-stone-600">
                        <x-icon name="building" class="h-6 w-6" />
                    </span>
                    <h2 class="mt-4 font-display text-xl font-semibold text-stone-900">No venues found</h2>
                    <p class="mx-auto mt-2 max-w-md text-sm text-stone-600">
                        @if ($status)
                            No venues match this status filter.
                        @else
                            No venues have been created yet.
                        @endif
                    </p>
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-stone-200 text-left text-sm">
                        <thead class="bg-stone-50 text-xs uppercase tracking-wide text-stone-500">
                            <tr>
                                <th class="px-4 py-3 font-semibold">Venue</th>
                                <th class="px-4 py-3 font-semibold">District</th>
                                <th class="px-4 py-3 font-semibold">Capacity</th>
                                <th class="px-4 py-3 font-semibold">Status</th>
                                <th class="px-4 py-3 font-semibold">Content</th>
                                <th class="px-4 py-3 font-semibold text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-stone-100">
                            @foreach ($banquets as $banquet)
                                <tr>
                                    <td class="px-4 py-4">
                                        <a href="{{ route('admin.banquets.edit', $banquet) }}" class="font-semibold text-stone-900 hover:text-brand-700">{{ $banquet->name }}</a>
                                        <p class="mt-0.5 text-xs text-stone-500">
                                            {{ $banquet->area ? $banquet->area.' · ' : '' }}/{{ $banquet->slug }}
                                        </p>
                                    </td>
                                    <td class="px-4 py-4">
                                        <x-district-badge :district="$banquet->district" />
                                    </td>
                                    <td class="whitespace-nowrap px-4 py-4 text-stone-700">{{ number_format($banquet->capacity) }} guests</td>
                                    <td class="px-4 py-4">
                                        <x-admin.status-badge :status="$banquet->status" />
                                    </td>
                                    <td class="whitespace-nowrap px-4 py-4 text-xs text-stone-600">
                                        {{ $banquet->packages_count }} packages · {{ $banquet->gallery_images_count }} images
                                    </td>
                                    <td class="px-4 py-4">
                                        <div class="flex flex-wrap items-center justify-end gap-2">
                                            @if ($banquet->isApproved())
                                                <a href="{{ route('banquets.show', $banquet) }}" class="inline-flex min-h-9 items-center rounded-lg px-2.5 text-sm font-semibold text-stone-600 hover:bg-stone-100">
                                                    View
                                                </a>
                                            @endif
                                            <a href="{{ route('admin.banquets.edit', $banquet) }}" class="inline-flex min-h-9 items-center rounded-lg px-2.5 text-sm font-semibold text-brand-700 hover:bg-brand-50">
                                                Edit
                                            </a>
                                            @can('approve', $banquet)
                                                @if ($banquet->status !== App\Enums\BanquetStatus::Approved)
                                                    <form method="POST" action="{{ route('admin.banquets.approve', $banquet) }}">
                                                        @csrf
                                                        <button type="submit" class="inline-flex min-h-9 items-center rounded-lg bg-emerald-600 px-3 text-sm font-semibold text-white hover:bg-emerald-700">
                                                            Approve
                                                        </button>
                                                    </form>
                                                @endif
                                            @endcan
                                            @can('reject', $banquet)
                                                @if ($banquet->status !== App\Enums\BanquetStatus::Rejected)
                                                    <form method="POST" action="{{ route('admin.banquets.reject', $banquet) }}">
                                                        @csrf
                                                        <button type="submit" class="inline-flex min-h-9 items-center rounded-lg px-2.5 text-sm font-semibold text-rose-700 hover:bg-rose-50">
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
            {{ $banquets->links() }}
        </div>
    </div>
@endsection
