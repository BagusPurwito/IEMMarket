@extends('layouts.app')

@section('title', __('shop.wishlist.title'))

@section('content')
    <div class="mb-6"><p class="text-xs uppercase tracking-widest text-[#E5A93C]">IEMMarket</p><h1 class="mt-1 text-2xl font-bold">{{ __('shop.wishlist.title') }}</h1></div>
    @if ($items->isEmpty())
        <section class="surface-card rounded-2xl p-8 text-center text-[var(--text-secondary)]">{{ __('shop.wishlist.empty') }}</section>
    @else
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($items as $saved)
                @if ($saved->product)
                    <div class="relative"><x-product-card :product="$saved->product" /><form method="POST" action="{{ route('wishlist.toggle', $saved->product->slug) }}" class="absolute right-3 top-3">@csrf<button class="rounded-lg border border-white/10 bg-black/80 px-3 py-1.5 text-xs text-white hover:bg-rose-700">Hapus</button></form></div>
                @endif
            @endforeach
        </div>
        <div class="mt-6">{{ $items->links() }}</div>
    @endif
@endsection
