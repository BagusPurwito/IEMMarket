@extends('layouts.app')

@section('title', __('seller.store_profile_title'))

@section('content')
    <div class="mx-auto max-w-2xl surface-card rounded-2xl p-6 sm:p-8 space-y-6">
        <div class="flex items-center justify-between gap-3">
            <h1 class="text-2xl font-bold">{{ __('seller.store_profile_title') }}</h1>
            <a href="{{ route('seller.dashboard') }}" class="btn-secondary px-3 py-1.5 text-xs">{{ __('app.nav.seller_dashboard') }}</a>
        </div>

        <form method="POST" action="{{ route('seller.profile.update') }}" enctype="multipart/form-data" class="space-y-4">
            @csrf
            @method('PUT')

            @include('seller.partials.store-fields', ['seller' => $seller])

            <div>
                <label for="store_banner" class="block text-xs font-medium text-[var(--text-secondary)] mb-1">{{ __('seller.store_banner') }}</label>
                <input id="store_banner" type="file" name="store_banner" accept="image/jpeg,image/png,image/webp" class="block w-full text-xs text-[var(--text-secondary)]">
            </div>

            <div class="pt-2">
                <button type="submit" class="btn-accent px-6 py-2.5 text-sm cursor-pointer">
                    {{ __('seller.save_store') }}
                </button>
            </div>
        </form>
    </div>
@endsection
