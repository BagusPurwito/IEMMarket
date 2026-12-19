@extends('layouts.app')

@section('title', __('shop.orders.title'))

@section('content')
    <div class="mb-6"><p class="text-xs uppercase tracking-widest text-[#E5A93C]">IEMMarket</p><h1 class="mt-1 text-2xl font-bold">{{ __('shop.orders.title') }}</h1></div>
    @if ($orders->isEmpty())<section class="surface-card rounded-2xl p-8 text-center text-[var(--text-secondary)]">{{ __('shop.orders.empty') }}</section>@else
        <div class="space-y-4">
            @foreach ($orders as $order)
                <a href="{{ route('orders.show', $order->order_number) }}" class="surface-card block rounded-2xl p-5 transition hover:border-[#E5A93C]/50">
                    <div class="flex flex-wrap items-center justify-between gap-3"><div><p class="font-mono text-xs text-[var(--text-secondary)]">{{ $order->order_number }} · {{ $order->created_at->translatedFormat('d M Y H:i') }}</p><h2 class="mt-1 font-semibold">{{ $order->sellerProfile?->store_name }}</h2></div><span class="rounded-full bg-[var(--bg-elevated)] px-3 py-1 text-xs">{{ $order->display_status_label }}</span></div>
                    @if ($order->isCancelledForInvalidPaymentProof())
                        <p class="mt-3 rounded-lg border border-rose-500/40 bg-rose-500/10 px-3 py-2 text-xs font-semibold text-rose-800 dark:text-rose-200">{{ __('shop.orders.payment_proof_invalid') }}</p>
                    @endif
                    <div class="mt-4 flex flex-wrap justify-between gap-3 border-t border-[var(--border-subtle)] pt-4 text-sm"><span>{{ $order->items->count() }} produk · {{ $order->items->sum('quantity') }} unit</span><span class="font-mono font-semibold">Rp{{ number_format($order->grand_total, 0, ',', '.') }}</span></div>
                </a>
            @endforeach
        </div><div class="mt-6">{{ $orders->links() }}</div>
    @endif
@endsection
