@extends('layouts.app')

@section('title', __('shop.orders.review_title'))

@section('content')
    <div class="mb-6">
        <h1 class="text-2xl font-bold">{{ __('shop.orders.review_title') }}</h1>
        <p class="mt-2 max-w-2xl text-sm text-[var(--text-secondary)]">{{ __('shop.orders.review_description') }}</p>
    </div>

    @forelse ($orders as $order)
        <article class="surface-card mb-5 grid gap-5 rounded-2xl p-4 sm:p-5 lg:grid-cols-[minmax(0,1fr)_minmax(18rem,24rem)]">
            <div class="min-w-0 space-y-4">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <p class="text-xs text-[var(--text-secondary)]">{{ __('shop.orders.order_number') }}</p>
                        <h2 class="mt-1 break-all font-mono text-sm font-semibold">{{ $order->order_number }}</h2>
                    </div>
                    <span class="rounded-sm bg-[var(--bg-elevated)] px-2 py-1 text-xs">{{ $order->display_status_label }}</span>
                </div>

                <dl class="grid gap-3 rounded-xl border border-[var(--border-subtle)] p-3 sm:grid-cols-2">
                    <div>
                        <dt class="text-xs text-[var(--text-secondary)]">{{ __('shop.orders.buyer') }}</dt>
                        <dd class="mt-1 break-words text-sm font-medium">{{ $order->buyer?->name }}</dd>
                        <dd class="break-all text-xs text-[var(--text-secondary)]">{{ $order->buyer?->email }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-[var(--text-secondary)]">{{ __('shop.orders.seller') }}</dt>
                        <dd class="mt-1 text-sm font-medium">{{ $order->sellerProfile?->store_name }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-[var(--text-secondary)]">{{ __('shop.orders.payment_method') }}</dt>
                        <dd class="mt-1 text-sm">{{ __('shop.orders.methods.' . $order->payment_method_code) }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-[var(--text-secondary)]">{{ __('shop.orders.payment_amount') }}</dt>
                        <dd class="mt-1 font-mono text-lg font-bold">Rp{{ number_format($order->grand_total, 0, ',', '.') }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-[var(--text-secondary)]">{{ __('shop.orders.payment_due') }}</dt>
                        <dd class="mt-1 font-mono text-sm">{{ $order->payment_due_at?->translatedFormat('d M Y · H:i') ?? '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-[var(--text-secondary)]">{{ __('shop.orders.proof_submitted_at') }}</dt>
                        <dd class="mt-1 font-mono text-sm">{{ $order->payment_proof_submitted_at?->translatedFormat('d M Y · H:i') ?? '—' }}</dd>
                    </div>
                </dl>

                <div class="space-y-2">
                    <h3 class="text-sm font-semibold">{{ __('shop.orders.items') }}</h3>
                    <ul class="space-y-1 text-sm text-[var(--text-secondary)]">
                        @foreach ($order->items as $item)
                            <li class="flex justify-between gap-3">
                                <span class="min-w-0 truncate">{{ $item->product_name }} × {{ $item->quantity }}</span>
                                <span class="shrink-0 font-mono">Rp{{ number_format($item->line_total, 0, ',', '.') }}</span>
                            </li>
                        @endforeach
                    </ul>
                </div>
            </div>

            <div class="space-y-3">
                <a href="{{ route('orders.payment-proof.show', $order->order_number) }}" target="_blank" rel="noopener" class="block overflow-hidden rounded-xl border border-[var(--border-subtle)] bg-[var(--bg-elevated)]">
                    <img
                        src="{{ route('orders.payment-proof.show', $order->order_number) }}"
                        alt="{{ __('shop.orders.proof_image_alt', ['order' => $order->order_number]) }}"
                        class="max-h-[30rem] min-h-48 w-full object-contain"
                    >
                </a>
                <p class="text-xs text-[var(--text-secondary)]">{{ __('shop.orders.review_proof_hint') }}</p>

                <div class="grid gap-2 sm:grid-cols-2 lg:grid-cols-1 xl:grid-cols-2">
                    <form method="POST" action="{{ route('payments.verify.accept', $order->order_number) }}">
                        @csrf
                        <button class="btn-accent w-full px-3 py-3 text-sm">{{ __('shop.orders.accept_payment') }}</button>
                    </form>
                    <form method="POST" action="{{ route('payments.verify.reject', $order->order_number) }}">
                        @csrf
                        <button class="btn-secondary w-full px-3 py-3 text-sm text-rose-600 dark:text-rose-300">{{ __('shop.orders.reject_payment') }}</button>
                    </form>
                </div>
            </div>
        </article>
    @empty
        <div class="surface-card rounded-2xl p-8 text-center">
            <h2 class="font-semibold">{{ __('shop.orders.review_empty_title') }}</h2>
            <p class="mt-2 text-sm text-[var(--text-secondary)]">{{ __('shop.orders.review_empty_body') }}</p>
        </div>
    @endforelse

    @if ($orders->hasPages())
        <div class="mt-6">{{ $orders->links() }}</div>
    @endif
@endsection
