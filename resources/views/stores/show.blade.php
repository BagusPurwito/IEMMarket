@extends('layouts.app')

@section('title', $seller->store_name)

@section('content')
    <div class="space-y-6">
        <section class="surface-card rounded-2xl overflow-hidden">
            @if ($seller->store_banner_url)
                <div class="h-36 sm:h-48 w-full overflow-hidden bg-[#0E0E12]">
                    <img src="{{ $seller->store_banner_url }}" alt="{{ $seller->store_name }}" class="h-full w-full object-cover">
                </div>
            @endif

            <div class="p-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div class="flex items-center gap-4">
                    @if ($seller->store_logo_url)
                        <img src="{{ $seller->store_logo_url }}" alt="{{ $seller->store_name }}" class="h-16 w-16 rounded-2xl object-cover border border-[var(--border-subtle)]">
                    @else
                        <div class="h-16 w-16 rounded-2xl bg-[#E5A93C]/20 text-[#E5A93C] flex items-center justify-center font-mono font-bold text-xl">
                            {{ strtoupper(substr($seller->store_name, 0, 2)) }}
                        </div>
                    @endif
                    <div class="space-y-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <h1 class="text-xl sm:text-2xl font-bold">{{ $seller->store_name }}</h1>
                            @if ($seller->is_verified)
                                <span class="rounded-full bg-[#E5A93C]/20 px-2.5 py-0.5 text-[11px] font-medium text-[#D97706] dark:text-[#E5A93C]">
                                    {{ __('seller.verified_badge') }}
                                </span>
                            @endif
                        </div>
                        <p class="text-xs text-[var(--text-secondary)]">
                            {{ __('catalog.store.origin', ['city' => $seller->origin_city_name, 'province' => $seller->origin_province_name]) }}
                        </p>
                        @if ($seller->description)
                            <p class="text-sm text-[var(--text-secondary)] max-w-2xl">{{ $seller->description }}</p>
                        @endif
                    </div>
                </div>

                <div class="grid grid-cols-3 gap-3 text-center font-mono">
                    <div class="surface-elevated rounded-xl px-3 py-2">
                        <p class="text-sm font-bold text-[#E5A93C]">&#9733; {{ number_format((float) $seller->rating_avg, 2) }}</p>
                        <p class="text-[10px] text-[var(--text-secondary)]">{{ $seller->total_reviews }} rev</p>
                    </div>
                    <div class="surface-elevated rounded-xl px-3 py-2">
                        <p class="text-sm font-bold">{{ $activeProductsCount }}</p>
                        <p class="text-[10px] text-[var(--text-secondary)]">Gear</p>
                    </div>
                    <div class="surface-elevated rounded-xl px-3 py-2">
                        <p class="text-sm font-bold">{{ $seller->total_sales }}</p>
                        <p class="text-[10px] text-[var(--text-secondary)]">{{ __('catalog.store.sales_count', ['count' => $seller->total_sales]) }}</p>
                    </div>
                </div>
            </div>
        </section>

        <form method="GET" action="{{ route('stores.show', $seller->store_slug) }}" class="surface-card rounded-2xl p-4 grid gap-3 sm:grid-cols-4">
            <input type="search" name="q" value="{{ $filters['q'] }}" placeholder="{{ __('catalog.search_placeholder') }}" class="input-field sm:col-span-2">

            <select name="category" class="input-field">
                <option value="">{{ __('catalog.all_categories') }}</option>
                @foreach ($storeCategories as $cat)
                    <option value="{{ $cat->slug }}" @selected($filters['category'] === $cat->slug)>{{ $cat->name }}</option>
                @endforeach
            </select>

            <div class="flex gap-2">
                <select name="sort" class="input-field">
                    <option value="featured" @selected($filters['sort'] === 'featured')>{{ __('catalog.sort.featured') }}</option>
                    <option value="newest" @selected($filters['sort'] === 'newest')>{{ __('catalog.sort.newest') }}</option>
                    <option value="price_asc" @selected($filters['sort'] === 'price_asc')>{{ __('catalog.sort.price_asc') }}</option>
                    <option value="price_desc" @selected($filters['sort'] === 'price_desc')>{{ __('catalog.sort.price_desc') }}</option>
                </select>
                <button type="submit" class="btn-accent px-4 py-2 text-xs cursor-pointer">OK</button>
            </div>
        </form>

        <section class="space-y-4">
            <h2 class="text-lg font-bold">{{ __('catalog.store.catalog_title') }}</h2>
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                @forelse ($products as $product)
                    <x-product-card :product="$product" />
                @empty
                    <p class="text-sm text-[var(--text-secondary)] sm:col-span-2 lg:col-span-4">{{ __('catalog.no_results') }}</p>
                @endforelse
            </div>

            <div>
                {{ $products->links() }}
            </div>
        </section>
    </div>
@endsection
