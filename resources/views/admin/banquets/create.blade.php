@extends('layouts.admin')

@section('title', 'New venue')

@section('content')
    <div class="space-y-6">
        <div>
            <a href="{{ route('admin.banquets.index') }}" class="inline-flex min-h-9 items-center gap-1.5 text-sm font-semibold text-brand-700">
                ← Back to venues
            </a>
            <h1 class="mt-2 font-display text-3xl font-semibold tracking-tight text-stone-900">New venue</h1>
            <p class="mt-1 text-sm text-stone-600">New venues start as pending and are hidden from the public site until approved.</p>
        </div>

        @include('admin.banquets._form', ['banquet' => $banquet, 'districts' => $districts])
    </div>
@endsection
