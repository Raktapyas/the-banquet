@extends('layouts.admin')

@section('title', 'Edit '.$package->name)

@section('content')
    <div class="space-y-6">
        <div>
            <a href="{{ route('admin.packages.index') }}" class="inline-flex min-h-9 items-center gap-1.5 text-sm font-semibold text-brand-700">
                ← Back to packages
            </a>
            <h1 class="mt-2 font-display text-3xl font-semibold tracking-tight text-stone-900">{{ $package->name }}</h1>
            <p class="mt-1 text-sm text-stone-600">{{ $package->banquet?->name }} · {{ $package->type->label() }}</p>
        </div>

        @include('admin.packages._form')

        <div class="rounded-2xl border border-rose-200 bg-rose-50 p-5 sm:p-6">
            <h2 class="font-display text-xl font-semibold text-rose-900">Delete package</h2>
            <p class="mt-1 text-sm text-rose-800">Existing bookings keep their package snapshot.</p>
            <form method="POST" action="{{ route('admin.packages.destroy', $package) }}" class="mt-4" onsubmit="return confirm('Delete this package?');">
                @csrf
                @method('DELETE')
                <button type="submit" class="inline-flex min-h-11 items-center rounded-lg bg-rose-700 px-4 text-sm font-semibold text-white hover:bg-rose-800">
                    Delete package
                </button>
            </form>
        </div>
    </div>
@endsection
