@extends('layouts.admin')

@section('title', 'New banquet admin')

@section('content')
    <div class="space-y-6">
        <div>
            <a href="{{ route('admin.admins.index') }}" class="inline-flex min-h-9 items-center gap-1.5 text-sm font-semibold text-brand-700">
                ← Back to admin accounts
            </a>
            <h1 class="mt-2 font-display text-3xl font-semibold tracking-tight text-stone-900">New banquet admin</h1>
            <p class="mt-1 text-sm text-stone-600">The account is linked to one venue and can manage only that venue.</p>
        </div>

        @if ($banquets->isEmpty())
            <div class="rounded-2xl bg-white p-8 text-center shadow-sm ring-1 ring-stone-200">
                <h2 class="font-display text-xl font-semibold text-stone-900">Every venue already has an admin</h2>
                <p class="mx-auto mt-2 max-w-md text-sm text-stone-600">
                    Each venue can have only one banquet admin. Remove an existing admin first if you need to reassign a venue.
                </p>
                <a href="{{ route('admin.admins.index') }}" class="mt-5 inline-flex min-h-11 items-center justify-center rounded-lg bg-brand-700 px-5 text-sm font-semibold text-white hover:bg-brand-800">
                    Back to admin accounts
                </a>
            </div>
        @else
            @include('admin.admins._form')
        @endif
    </div>
@endsection
