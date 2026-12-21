@extends('layouts.admin')

@section('title', 'New venue')

@section('content')
    <div class="flex flex-col gap-6">
        <div class="flex flex-col gap-2">
            <a href="{{ route('admin.banquets.index') }}" class="inline-flex min-h-9 items-center gap-1.5 self-start font-label text-label-md text-marigold-gold hover:underline">
                ← Back to venues
            </a>
            <span class="font-eyebrow text-eyebrow uppercase text-marigold-gold">Directory</span>
            <h1 class="font-headline text-headline-lg-mobile text-on-espresso md:text-headline-lg">New venue</h1>
            <p class="max-w-prose font-body text-body-md text-on-espresso-muted">New venues start as pending and are hidden from the public site until approved.</p>
        </div>

        @include('admin.banquets._form', ['banquet' => $banquet, 'districts' => $districts])
    </div>
@endsection
