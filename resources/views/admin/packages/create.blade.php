@extends('layouts.admin')

@section('title', 'Add package')

@section('content')
    <div class="space-y-6">
        <div>
            <a href="{{ route('admin.packages.index') }}" class="inline-flex min-h-9 items-center gap-1.5 text-sm font-semibold text-brand-700">
                ← Back to packages
            </a>
            <h1 class="mt-2 font-display text-3xl font-semibold tracking-tight text-stone-900">Add package</h1>
            <p class="mt-1 text-sm text-stone-600">Create a wedding, party, or corporate package.</p>
        </div>

        @include('admin.packages._form')
    </div>
@endsection
