@extends('layouts.admin')

@section('title', 'Admin accounts')

@section('content')
    <div class="flex flex-col gap-6">
        <div class="flex flex-col justify-between gap-4 border-b border-gold-hairline/25 pb-6 md:flex-row md:items-end">
            <div class="flex flex-col gap-2">
                <span class="font-eyebrow text-eyebrow uppercase text-marigold-gold">Platform</span>
                <h1 class="font-headline text-headline-lg-mobile text-on-espresso md:text-headline-lg">Admin accounts</h1>
                <p class="max-w-prose font-body text-body-md text-on-espresso-muted">Each banquet admin owns exactly one venue.</p>
            </div>

            <a href="{{ route('admin.admins.create') }}" class="inline-flex min-h-11 items-center justify-center gap-2 self-start rounded-full bg-marigold-gold px-5 font-label text-label-md text-on-marigold-gold transition-transform duration-state-change hover:-translate-y-0.5 hover:brightness-105 md:self-auto">
                <x-icon name="plus" class="h-4 w-4" />
                New banquet admin
            </a>
        </div>

        <section aria-label="Account overview" class="grid grid-cols-1 gap-5 md:grid-cols-3">
            <div class="flex flex-col gap-3 rounded-3xl border border-gold-hairline/25 bg-espresso-panel p-6 ledger-shadow">
                <span class="font-eyebrow text-eyebrow uppercase text-on-espresso-muted">Banquet admins</span>
                <span class="font-headline text-display-lg tabular-nums text-on-espresso">{{ number_format($stats['total_admins'] ?? 0) }}</span>
            </div>
            <div class="flex flex-col gap-3 rounded-3xl border border-marigold-gold/60 bg-primary/35 p-6 ledger-shadow">
                <span class="font-eyebrow text-eyebrow uppercase text-marigold-gold">Linked venues</span>
                <span class="font-headline text-display-lg tabular-nums text-on-espresso">{{ number_format($stats['linked_venues'] ?? 0) }}</span>
            </div>
            <div class="flex flex-col gap-3 rounded-3xl border border-gold-hairline/25 bg-espresso-panel p-6 ledger-shadow">
                <span class="font-eyebrow text-eyebrow uppercase text-on-espresso-muted">Venues without an owner</span>
                <span class="font-headline text-display-lg tabular-nums text-on-espresso">{{ number_format($stats['unassigned_venues'] ?? 0) }}</span>
            </div>
        </section>

        <section class="overflow-hidden rounded-3xl border border-gold-hairline/25 bg-espresso-panel ledger-shadow" aria-labelledby="banquet-admins-heading">
            <div class="flex flex-col gap-1 border-b border-gold-hairline/20 p-5 sm:p-6">
                <span class="font-eyebrow text-eyebrow uppercase text-on-espresso-muted">Roster</span>
                <h2 id="banquet-admins-heading" class="font-headline text-headline-sm text-on-espresso">Banquet admins</h2>
            </div>

            @if ($admins->isEmpty())
                <div class="flex flex-col items-center p-10 text-center">
                    <span class="inline-flex h-12 w-12 items-center justify-center rounded-full border border-gold-hairline/35 bg-espresso text-marigold-gold">
                        <x-icon name="users" class="h-6 w-6" />
                    </span>
                    <h3 class="mt-4 font-headline text-headline-sm text-on-espresso">No banquet admins yet</h3>
                    <p class="mx-auto mt-2 max-w-md font-body text-body-sm text-on-espresso-muted">Create an account and link it to a venue so the owner can manage their listing.</p>
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="min-w-full border-collapse text-left">
                        <thead>
                            <tr class="border-b border-gold-hairline/20">
                                <th class="py-3.5 pl-6 pr-3 font-eyebrow text-eyebrow uppercase text-on-espresso-muted">Admin</th>
                                <th class="px-3 py-3.5 font-eyebrow text-eyebrow uppercase text-on-espresso-muted">Venue</th>
                                <th class="px-3 py-3.5 font-eyebrow text-eyebrow uppercase text-on-espresso-muted">Verified</th>
                                <th class="py-3.5 pl-3 pr-6 text-right font-eyebrow text-eyebrow uppercase text-on-espresso-muted">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gold-hairline/15">
                            @foreach ($admins as $admin)
                                <tr class="transition-colors duration-state-change hover:bg-espresso/50">
                                    <td class="py-4 pl-6 pr-3">
                                        <div class="flex items-center gap-3">
                                            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full border border-gold-hairline/40 bg-primary font-headline text-title-md text-marigold-gold">
                                                {{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($admin->name, 0, 1)) }}
                                            </span>
                                            <div class="min-w-0">
                                                <p class="font-title text-title-md text-on-espresso">{{ $admin->name }}</p>
                                                <p class="mt-0.5 break-all font-body text-body-sm text-on-espresso-muted">{{ $admin->email }}</p>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-3 py-4">
                                        @if ($admin->banquet)
                                            <a href="{{ route('admin.banquets.edit', $admin->banquet) }}" class="font-label text-label-md text-marigold-gold hover:underline">{{ $admin->banquet->name }}</a>
                                        @else
                                            <span class="font-body text-body-sm text-on-espresso-muted">No venue assigned</span>
                                        @endif
                                    </td>
                                    <td class="whitespace-nowrap px-3 py-4">
                                        @if ($admin->email_verified_at)
                                            <span class="inline-flex items-center rounded-full bg-himalayan-pine px-2.5 py-1 font-label text-label-md text-on-himalayan-pine">Yes</span>
                                        @else
                                            <span class="inline-flex items-center rounded-full border border-gold-hairline/25 bg-espresso px-2.5 py-1 font-label text-label-md text-on-espresso-muted">No</span>
                                        @endif
                                    </td>
                                    <td class="py-4 pl-3 pr-6">
                                        <div class="flex flex-wrap items-center justify-end gap-2">
                                            <a href="{{ route('admin.admins.edit', $admin) }}" class="inline-flex min-h-9 items-center rounded-full border border-gold-hairline/25 px-3.5 font-label text-label-md text-on-espresso transition-colors duration-state-change hover:border-gold-hairline/55">
                                                Edit
                                            </a>
                                            <form method="POST" action="{{ route('admin.admins.destroy', $admin) }}" onsubmit="return confirm('Remove this admin account?');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="inline-flex min-h-9 items-center rounded-full border border-terracotta/45 px-3.5 font-label text-label-md text-terracotta transition-colors duration-state-change hover:bg-terracotta/10">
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
            {{ $admins->links('admin.partials.pagination') }}
        </div>

        <section class="overflow-hidden rounded-3xl border border-gold-hairline/25 bg-espresso-panel ledger-shadow" aria-labelledby="super-admins-heading">
            <div class="flex flex-col gap-1 border-b border-gold-hairline/20 p-5 sm:p-6">
                <span class="font-eyebrow text-eyebrow uppercase text-on-espresso-muted">Owners</span>
                <h2 id="super-admins-heading" class="font-headline text-headline-sm text-on-espresso">Super admins</h2>
                <p class="font-body text-body-sm text-on-espresso-muted">Platform owner accounts with access to every venue.</p>
            </div>

            <ul class="divide-y divide-gold-hairline/15">
                @foreach ($superAdmins as $superAdmin)
                    <li class="flex flex-col gap-1 p-5 sm:flex-row sm:items-center sm:justify-between sm:px-6">
                        <p class="font-title text-title-md text-on-espresso">{{ $superAdmin->name }}</p>
                        <p class="break-all font-body text-body-sm text-on-espresso-muted">{{ $superAdmin->email }}</p>
                    </li>
                @endforeach
            </ul>
        </section>
    </div>
@endsection
