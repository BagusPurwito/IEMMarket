@extends('layouts.app')

@section('title', __('seller.activate_title'))

@section('content')
    <div class="mx-auto max-w-2xl surface-card rounded-2xl p-6 sm:p-8 space-y-6">
        <div class="space-y-1">
            <h1 class="text-2xl font-bold">{{ __('seller.activate_title') }}</h1>
            <p class="text-sm text-[var(--text-secondary)]">{{ __('seller.activate_subtitle') }}</p>
        </div>

        <form method="POST" action="{{ route('seller.activate.store') }}" enctype="multipart/form-data" class="space-y-4">
            @csrf
            <x-honeypot />

            @include('seller.partials.store-fields', ['seller' => $existingProfile])

            <div class="pt-2">
                <button type="submit" class="btn-accent px-6 py-2.5 text-sm cursor-pointer">
                    {{ __('seller.activate_submit') }}
                </button>
            </div>
        </form>
    </div>
@endsection
