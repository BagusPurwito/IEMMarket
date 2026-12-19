<script setup>
import { ref } from 'vue';
import axios from 'axios';
import ProductCardItem from './ProductCardItem.vue';

const props = defineProps({
    endpoint: {
        type: String,
        required: true,
    },
    labels: {
        type: Object,
        required: true,
    },
});

const fileInput = ref(null);
const previewUrl = ref('');
const searching = ref(false);
const errorMessage = ref('');
const matches = ref([]);
const querySignature = ref(null);
const hasSearched = ref(false);

async function handleFileSelect(event) {
    const file = event.target.files?.[0];
    if (!file) {
        return;
    }

    errorMessage.value = '';
    previewUrl.value = URL.createObjectURL(file);
    searching.value = true;
    hasSearched.value = false;

    const formData = new FormData();
    formData.append('image', file);

    try {
        const response = await axios.post(props.endpoint, formData, {
            headers: {
                Accept: 'application/json',
            },
        });

        matches.value = response.data?.data?.matches || [];
        querySignature.value = response.data?.data?.query_signature || null;
        hasSearched.value = true;
    } catch (err) {
        errorMessage.value = err.response?.data?.message
            || err.response?.data?.errors?.image?.[0]
            || 'Visual search failed.';
        matches.value = [];
    } finally {
        searching.value = false;
    }
}

function clearResults() {
    if (previewUrl.value) {
        URL.revokeObjectURL(previewUrl.value);
    }
    previewUrl.value = '';
    matches.value = [];
    querySignature.value = null;
    errorMessage.value = '';
    hasSearched.value = false;
    if (fileInput.value) {
        fileInput.value.value = '';
    }
}
</script>

<template>
    <section class="surface-card rounded-2xl p-4 sm:p-5 space-y-4">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div class="space-y-1">
                <h2 class="text-sm font-semibold flex items-center gap-2">
                    <span class="inline-block h-2 w-2 rounded-full bg-[#E5A93C]"></span>
                    <span>{{ labels.visual_search_title }}</span>
                </h2>
                <p class="text-xs text-[var(--text-secondary)]">
                    {{ labels.visual_search_desc }}
                </p>
            </div>

            <div class="flex min-w-0 flex-wrap items-center gap-2 sm:shrink-0">
                <label class="btn-secondary inline-flex min-h-11 flex-1 items-center justify-center px-3 py-2 text-center text-xs font-medium cursor-pointer sm:flex-none sm:px-4">
                    <input
                        ref="fileInput"
                        type="file"
                        accept="image/jpeg,image/png,image/webp"
                        class="sr-only"
                        @change="handleFileSelect"
                    />
                    <span>{{ searching ? labels.visual_search_searching : labels.visual_search_button }}</span>
                </label>

                <button
                    v-if="hasSearched || previewUrl"
                    type="button"
                    class="btn-secondary min-h-11 px-3 py-2 text-xs cursor-pointer"
                    @click="clearResults"
                >
                    {{ labels.visual_search_clear }}
                </button>
            </div>
        </div>

        <div v-if="errorMessage" class="rounded-lg border border-rose-500/40 bg-rose-500/10 px-3 py-2 text-xs text-rose-500">
            {{ errorMessage }}
        </div>

        <div v-if="hasSearched" class="space-y-4 pt-2 border-t border-[var(--border-subtle)]">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div class="flex items-center gap-3">
                    <img
                        v-if="previewUrl"
                        :src="previewUrl"
                        alt="Query"
                        class="h-10 w-10 rounded-lg object-cover border border-[var(--border-subtle)]"
                    />
                    <div class="text-xs">
                        <p class="font-semibold">{{ labels.visual_search_matches }}</p>
                        <p v-if="querySignature" class="font-mono text-[11px] text-[var(--text-secondary)] flex items-center gap-1.5">
                            <span
                                class="inline-block h-2.5 w-2.5 rounded-sm border border-white/20"
                                :style="{ backgroundColor: querySignature.dominant_color_hex }"
                            ></span>
                            <span>{{ querySignature.dominant_color_hex }} &middot; ratio {{ querySignature.aspect_ratio }}</span>
                        </p>
                    </div>
                </div>
            </div>

            <div v-if="matches.length > 0" class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <ProductCardItem
                    v-for="item in matches"
                    :key="item.id"
                    :product="item"
                    :labels="labels"
                />
            </div>
            <p v-else class="text-xs text-[var(--text-secondary)]">
                {{ labels.visual_search_empty }}
            </p>
        </div>
    </section>
</template>
