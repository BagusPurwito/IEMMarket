@extends('layouts.app')

@section('title', __('seller.dashboard_title'))

@section('content')
    <div class="space-y-6">
        <div class="surface-card rounded-2xl p-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div class="flex items-center gap-4">
                @if ($seller->store_logo_url)
                    <img src="{{ $seller->store_logo_url }}" alt="{{ $seller->store_name }}" class="h-14 w-14 rounded-xl object-cover border border-[var(--border-subtle)]">
                @else
                    <div class="h-14 w-14 rounded-xl bg-[#E5A93C]/20 text-[#E5A93C] flex items-center justify-center font-mono font-bold text-lg">
                        {{ strtoupper(substr($seller->store_name, 0, 2)) }}
                    </div>
                @endif
                <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-2">
                        <h1 class="break-words text-xl font-bold">{{ $seller->store_name }}</h1>
                        <span class="rounded-full bg-[#E5A93C]/15 px-2.5 py-0.5 text-[11px] font-medium text-[#D97706] dark:text-[#E5A93C]">
                            {{ $seller->is_verified ? __('seller.verified_badge') : __('seller.standard_badge') }}
                        </span>
                    </div>
                    <p class="break-words text-xs text-[var(--text-secondary)] mt-0.5">
                        {{ $seller->origin_city_name }}, {{ $seller->origin_province_name }} &middot; {{ $seller->bank_name }}
                    </p>
                </div>
            </div>

            <div class="flex flex-wrap gap-2">
                <a href="{{ route('seller.products.index') }}" class="btn-secondary px-4 py-2 text-xs font-medium">
                    {{ __('seller.products.manage') }}
                </a>
                <a href="{{ route('seller.products.create') }}" class="btn-accent px-4 py-2 text-xs">
                    {{ __('seller.products.add') }}
                </a>
                <a href="{{ route('seller.orders.index') }}" class="btn-secondary px-4 py-2 text-xs font-medium">
                    {{ __('app.nav.seller_orders') }}
                </a>
                <a href="{{ route('seller.profile.edit') }}" class="btn-secondary px-4 py-2 text-xs font-medium">
                    {{ __('seller.store_profile_title') }}
                </a>
                <a href="{{ route('seller.balance.index') }}" class="btn-accent px-4 py-2 text-xs">
                    {{ __('app.nav.seller_balance') }}
                </a>
            </div>
        </div>

        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            <div class="surface-card rounded-2xl p-5 space-y-1">
                <p class="text-xs text-[var(--text-secondary)]">{{ __('seller.metrics.receivable_balance') }}</p>
                <p class="text-xl font-bold font-mono text-[#D97706] dark:text-[#E5A93C]">
                    Rp{{ number_format($seller->receivable_balance, 0, ',', '.') }}
                </p>
                <p class="text-[11px] text-[var(--text-secondary)]">{{ __('seller.metrics.receivable_hint') }}</p>
            </div>

            <div class="surface-card rounded-2xl p-5 space-y-1">
                <p class="text-xs text-[var(--text-secondary)]">{{ __('seller.metrics.total_withdrawn') }}</p>
                <p class="text-xl font-bold font-mono">
                    Rp{{ number_format($seller->total_withdrawn, 0, ',', '.') }}
                </p>
                <p class="text-[11px] text-[var(--text-secondary)]">
                    {{ __('seller.metrics.total_sales') }}: <span class="font-mono">{{ $seller->total_sales }}</span>
                </p>
            </div>

            <div class="surface-card rounded-2xl p-5 space-y-1">
                <p class="text-xs text-[var(--text-secondary)]">{{ __('seller.metrics.rating') }}</p>
                <p class="text-xl font-bold font-mono">
                    {{ number_format((float) $seller->rating_avg, 2) }} / 5.00
                </p>
                <p class="text-[11px] text-[var(--text-secondary)]">
                    {{ __('seller.metrics.active_products') }}: <span class="font-mono">{{ $activeProductsCount }}</span>
                </p>
            </div>
        </div>

        <div class="grid gap-6 lg:grid-cols-2">
            <section class="surface-card rounded-2xl p-6 space-y-4">
                <h2 class="text-base font-semibold">{{ __('seller.recent_orders') }}</h2>
                @forelse ($recentOrders as $order)
                    <div class="surface-elevated rounded-xl p-3.5 flex items-center justify-between gap-3 text-xs">
                        <div>
                            <p class="font-mono font-semibold">{{ $order->order_number }}</p>
                            <p class="text-[var(--text-secondary)]">{{ $order->buyer?->name }} &middot; {{ strtoupper($order->status) }}</p>
                        </div>
                        <div class="text-right font-mono font-semibold">
                            Rp{{ number_format($order->seller_payout_amount, 0, ',', '.') }}
                        </div>
                    </div>
                @empty
                    <p class="text-sm text-[var(--text-secondary)]">{{ __('seller.no_orders') }}</p>
                @endforelse
            </section>

            <section class="surface-card rounded-2xl p-6 space-y-4">
                <div class="flex items-center justify-between">
                    <h2 class="text-base font-semibold">{{ __('seller.ledger_title') }}</h2>
                    <a href="{{ route('seller.balance.index') }}" class="text-xs text-[#D97706] dark:text-[#E5A93C] hover:underline">
                        {{ __('seller.filter_all') }}
                    </a>
                </div>
                @forelse ($recentTransactions as $trx)
                    <div class="surface-elevated rounded-xl p-3.5 flex items-center justify-between gap-3 text-xs">
                        <div>
                            <p class="font-medium">{{ $trx->description }}</p>
                            <p class="font-mono text-[var(--text-secondary)]">{{ $trx->reference_code }} &middot; {{ $trx->bucket }}</p>
                        </div>
                        <div class="text-right font-mono font-semibold {{ $trx->direction === 'credit' ? 'text-emerald-500' : 'text-amber-500' }}">
                            {{ $trx->direction === 'credit' ? '+' : '-' }}Rp{{ number_format($trx->amount, 0, ',', '.') }}
                        </div>
                    </div>
                @empty
                    <p class="text-sm text-[var(--text-secondary)]">{{ __('seller.no_transactions') }}</p>
                @endforelse
            </section>
        </div>
    </div>
@endsection
