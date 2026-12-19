@extends('layouts.app')

@section('title', __('catalog.title'))

@section('content')
    <div class="space-y-8">
        <div class="border-b border-[var(--border-subtle)] pb-5">
            <p class="mb-2 text-sm font-medium text-[var(--text-secondary)]">IEMMarket / {{ __('app.nav.catalog') }}</p>
            <h1 class="text-3xl sm:text-4xl font-semibold tracking-tight">{{ __('catalog.title') }}</h1>
            <p class="mt-2 max-w-3xl text-base text-[var(--text-secondary)]">{{ __('catalog.subtitle') }}</p>
        </div>

        <div
            id="catalog-explorer-app"
            data-api-url="{{ route('api.catalog.products') }}"
            data-visual-search-url="{{ route('api.visual_search') }}"
        ></div>

        <script id="catalog-initial-data" type="application/json">{!! json_encode($initialPayload, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!}</script>
        <script id="catalog-labels-data" type="application/json">{!! json_encode(__('catalog'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!}</script>

        <noscript>
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                @forelse ($paginator as $product)
                    <x-product-card :product="$product" />
                @empty
                    <p class="text-sm text-[var(--text-secondary)]">{{ __('catalog.no_results') }}</p>
                @endforelse
            </div>
            <div class="pt-4">
                {{ $paginator->links() }}
            </div>
        </noscript>
    </div>
@endsection
