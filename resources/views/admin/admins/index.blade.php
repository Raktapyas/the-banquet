@extends('layouts.admin')

@section('title', 'Admin accounts')

@section('content')
    <div class="space-y-6">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <h1 class="font-display text-3xl font-semibold tracking-tight text-stone-900">Admin accounts</h1>
                <p class="mt-1 text-sm text-stone-600">Each banquet admin owns exactly one venue.</p>
            </div>

            <a href="{{ route('admin.admins.create') }}" class="inline-flex min-h-11 items-center justify-center gap-2 rounded-lg bg-brand-700 px-4 text-sm font-semibold text-white hover:bg-brand-800">
                <x-icon name="users" class="h-4 w-4" />
                New banquet admin
            </a>
        </div>

        <section class="overflow-hidden rounded-2xl bg-white shadow-sm ring-1 ring-stone-200" aria-labelledby="banquet-admins-heading">
            <div class="border-b border-stone-100 p-5 sm:p-6">
                <h2 id="banquet-admins-heading" class="font-display text-xl font-semibold text-stone-900">Banquet admins</h2>
            </div>

            @if ($admins->isEmpty())
                <div class="p-10 text-center">
                    <span class="mx-auto inline-flex h-12 w-12 items-center justify-center rounded-full bg-stone-100 text-stone-600">
                        <x-icon name="users" class="h-6 w-6" />
                    </span>
                    <h3 class="mt-4 font-display text-lg font-semibold text-stone-900">No banquet admins yet</h3>
                    <p class="mx-auto mt-2 max-w-md text-sm text-stone-600">Create an account and link it to a venue so the owner can manage their listing.</p>
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-stone-200 text-left text-sm">
                        <thead class="bg-stone-50 text-xs uppercase tracking-wide text-stone-500">
                            <tr>
                                <th class="px-4 py-3 font-semibold">Admin</th>
                                <th class="px-4 py-3 font-semibold">Venue</th>
                                <th class="px-4 py-3 font-semibold">Verified</th>
                                <th class="px-4 py-3 font-semibold text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-stone-100">
                            @foreach ($admins as $admin)
                                <tr>
                                    <td class="px-4 py-4">
                                        <p class="font-semibold text-stone-900">{{ $admin->name }}</p>
                                        <p class="mt-0.5 break-all text-xs text-stone-500">{{ $admin->email }}</p>
                                    </td>
                                    <td class="px-4 py-4">
                                        @if ($admin->banquet)
                                            <a href="{{ route('admin.banquets.edit', $admin->banquet) }}" class="font-medium text-brand-700 hover:text-brand-800">{{ $admin->banquet->name }}</a>
                                        @else
                                            <span class="text-stone-500">No venue assigned</span>
                                        @endif
                                    </td>
                                    <td class="whitespace-nowrap px-4 py-4 text-stone-600">{{ $admin->email_verified_at ? 'Yes' : 'No' }}</td>
                                    <td class="px-4 py-4">
                                        <div class="flex flex-wrap items-center justify-end gap-2">
                                            <a href="{{ route('admin.admins.edit', $admin) }}" class="inline-flex min-h-9 items-center rounded-lg px-2.5 text-sm font-semibold text-brand-700 hover:bg-brand-50">
                                                Edit
                                            </a>
                                            <form method="POST" action="{{ route('admin.admins.destroy', $admin) }}" onsubmit="return confirm('Remove this admin account?');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="inline-flex min-h-9 items-center rounded-lg px-2.5 text-sm font-semibold text-rose-700 hover:bg-rose-50">
                                                    Remove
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
        </section>

        <div>
            {{ $admins->links() }}
        </div>

        <section class="overflow-hidden rounded-2xl bg-white shadow-sm ring-1 ring-stone-200" aria-labelledby="super-admins-heading">
            <div class="border-b border-stone-100 p-5 sm:p-6">
                <h2 id="super-admins-heading" class="font-display text-xl font-semibold text-stone-900">Super admins</h2>
                <p class="mt-1 text-sm text-stone-600">Platform owner accounts with access to every venue.</p>
            </div>

            <ul class="divide-y divide-stone-100">
                @foreach ($superAdmins as $superAdmin)
                    <li class="flex flex-col gap-1 p-5 sm:flex-row sm:items-center sm:justify-between">
                        <p class="font-medium text-stone-900">{{ $superAdmin->name }}</p>
                        <p class="break-all text-sm text-stone-600">{{ $superAdmin->email }}</p>
                    </li>
                @endforeach
            </ul>
        </section>
    </div>
@endsection
