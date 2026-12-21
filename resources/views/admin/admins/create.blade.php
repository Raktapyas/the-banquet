@extends('layouts.admin')

@section('title', 'New banquet admin')

@section('content')
    <div class="flex flex-col gap-6">
        <div class="flex flex-col gap-2">
            <a href="{{ route('admin.admins.index') }}" class="inline-flex min-h-9 items-center gap-1.5 self-start font-label text-label-md text-marigold-gold hover:underline">
                ← Back to admin accounts
            </a>
            <span class="font-eyebrow text-eyebrow uppercase text-marigold-gold">Platform</span>
            <h1 class="font-headline text-headline-lg-mobile text-on-espresso md:text-headline-lg">New banquet admin</h1>
            <p class="max-w-prose font-body text-body-md text-on-espresso-muted">The account is linked to one venue and can manage only that venue.</p>
        </div>

        @if ($banquets->isEmpty())
            <div class="flex flex-col items-center rounded-3xl border border-dashed border-gold-hairline/30 bg-espresso-panel p-8 text-center ledger-shadow">
                <span class="inline-flex h-12 w-12 items-center justify-center rounded-full border border-gold-hairline/35 bg-espresso text-marigold-gold">
                    <x-icon name="shield-check" class="h-6 w-6" />
                </span>
                <h2 class="mt-4 font-headline text-headline-sm text-on-espresso">Every venue already has an admin</h2>
                <p class="mx-auto mt-2 max-w-md font-body text-body-sm text-on-espresso-muted">
                    Each venue can have only one banquet admin. Remove an existing admin first if you need to reassign a venue.
                </p>
                <a href="{{ route('admin.admins.index') }}" class="mt-5 inline-flex min-h-11 items-center justify-center rounded-full bg-marigold-gold px-5 font-label text-label-md text-on-marigold-gold transition-transform duration-state-change hover:-translate-y-0.5 hover:brightness-105">
                    Back to admin accounts
                </a>
            </div>
        @else
            @include('admin.admins._form')
        @endif
    </div>
@endsection
