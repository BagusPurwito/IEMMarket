<script setup>
const props = defineProps({
    product: {
        type: Object,
        required: true,
    },
    labels: {
        type: Object,
        required: true,
    },
});

function formatRupiah(value) {
    return 'Rp' + Number(value || 0).toLocaleString('id-ID');
}

function conditionText(code) {
    return props.labels.conditions?.[code] || code;
}

function completenessText(code) {
    return props.labels.completeness?.[code] || code;
}
</script>

<template>
    <article class="product-card group surface-card overflow-hidden flex flex-col transition duration-200 hover:-translate-y-0.5 hover:border-[#E5A93C]/50">
        <a :href="product.url" class="product-card__media relative block aspect-[4/3] overflow-hidden">
            <img
                v-if="product.image_url"
                :src="product.image_url"
                :alt="product.name"
                loading="lazy"
                class="h-full w-full object-cover transition-transform duration-300 group-hover:scale-[1.03]"
            />
            <div v-else class="flex h-full w-full items-center justify-center text-xs font-mono text-[var(--text-secondary)]">
                IEMMARKET
            </div>

            <div class="absolute inset-x-0 bottom-0 flex flex-wrap gap-1.5 border-t border-white/10 bg-black/80 px-3 py-2">
                <span class="rounded-sm border border-white/20 px-2 py-0.5 text-[11px] font-medium text-[#F4F4F6]">
                    {{ conditionText(product.condition) }}
                </span>
                <span class="rounded-sm border border-[#E5A93C]/60 px-2 py-0.5 text-[11px] font-mono text-[#F4C978]">
                    {{ completenessText(product.completeness) }}
                </span>
                <span v-if="product.is_negotiable" class="ml-auto self-center text-[11px] font-semibold text-[#F4C978]">{{ labels.nego_badge }}</span>
            </div>

            <span
                v-if="typeof product.similarity_percent === 'number'"
                class="absolute bottom-2.5 right-2.5 rounded-md bg-[#E5A93C] px-2 py-0.5 text-[11px] font-mono font-bold text-[#0A0A0C]"
            >
                {{ product.similarity_percent }}%
            </span>
        </a>

        <div class="product-card__details flex flex-1 flex-col p-4 space-y-2.5">
            <div class="flex items-center justify-between gap-2 text-xs text-[var(--text-secondary)]">
                <span class="truncate font-medium">{{ product.category?.name || product.brand }}</span>
                <span v-if="product.driver_type" class="font-mono text-xs shrink-0">
                    {{ product.driver_type }}
                </span>
            </div>

            <a :href="product.url" class="font-semibold text-base leading-snug line-clamp-2 hover:text-[#E5A93C] transition">
                {{ product.name }}
            </a>

            <div class="flex min-h-6 flex-wrap gap-x-2 gap-y-1 font-mono text-xs text-[var(--text-secondary)]">
                <span v-if="product.connector_type && product.connector_type !== 'N/A'">{{ product.connector_type }}</span>
                <span v-if="product.termination_type && product.termination_type !== 'N/A'">{{ product.termination_type }}</span>
                <span v-if="product.impedance_ohm && product.impedance_ohm !== 'N/A'">{{ product.impedance_ohm }} Ω</span>
            </div>

            <div class="pt-1 mt-auto space-y-2">
                <div class="flex flex-wrap items-baseline justify-between gap-x-2 gap-y-1">
                    <span class="shrink-0 whitespace-nowrap font-mono text-sm font-bold text-[var(--text-primary)] sm:text-base">
                        {{ formatRupiah(product.price) }}
                    </span>
                    <span v-if="product.stock > 0" class="text-xs text-[var(--text-secondary)]">
                        {{ labels.stock_left.replace(':count', String(product.stock)) }}
                    </span>
                    <span v-else class="text-xs text-rose-500">
                        {{ labels.out_of_stock }}
                    </span>
                </div>

                <div
                    v-if="product.last_nego_deal_price"
                    class="rounded-sm border border-[#E5A93C]/35 bg-[#E5A93C]/10 px-2.5 py-1.5 text-xs flex items-center justify-between gap-2"
                >
                    <span class="text-[var(--text-secondary)] truncate">{{ labels.last_nego_deal }}</span>
                    <span class="font-mono font-semibold text-[#D97706] dark:text-[#E5A93C] shrink-0">
                        {{ formatRupiah(product.last_nego_deal_price) }}
                    </span>
                </div>

                <div class="product-card__status pt-2 flex items-center justify-between gap-2 text-xs text-[var(--text-secondary)]">
                    <a v-if="product.seller" :href="product.store_url" class="truncate hover:text-[var(--text-primary)] transition">
                        {{ product.seller.store_name }}
                    </a>
                    <span class="font-mono shrink-0">
                        <template v-if="product.reviews_count > 0">
                            &#9733; {{ product.rating_avg }}
                        </template>
                    </span>
                </div>
            </div>
        </div>
    </article>
</template>
