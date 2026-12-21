@extends('layouts.admin')

@section('title', 'Edit '.$admin->name)

@section('content')
    <div class="flex flex-col gap-6">
        <div class="flex flex-col gap-2">
            <a href="{{ route('admin.admins.index') }}" class="inline-flex min-h-9 items-center gap-1.5 self-start font-label text-label-md text-marigold-gold hover:underline">
                ← Back to admin accounts
            </a>
            <span class="font-eyebrow text-eyebrow uppercase text-marigold-gold">Platform</span>
            <h1 class="font-headline text-headline-lg-mobile text-on-espresso md:text-headline-lg">{{ $admin->name }}</h1>
            <p class="font-body text-body-md text-on-espresso-muted">{{ $admin->email }} · {{ $admin->banquet?->name ?? 'No venue assigned' }}</p>
        </div>

        @include('admin.admins._form')

        <div class="rounded-3xl border border-terracotta/35 bg-terracotta/5 p-5 sm:p-6">
            <span class="font-eyebrow text-eyebrow uppercase text-terracotta">Danger zone</span>
            <h2 class="mt-1 font-headline text-headline-sm text-on-espresso">Remove account</h2>
            <p class="mt-1 font-body text-body-sm text-on-espresso-muted">Deletes the admin account. The venue itself and its bookings stay intact.</p>
            <form method="POST" action="{{ route('admin.admins.destroy', $admin) }}" class="mt-4" onsubmit="return confirm('Remove this admin account?');">
                @csrf
                @method('DELETE')
                <button type="submit" class="inline-flex min-h-11 items-center rounded-full border border-terracotta/60 bg-terracotta/15 px-5 font-label text-label-md text-terracotta transition-colors duration-state-change hover:bg-terracotta/25">
                    Remove account
                </button>
            </form>
        </div>
    </div>
@endsection
