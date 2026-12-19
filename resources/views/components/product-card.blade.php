@props(['product'])

<article class="product-card group surface-card overflow-hidden flex flex-col transition duration-200 hover:-translate-y-0.5 hover:border-[#E5A93C]/50">
    <a href="{{ route('products.show', $product->slug) }}" class="product-card__media relative block aspect-[4/3] overflow-hidden">
        @if ($product->primaryImage)
            <img
                src="{{ $product->primaryImage->url }}"
                alt="{{ $product->name }}"
                loading="lazy"
                class="h-full w-full object-cover transition-transform duration-300 group-hover:scale-[1.03]"
            >
        @else
            <div class="flex h-full w-full items-center justify-center text-xs font-mono text-[var(--text-secondary)]">
                IEMMARKET
            </div>
        @endif

        <div class="absolute inset-x-0 bottom-0 flex flex-wrap gap-1.5 border-t border-white/10 bg-black/80 px-3 py-2">
            <span class="rounded-sm border border-white/20 px-2 py-0.5 text-[11px] font-medium text-[#F4F4F6]">
                {{ __('catalog.conditions.' . $product->condition) }}
            </span>
            <span class="rounded-sm border border-[#E5A93C]/60 px-2 py-0.5 text-[11px] font-mono text-[#F4C978]">
                {{ __('catalog.completeness.' . $product->completeness) }}
            </span>
            @if ($product->is_negotiable)
                <span class="ml-auto self-center text-[11px] font-semibold text-[#F4C978]">{{ __('catalog.nego_badge') }}</span>
            @endif
        </div>
    </a>

    <div class="product-card__details flex flex-1 flex-col p-4 space-y-2.5">
        <div class="flex items-center justify-between gap-2 text-xs text-[var(--text-secondary)]">
            <span class="truncate font-medium">{{ $product->category?->name ?? $product->brand }}</span>
            @if ($product->driver_type)
                <span class="font-mono text-xs shrink-0">{{ $product->driver_type }}</span>
            @endif
        </div>

        <a href="{{ route('products.show', $product->slug) }}" class="font-semibold text-base leading-snug line-clamp-2 hover:text-[#E5A93C] transition">
            {{ $product->name }}
        </a>

        <div class="flex min-h-6 flex-wrap gap-x-2 gap-y-1 font-mono text-xs text-[var(--text-secondary)]">
            @if ($product->connector_type && $product->connector_type !== 'N/A')
                <span>{{ $product->connector_type }}</span>
            @endif
            @if ($product->termination_type && $product->termination_type !== 'N/A')
                <span>{{ $product->termination_type }}</span>
            @endif
            @if ($product->impedance_ohm && $product->impedance_ohm !== 'N/A')
                <span>{{ $product->impedance_ohm }} Ω</span>
            @endif
        </div>

        <div class="pt-1 mt-auto space-y-2">
            <div class="flex items-baseline justify-between gap-2">
                <span class="font-mono text-base font-bold text-[var(--text-primary)]">
                    Rp{{ number_format($product->price, 0, ',', '.') }}
                </span>
                @if ($product->stock > 0)
                    <span class="text-xs text-[var(--text-secondary)]">{{ __('catalog.stock_left', ['count' => $product->stock]) }}</span>
                @else
                    <span class="text-xs text-rose-500">{{ __('catalog.out_of_stock') }}</span>
                @endif
            </div>

            @if ($product->last_nego_deal_price)
                <div class="rounded-sm border border-[#E5A93C]/35 bg-[#E5A93C]/10 px-2.5 py-1.5 text-xs flex items-center justify-between gap-2">
                    <span class="text-[var(--text-secondary)] truncate">{{ __('catalog.last_nego_deal') }}</span>
                    <span class="font-mono font-semibold text-[#D97706] dark:text-[#E5A93C] shrink-0">
                        Rp{{ number_format($product->last_nego_deal_price, 0, ',', '.') }}
                    </span>
                </div>
            @endif

            <div class="product-card__status pt-2 flex items-center justify-between gap-2 text-xs text-[var(--text-secondary)]">
                @if ($product->sellerProfile)
                    <a href="{{ route('stores.show', $product->sellerProfile->store_slug) }}" class="truncate hover:text-[var(--text-primary)] transition">
                        {{ $product->sellerProfile->store_name }}
                    </a>
                @endif
                <span class="font-mono shrink-0">
                    @if ($product->reviews_count > 0)
                        &#9733; {{ number_format((float) $product->rating_avg, 2) }}
                    @endif
                </span>
            </div>
        </div>
    </div>
</article>
