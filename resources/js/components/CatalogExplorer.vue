<script setup>
import { computed, reactive, ref } from 'vue';
import axios from 'axios';
import ProductCardItem from './ProductCardItem.vue';
import VisualSearchPanel from './VisualSearchPanel.vue';

const props = defineProps({
    initial: {
        type: Object,
        required: true,
    },
    apiUrl: {
        type: String,
        required: true,
    },
    visualSearchUrl: {
        type: String,
        required: true,
    },
    labels: {
        type: Object,
        required: true,
    },
});

const products = ref(props.initial.products || []);
const meta = ref(props.initial.meta || { current_page: 1, last_page: 1, total: 0 });
const categories = props.initial.categories || [];
const facets = props.initial.facets || {};

const filters = reactive({
    q: props.initial.filters?.q || '',
    category: props.initial.filters?.category || '',
    condition: props.initial.filters?.condition || '',
    completeness: props.initial.filters?.completeness || '',
    driver_type: props.initial.filters?.driver_type || '',
    connector_type: props.initial.filters?.connector_type || '',
    termination_type: props.initial.filters?.termination_type || '',
    brand: props.initial.filters?.brand || '',
    min_price: props.initial.filters?.min_price || '',
    max_price: props.initial.filters?.max_price || '',
    negotiable: Boolean(props.initial.filters?.negotiable),
    in_stock: Boolean(props.initial.filters?.in_stock),
    sort: props.initial.filters?.sort || 'featured',
});

const loading = ref(false);
const mobileFiltersOpen = ref(false);
let searchTimer = null;

const selectedParentSlug = computed(() => {
    for (const parent of categories) {
        if (parent.slug === filters.category) {
            return parent.slug;
        }
        for (const child of parent.children || []) {
            if (child.slug === filters.category) {
                return parent.slug;
            }
        }
    }
    return '';
});

const activeChildren = computed(() => {
    const parent = categories.find((c) => c.slug === selectedParentSlug.value);
    return parent?.children || [];
});

async function fetchProducts(page = 1) {
    loading.value = true;

    const params = { page };
    for (const [key, value] of Object.entries(filters)) {
        if (typeof value === 'boolean') {
            if (value) {
                params[key] = 1;
            }
        } else if (value !== '' && value !== null && value !== undefined) {
            params[key] = value;
        }
    }

    try {
        const response = await axios.get(props.apiUrl, {
            params,
            headers: { Accept: 'application/json' },
        });
        products.value = response.data?.data?.products || [];
        meta.value = response.data?.data?.meta || meta.value;

        const url = new URL(window.location.href);
        url.search = '';
        for (const [k, v] of Object.entries(params)) {
            if (k === 'page' && Number(v) === 1) continue;
            if (k === 'sort' && v === 'featured') continue;
            url.searchParams.set(k, String(v));
        }
        window.history.replaceState({}, '', url.toString());
    } finally {
        loading.value = false;
    }
}

function onSearchInput() {
    if (searchTimer) {
        clearTimeout(searchTimer);
    }
    searchTimer = setTimeout(() => fetchProducts(1), 260);
}

function selectCategory(slug) {
    filters.category = slug;
    fetchProducts(1);
}

function resetFilters() {
    filters.q = '';
    filters.category = '';
    filters.condition = '';
    filters.completeness = '';
    filters.driver_type = '';
    filters.connector_type = '';
    filters.termination_type = '';
    filters.brand = '';
    filters.min_price = '';
    filters.max_price = '';
    filters.negotiable = false;
    filters.in_stock = false;
    filters.sort = 'featured';
    fetchProducts(1);
}
</script>

<template>
    <div class="space-y-8">
        <VisualSearchPanel :endpoint="visualSearchUrl" :labels="labels" />

        <div class="catalog-toolbar surface-card p-4 sm:p-5 space-y-4">
            <div class="flex flex-col md:flex-row gap-3">
                <div class="flex-1">
                    <label for="catalog-search" class="sr-only">{{ labels.search_placeholder }}</label>
                    <input
                        id="catalog-search"
                        v-model="filters.q"
                        type="search"
                        :placeholder="labels.search_placeholder"
                        class="input-field"
                        @input="onSearchInput"
                    />
                </div>

                <div class="flex min-w-0 items-center gap-2">
                    <label for="catalog-sort" class="sr-only">{{ labels.sort.label }}</label>
                    <select id="catalog-sort" v-model="filters.sort" class="input-field min-w-0 flex-1 md:flex-none md:w-48" @change="fetchProducts(1)">
                        <option value="featured">{{ labels.sort.featured }}</option>
                        <option value="newest">{{ labels.sort.newest }}</option>
                        <option value="price_asc">{{ labels.sort.price_asc }}</option>
                        <option value="price_desc">{{ labels.sort.price_desc }}</option>
                        <option value="rating">{{ labels.sort.rating }}</option>
                        <option value="popular">{{ labels.sort.popular }}</option>
                    </select>

                    <button
                        type="button"
                        class="btn-secondary lg:hidden px-3.5 py-2.5 text-xs font-medium shrink-0 cursor-pointer"
                        :aria-expanded="mobileFiltersOpen ? 'true' : 'false'"
                        aria-controls="catalog-filter-panel"
                        @click="mobileFiltersOpen = !mobileFiltersOpen"
                    >
                        {{ mobileFiltersOpen ? labels.filters.hide : labels.filters.show }}
                    </button>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2 pb-1">
                <button
                    type="button"
                    class="min-h-11 px-3 py-2 rounded-lg text-xs transition cursor-pointer"
                    :class="filters.category === '' ? 'bg-[#E5A93C] text-[#0A0A0C] font-semibold' : 'surface-elevated text-[var(--text-secondary)] hover:text-[var(--text-primary)]'"
                    :aria-pressed="filters.category === '' ? 'true' : 'false'"
                    @click="selectCategory('')"
                >
                    {{ labels.all_categories }}
                </button>

                <button
                    v-for="cat in categories"
                    :key="cat.slug"
                    type="button"
                    class="min-h-11 px-3 py-2 rounded-lg text-xs transition cursor-pointer"
                    :class="selectedParentSlug === cat.slug ? 'bg-[#E5A93C] text-[#0A0A0C] font-semibold' : 'surface-elevated text-[var(--text-secondary)] hover:text-[var(--text-primary)]'"
                    :aria-pressed="selectedParentSlug === cat.slug ? 'true' : 'false'"
                    @click="selectCategory(cat.slug)"
                >
                    {{ cat.name }}
                </button>
            </div>

            <div v-if="activeChildren.length > 0" class="flex flex-wrap items-center gap-1.5 pt-1 border-t border-[var(--border-subtle)]">
                <button
                    v-for="child in activeChildren"
                    :key="child.slug"
                    type="button"
                    class="min-h-11 px-2.5 py-2 rounded-md text-[11px] font-mono transition cursor-pointer"
                    :class="filters.category === child.slug ? 'border border-[#E5A93C] bg-[#E5A93C]/20 text-[#E5A93C]' : 'surface-elevated text-[var(--text-secondary)] hover:text-[var(--text-primary)]'"
                    :aria-pressed="filters.category === child.slug ? 'true' : 'false'"
                    @click="selectCategory(child.slug)"
                >
                    {{ child.name }}
                </button>
            </div>
        </div>

        <div class="grid gap-6 lg:grid-cols-12 items-start">
            <aside
                id="catalog-filter-panel"
                class="catalog-filter-panel lg:col-span-3 surface-card p-4 sm:p-5 space-y-5"
                :class="mobileFiltersOpen ? 'block' : 'hidden lg:block'"
            >
                <div class="flex items-center justify-between">
                    <h2 class="text-sm font-semibold">{{ labels.filters.title }}</h2>
                    <button type="button" class="min-h-11 px-2 text-sm font-medium text-[#D97706] dark:text-[#E5A93C] hover:underline cursor-pointer" @click="resetFilters">
                        {{ labels.filters.reset }}
                    </button>
                </div>

                <div>
                    <label for="filter-condition" class="block text-xs font-medium text-[var(--text-secondary)] mb-1">{{ labels.filters.condition }}</label>
                    <select id="filter-condition" v-model="filters.condition" class="input-field" @change="fetchProducts(1)">
                        <option value="">{{ labels.all_options }}</option>
                        <option value="new">{{ labels.conditions.new }}</option>
                        <option value="open_box">{{ labels.conditions.open_box }}</option>
                        <option value="used">{{ labels.conditions.used }}</option>
                    </select>
                </div>

                <div>
                    <label for="filter-completeness" class="block text-xs font-medium text-[var(--text-secondary)] mb-1">{{ labels.filters.completeness }}</label>
                    <select id="filter-completeness" v-model="filters.completeness" class="input-field" @change="fetchProducts(1)">
                        <option value="">{{ labels.all_options }}</option>
                        <option value="fullset">{{ labels.completeness.fullset }}</option>
                        <option value="open_box_partial">{{ labels.completeness.open_box_partial }}</option>
                        <option value="unit_only">{{ labels.completeness.unit_only }}</option>
                    </select>
                </div>

                <div>
                    <label for="filter-driver" class="block text-xs font-medium text-[var(--text-secondary)] mb-1">{{ labels.filters.driver_type }}</label>
                    <select id="filter-driver" v-model="filters.driver_type" class="input-field" @change="fetchProducts(1)">
                        <option value="">{{ labels.all_options }}</option>
                        <option v-for="dt in facets.driver_types" :key="dt" :value="dt">{{ dt }}</option>
                    </select>
                </div>

                <div class="grid grid-cols-2 gap-2">
                    <div>
                        <label for="filter-connector" class="block text-xs font-medium text-[var(--text-secondary)] mb-1">{{ labels.filters.connector_type }}</label>
                        <select id="filter-connector" v-model="filters.connector_type" class="input-field" @change="fetchProducts(1)">
                            <option value="">{{ labels.all_options }}</option>
                            <option v-for="ct in facets.connector_types" :key="ct" :value="ct">{{ ct }}</option>
                        </select>
                    </div>
                    <div>
                        <label for="filter-termination" class="block text-xs font-medium text-[var(--text-secondary)] mb-1">{{ labels.filters.termination_type }}</label>
                        <select id="filter-termination" v-model="filters.termination_type" class="input-field" @change="fetchProducts(1)">
                            <option value="">{{ labels.all_options }}</option>
                            <option v-for="tt in facets.termination_types" :key="tt" :value="tt">{{ tt }}</option>
                        </select>
                    </div>
                </div>

                <div>
                    <label for="filter-brand" class="block text-xs font-medium text-[var(--text-secondary)] mb-1">{{ labels.filters.brand }}</label>
                    <select id="filter-brand" v-model="filters.brand" class="input-field" @change="fetchProducts(1)">
                        <option value="">{{ labels.all_options }}</option>
                        <option v-for="b in facets.brands" :key="b" :value="b">{{ b }}</option>
                    </select>
                </div>

                <div class="grid grid-cols-2 gap-2">
                    <div>
                        <label for="filter-min-price" class="block text-xs font-medium text-[var(--text-secondary)] mb-1">{{ labels.filters.min_price }}</label>
                        <input id="filter-min-price" v-model="filters.min_price" type="number" min="0" step="50000" class="input-field font-mono" @change="fetchProducts(1)" />
                    </div>
                    <div>
                        <label for="filter-max-price" class="block text-xs font-medium text-[var(--text-secondary)] mb-1">{{ labels.filters.max_price }}</label>
                        <input id="filter-max-price" v-model="filters.max_price" type="number" min="0" step="50000" class="input-field font-mono" @change="fetchProducts(1)" />
                    </div>
                </div>

                <div class="space-y-2 pt-1">
                    <label class="flex min-h-11 items-center gap-2 text-xs text-[var(--text-secondary)] cursor-pointer">
                        <input v-model="filters.negotiable" type="checkbox" class="accent-[#E5A93C]" @change="fetchProducts(1)" />
                        <span>{{ labels.filters.negotiable_only }}</span>
                    </label>
                    <label class="flex min-h-11 items-center gap-2 text-xs text-[var(--text-secondary)] cursor-pointer">
                        <input v-model="filters.in_stock" type="checkbox" class="accent-[#E5A93C]" @change="fetchProducts(1)" />
                        <span>{{ labels.filters.in_stock_only }}</span>
                    </label>
                </div>
            </aside>

            <div class="lg:col-span-9 space-y-4">
                <div class="flex min-h-11 items-center justify-between border-b border-[var(--border-subtle)] pb-2 text-sm text-[var(--text-secondary)]" aria-live="polite">
                    <span class="font-mono">{{ labels.results_count.replace(':count', String(meta.total || 0)) }}</span>
                    <span v-if="loading" class="text-[#E5A93C] font-mono">{{ labels.loading }}</span>
                </div>

                <div v-if="products.length > 0" class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3" :aria-busy="loading ? 'true' : 'false'">
                    <ProductCardItem
                        v-for="item in products"
                        :key="item.id"
                        :product="item"
                        :labels="labels"
                    />
                </div>
                <div v-else class="surface-card p-8 text-center text-base text-[var(--text-secondary)]" role="status">
                    {{ labels.no_results }}
                </div>

                <div v-if="meta.last_page > 1" class="flex items-center justify-center gap-2 pt-2">
                    <button
                        v-for="pageNumber in meta.last_page"
                        :key="pageNumber"
                        type="button"
                        class="min-h-11 min-w-11 px-3 py-2 rounded-lg text-xs font-mono transition cursor-pointer"
                        :class="pageNumber === meta.current_page ? 'bg-[#E5A93C] text-[#0A0A0C] font-bold' : 'btn-secondary'"
                        @click="fetchProducts(pageNumber)"
                    >
                        {{ pageNumber }}
                    </button>
                </div>
            </div>
        </div>
    </div>
</template>
