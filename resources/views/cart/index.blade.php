@extends('layouts.app')

@section('title', __('shop.cart.title'))

@section('content')
    <div class="mb-6 flex flex-wrap items-end justify-between gap-3">
        <div><p class="text-xs uppercase tracking-widest text-[#E5A93C]">IEMMarket</p><h1 class="mt-1 text-2xl font-bold">{{ __('shop.cart.title') }}</h1></div>
        <a href="{{ route('catalog.index') }}" class="btn-secondary px-4 py-2 text-sm">{{ __('app.nav.catalog') }}</a>
    </div>

    @if ($groupedItems->isEmpty())
        <section class="surface-card rounded-2xl p-8 text-center"><p class="text-[var(--text-secondary)]">{{ __('shop.cart.empty') }}</p><a href="{{ route('catalog.index') }}" class="btn-accent mt-4 inline-flex px-4 py-2 text-sm">{{ __('app.nav.catalog') }}</a></section>
    @else
        <div class="grid gap-6 lg:grid-cols-12">
            <div class="space-y-5 lg:col-span-8">
                @foreach ($groupedItems as $items)
                    <section class="surface-card rounded-2xl p-5">
                        <h2 class="mb-4 font-semibold">{{ $items->first()->product?->sellerProfile?->store_name ?? 'Toko' }}</h2>
                        <div class="divide-y divide-[var(--border-subtle)]">
                            @foreach ($items as $item)
                                @php
                                    $product = $item->product;
                                @endphp
                                @continue(!$product)
                                @php
                                    $price = $product->effectivePriceFor(auth()->user());
                                @endphp
                                <article class="flex flex-wrap items-center gap-4 py-4 first:pt-0 last:pb-0">
                                    <a href="{{ route('products.show', $product->slug) }}" class="flex h-20 w-20 shrink-0 items-center justify-center overflow-hidden rounded-xl bg-[var(--bg-elevated)]">@if($product->primaryImage)<img src="{{ $product->primaryImage->url }}" alt="{{ $product->name }}" class="h-full w-full object-cover">@else<span class="font-mono text-xs text-[var(--text-secondary)]">IEM</span>@endif</a>
                                    <div class="min-w-0 flex-1"><a href="{{ route('products.show', $product->slug) }}" class="break-words font-semibold hover:text-[#E5A93C]">{{ $product->name }}</a><p class="mt-1 break-words font-mono text-sm">Rp{{ number_format($price['price'], 0, ',', '.') }} @if($price['pricing_type'] === 'negotiated')<span class="text-xs text-emerald-500">· Nego terkunci</span>@endif</p><p class="break-words text-xs text-[var(--text-secondary)]">{{ __('shop.cart.subtotal_items') }}: Rp{{ number_format($item->quantity * $price['price'], 0, ',', '.') }}</p></div>
                                    <form method="POST" action="{{ route('cart.items.update', $item) }}" class="flex items-center gap-2">@csrf @method('PATCH')<label class="sr-only" for="qty-{{ $item->id }}">Jumlah</label><input id="qty-{{ $item->id }}" name="quantity" type="number" min="1" max="50" value="{{ $item->quantity }}" class="input-field w-20 py-2 text-center font-mono"><button class="btn-secondary px-3 py-2 text-xs">Perbarui</button></form>
                                    <form method="POST" action="{{ route('cart.items.destroy', $item) }}" class="w-full text-right sm:w-auto">@csrf @method('DELETE')<button class="text-xs text-rose-500 hover:underline">Hapus</button></form>
                                </article>
                            @endforeach
                        </div>
                    </section>
                @endforeach
            </div>
            <aside class="surface-card h-fit rounded-2xl p-5 lg:col-span-4"><h2 class="font-semibold">Ringkasan</h2><div class="mt-4 flex justify-between border-t border-[var(--border-subtle)] pt-4 font-mono"><span>{{ __('shop.cart.subtotal_items') }}</span><span>Rp{{ number_format($totalSubtotal, 0, ',', '.') }}</span></div><p class="mt-3 text-xs text-[var(--text-secondary)]">Ongkir dan diskon dihitung saat checkout.</p>@auth<a href="{{ route('checkout.index') }}" class="btn-accent mt-5 block w-full py-3 text-center text-sm">{{ __('shop.cart.proceed_checkout') }}</a>@else<a href="{{ route('login') }}" class="btn-accent mt-5 block w-full py-3 text-center text-sm">Masuk untuk checkout</a>@endauth</aside>
        </div>
    @endif
@endsection
