@extends('layouts.admin')

@section('title', 'Add package')

@section('content')
    <div class="flex flex-col gap-6">
        <div class="flex flex-col gap-2">
            <a href="{{ route('admin.packages.index') }}" class="inline-flex min-h-9 items-center gap-1.5 self-start font-label text-label-md text-marigold-gold hover:underline">
                ← Back to packages
            </a>
            <span class="font-eyebrow text-eyebrow uppercase text-marigold-gold">Menu</span>
            <h1 class="font-headline text-headline-lg-mobile text-on-espresso md:text-headline-lg">Add package</h1>
            <p class="max-w-prose font-body text-body-md text-on-espresso-muted">Create a wedding, party, or corporate package.</p>
        </div>

        @include('admin.packages._form')
    </div>
@endsection
