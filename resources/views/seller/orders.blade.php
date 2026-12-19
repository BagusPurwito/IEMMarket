@extends('layouts.app')

@section('title', __('shop.orders.seller_title'))

@section('content')
    <div class="mb-6"><p class="text-xs uppercase tracking-widest text-[#E5A93C]">{{ $seller->store_name }}</p><h1 class="mt-1 text-2xl font-bold">{{ __('shop.orders.seller_title') }}</h1></div>
    @if($orders->isEmpty())<section class="surface-card rounded-2xl p-8 text-center text-[var(--text-secondary)]">{{ __('shop.orders.empty') }}</section>@else<div class="space-y-4">@foreach($orders as $order)<a href="{{ route('orders.show', $order->order_number) }}" class="surface-card block rounded-2xl p-5"><div class="flex flex-wrap justify-between gap-3"><div><p class="font-mono text-xs">{{ $order->order_number }}</p><h2 class="mt-1 font-semibold">{{ $order->buyer?->name }}</h2></div><span class="text-xs">{{ $order->display_status_label }}</span></div><div class="mt-3 flex justify-between border-t border-[var(--border-subtle)] pt-3 text-sm"><span>{{ $order->items->sum('quantity') }} unit</span><span class="font-mono">Rp{{ number_format($order->grand_total, 0, ',', '.') }}</span></div></a>@endforeach</div><div class="mt-6">{{ $orders->links() }}</div>@endif
@endsection
