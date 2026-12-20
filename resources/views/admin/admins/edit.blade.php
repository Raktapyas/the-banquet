@extends('layouts.admin')

@section('title', 'Edit '.$admin->name)

@section('content')
    <div class="space-y-6">
        <div>
            <a href="{{ route('admin.admins.index') }}" class="inline-flex min-h-9 items-center gap-1.5 text-sm font-semibold text-brand-700">
                ← Back to admin accounts
            </a>
            <h1 class="mt-2 font-display text-3xl font-semibold tracking-tight text-stone-900">{{ $admin->name }}</h1>
            <p class="mt-1 text-sm text-stone-600">{{ $admin->email }} · {{ $admin->banquet?->name ?? 'No venue assigned' }}</p>
        </div>

        @include('admin.admins._form')

        <div class="rounded-2xl border border-rose-200 bg-rose-50 p-5 sm:p-6">
            <h2 class="font-display text-xl font-semibold text-rose-900">Remove account</h2>
            <p class="mt-1 text-sm text-rose-800">Deletes the admin account. The venue itself and its bookings stay intact.</p>
            <form method="POST" action="{{ route('admin.admins.destroy', $admin) }}" class="mt-4" onsubmit="return confirm('Remove this admin account?');">
                @csrf
                @method('DELETE')
                <button type="submit" class="inline-flex min-h-11 items-center rounded-lg bg-rose-700 px-4 text-sm font-semibold text-white hover:bg-rose-800">
                    Remove account
                </button>
            </form>
        </div>
    </div>
@endsection
