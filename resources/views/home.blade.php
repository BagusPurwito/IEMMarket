@extends('layouts.app')

@section('title', __('app.nav.home'))

@section('content')
    <div class="space-y-12 sm:space-y-16">
        <section class="home-hero surface-card relative overflow-hidden p-6 sm:p-10 lg:p-14">
            <div class="home-hero__copy max-w-3xl space-y-5">
                <span class="inline-flex items-center border-l-2 border-[#E5A93C] pl-3 text-sm font-medium text-[var(--text-secondary)]">
                    {{ __('app.home.hero_badge') }}
                </span>

                <h1 class="max-w-2xl text-3xl sm:text-5xl font-semibold tracking-tight leading-[1.1]">
                    {{ __('app.home.hero_title') }}
                </h1>

                <p class="max-w-2xl text-base sm:text-lg text-[var(--text-secondary)] leading-relaxed">
                    {{ __('app.home.hero_subtitle') }}
                </p>

                <div class="flex flex-col gap-3 pt-2 sm:flex-row sm:flex-wrap">
                    <a href="{{ route('catalog.index') }}" class="btn-accent px-6 py-3 text-sm">
                        {{ __('app.home.cta_explore_catalog') }}
                    </a>
                    @guest
                        <a href="{{ route('register') }}" class="btn-secondary px-6 py-3 text-sm font-medium">
                            {{ __('app.home.cta_register') }}
                        </a>
                    @else
                        @if (auth()->user()->isSeller())
                            <a href="{{ route('seller.dashboard') }}" class="btn-secondary px-6 py-3 text-sm font-medium">
                                {{ __('app.home.cta_seller_dashboard') }}
                            </a>
                        @else
                            <a href="{{ route('seller.activate') }}" class="btn-secondary px-6 py-3 text-sm font-medium">
                                {{ __('app.home.cta_become_seller') }}
                            </a>
                        @endif
                    @endguest
                </div>
            </div>
        </section>

        <div id="home-visual-search-app" data-visual-search-url="{{ route('api.visual_search') }}"></div>
        <script id="home-visual-labels-data" type="application/json">{!! json_encode(__('catalog'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!}</script>

        <section class="space-y-4">
            <div class="flex items-center justify-between gap-3">
                <h2 class="text-lg sm:text-xl font-bold">{{ __('app.home.categories_title') }}</h2>
                <a href="{{ route('catalog.index') }}" class="text-xs font-medium text-[#D97706] dark:text-[#E5A93C] hover:underline">
                    {{ __('app.home.view_all_catalog') }}
                </a>
            </div>

            <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-5">
                @foreach ($categories as $category)
                    <div class="category-tile surface-card p-4 space-y-3">
                        <div class="flex items-center justify-between gap-2">
                            <a href="{{ route('catalog.index', ['category' => $category->slug]) }}" class="font-semibold text-sm hover:text-[#E5A93C] transition">
                                {{ $category->name }}
                            </a>
                        </div>
                        @if ($category->activeChildren->isNotEmpty())
                            <div class="flex flex-wrap gap-1.5">
                                @foreach ($category->activeChildren as $child)
                                    <a href="{{ route('catalog.index', ['category' => $child->slug]) }}"
                                       class="category-tile__link surface-elevated rounded-sm px-2.5 py-1.5 text-xs text-[var(--text-secondary)] hover:text-[#E5A93C] transition">
                                        {{ $child->name }}
                                    </a>
                                @endforeach
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>
        </section>

        @if ($featuredProducts->isNotEmpty())
            <section class="space-y-4">
                <div class="flex items-center justify-between gap-3">
                    <h2 class="text-lg sm:text-xl font-bold">{{ __('app.home.featured_title') }}</h2>
                    <a href="{{ route('catalog.index') }}" class="text-xs font-medium text-[#D97706] dark:text-[#E5A93C] hover:underline">
                        {{ __('app.home.view_all_catalog') }}
                    </a>
                </div>

                <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    @foreach ($featuredProducts as $product)
                        <x-product-card :product="$product" />
                    @endforeach
                </div>
            </section>
        @endif

        @if ($recentNegoDeals->isNotEmpty())
            <section class="space-y-4">
                <div class="flex items-center justify-between gap-3">
                    <h2 class="text-lg sm:text-xl font-bold">{{ __('catalog.last_nego_deal') }}</h2>
                    <a href="{{ route('catalog.index', ['negotiable' => 1]) }}" class="text-xs font-medium text-[#D97706] dark:text-[#E5A93C] hover:underline">
                        {{ __('catalog.filters.negotiable_only') }}
                    </a>
                </div>

                <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    @foreach ($recentNegoDeals as $dealProduct)
                        <x-product-card :product="$dealProduct" />
                    @endforeach
                </div>
            </section>
        @endif
    </div>
@endsection
