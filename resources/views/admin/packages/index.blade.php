@extends('layouts.admin')

@section('title', 'Packages')

@section('content')
    <div class="space-y-6">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <h1 class="font-display text-3xl font-semibold tracking-tight text-stone-900">Packages</h1>
                <p class="mt-1 text-sm text-stone-600">
                    Wedding, party, and corporate packages with per-plate pricing.
                </p>
            </div>

            <a href="{{ route('admin.packages.create') }}" class="inline-flex min-h-11 items-center justify-center gap-2 rounded-lg bg-brand-700 px-4 text-sm font-semibold text-white hover:bg-brand-800">
                <x-icon name="sparkles" class="h-4 w-4" />
                Add package
            </a>
        </div>

        <div class="overflow-hidden rounded-2xl bg-white shadow-sm ring-1 ring-stone-200">
            @if ($packages->isEmpty())
                <div class="p-10 text-center">
                    <span class="mx-auto inline-flex h-12 w-12 items-center justify-center rounded-full bg-stone-100 text-stone-600">
                        <x-icon name="sparkles" class="h-6 w-6" />
                    </span>
                    <h2 class="mt-4 font-display text-xl font-semibold text-stone-900">No packages yet</h2>
                    <p class="mx-auto mt-2 max-w-md text-sm text-stone-600">Add a wedding, party, or corporate package for your venue.</p>
                    <a href="{{ route('admin.packages.create') }}" class="mt-5 inline-flex min-h-11 items-center justify-center rounded-lg bg-brand-700 px-5 text-sm font-semibold text-white hover:bg-brand-800">
                        Add package
                    </a>
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-stone-200 text-left text-sm">
                        <thead class="bg-stone-50 text-xs uppercase tracking-wide text-stone-500">
                            <tr>
                                <th class="px-4 py-3 font-semibold">Package</th>
                                <th class="px-4 py-3 font-semibold">Venue</th>
                                <th class="px-4 py-3 font-semibold">Type</th>
                                <th class="px-4 py-3 font-semibold">Per plate</th>
                                <th class="px-4 py-3 font-semibold">Hall</th>
                                <th class="px-4 py-3 font-semibold">Status</th>
                                <th class="px-4 py-3 font-semibold text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-stone-100">
                            @foreach ($packages as $package)
                                <tr>
                                    <td class="px-4 py-4">
                                        <a href="{{ route('admin.packages.edit', $package) }}" class="font-semibold text-stone-900 hover:text-brand-700">{{ $package->name }}</a>
                                        <p class="mt-0.5 text-xs text-stone-500">/{{ $package->slug }} · order {{ $package->sort_order }}</p>
                                    </td>
                                    <td class="px-4 py-4 text-stone-700">{{ $package->banquet?->name }}</td>
                                    <td class="px-4 py-4">
                                        <span class="inline-flex items-center rounded-full bg-brand-50 px-2.5 py-1 text-xs font-semibold text-brand-800 ring-1 ring-inset ring-brand-200">
                                            {{ $package->type->label() }}
                                        </span>
                                    </td>
                                    <td class="whitespace-nowrap px-4 py-4 font-medium text-stone-900">NPR {{ number_format((float) $package->price_per_plate) }}</td>
                                    <td class="px-4 py-4 text-stone-700">{{ $package->includes_hall ? 'Included' : 'Separate' }}</td>
                                    <td class="px-4 py-4">
                                        @if ($package->is_active)
                                            <span class="inline-flex items-center rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-semibold text-emerald-700 ring-1 ring-inset ring-emerald-200">Active</span>
                                        @else
                                            <span class="inline-flex items-center rounded-full bg-stone-100 px-2.5 py-1 text-xs font-semibold text-stone-600 ring-1 ring-inset ring-stone-200">Hidden</span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-4">
                                        <div class="flex items-center justify-end gap-2">
                                            <a href="{{ route('admin.packages.edit', $package) }}" class="inline-flex min-h-9 items-center rounded-lg px-2.5 text-sm font-semibold text-brand-700 hover:bg-brand-50">
                                                Edit
                                            </a>
                                            <form method="POST" action="{{ route('admin.packages.destroy', $package) }}" onsubmit="return confirm('Delete this package?');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="inline-flex min-h-9 items-center rounded-lg px-2.5 text-sm font-semibold text-rose-700 hover:bg-rose-50">
                                                    Delete
                                                </button>
                                            </form>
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
            {{ $packages->links() }}
        </div>
    </div>
@endsection
