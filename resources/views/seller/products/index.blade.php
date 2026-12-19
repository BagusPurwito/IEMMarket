@extends('layouts.app')

@section('title', __('seller.products.title'))

@section('content')
    <div class="space-y-6">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <a href="{{ route('seller.dashboard') }}" class="text-sm text-[#D97706] hover:underline dark:text-[#E5A93C]">
                    {{ __('seller.dashboard_title') }}
                </a>
                <h1 class="mt-2 text-2xl font-bold">{{ __('seller.products.title') }}</h1>
                <p class="mt-1 text-sm text-[var(--text-secondary)]">{{ __('seller.products.subtitle') }}</p>
            </div>
            <a href="{{ route('seller.products.create') }}" class="btn-accent px-4 py-2.5 text-sm font-semibold">
                {{ __('seller.products.add') }}
            </a>
        </div>

        @if ($products->isEmpty())
            <section class="surface-card rounded-2xl px-5 py-12 text-center">
                <h2 class="text-lg font-semibold">{{ __('seller.products.empty_title') }}</h2>
                <p class="mx-auto mt-2 max-w-lg text-sm text-[var(--text-secondary)]">{{ __('seller.products.empty_description') }}</p>
                <a href="{{ route('seller.products.create') }}" class="btn-accent mt-5 px-4 py-2.5 text-sm font-semibold">
                    {{ __('seller.products.add') }}
                </a>
            </section>
        @else
            <div class="space-y-3">
                @foreach ($products as $product)
                    <article class="surface-card grid gap-4 rounded-2xl p-4 sm:grid-cols-[6rem_minmax(0,1fr)_auto] sm:items-center">
                        <div class="aspect-square w-24 overflow-hidden rounded-xl border border-[var(--border-subtle)] bg-[var(--bg-elevated)]">
                            @if ($product->primaryImage)
                                <img src="{{ $product->primaryImage->url }}" alt="{{ $product->name }}" class="h-full w-full object-cover">
                            @else
                                <div class="flex h-full items-center justify-center font-mono text-xs text-[var(--text-secondary)]">IEM</div>
                            @endif
                        </div>

                        <div class="min-w-0 space-y-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <h2 class="break-words font-semibold">{{ $product->name }}</h2>
                                <span class="rounded-full px-2.5 py-1 text-xs font-medium {{ $product->is_active ? 'bg-emerald-500/10 text-emerald-700 dark:text-emerald-300' : 'bg-[var(--bg-elevated)] text-[var(--text-secondary)]' }}">
                                    {{ $product->is_active ? __('seller.products.active') : __('seller.products.inactive') }}
                                </span>
                            </div>
                            <p class="text-sm text-[var(--text-secondary)]">
                                {{ $product->category?->parent?->name ? $product->category->parent->name . ' / ' : '' }}{{ $product->category?->name }}
                            </p>
                            <p class="flex flex-wrap gap-x-4 gap-y-1 font-mono text-sm">
                                <span>Rp{{ number_format($product->price, 0, ',', '.') }}</span>
                                <span>{{ __('seller.products.stock_value', ['count' => $product->stock]) }}</span>
                            </p>
                        </div>

                        <div class="flex flex-wrap gap-2 sm:justify-end">
                            @if ($product->is_active)
                                <a href="{{ route('products.show', $product->slug) }}" class="btn-secondary px-3 py-2 text-xs font-medium">
                                    {{ __('seller.products.view_listing') }}
                                </a>
                            @endif
                            <a href="{{ route('seller.products.edit', $product) }}" class="btn-secondary px-3 py-2 text-xs font-medium">
                                {{ __('seller.products.edit') }}
                            </a>
                            <form method="POST" action="{{ route('seller.products.status', $product) }}">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="active" value="{{ $product->is_active ? '0' : '1' }}">
                                <button type="submit" class="btn-secondary px-3 py-2 text-xs font-medium">
                                    {{ $product->is_active ? __('seller.products.deactivate') : __('seller.products.activate') }}
                                </button>
                            </form>
                            <form method="POST" action="{{ route('seller.products.destroy', $product) }}" onsubmit="return confirm(@js(__('seller.products.delete_confirm', ['name' => $product->name])))">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="rounded-lg border border-rose-500/40 px-3 py-2 text-xs font-medium text-rose-600 hover:bg-rose-500/10 dark:text-rose-300">
                                    {{ __('seller.products.delete') }}
                                </button>
                            </form>
                        </div>
                    </article>
                @endforeach
            </div>

            <div>{{ $products->links() }}</div>
        @endif
    </div>
@endsection
