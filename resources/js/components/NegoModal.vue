<script setup>
import { onMounted, onUnmounted, ref } from 'vue';
import axios from 'axios';

const props = defineProps({
    product: {
        type: Object,
        required: true,
    },
    endpoint: {
        type: String,
        required: true,
    },
    labels: {
        type: Object,
        required: true,
    },
});

const open = ref(false);
const offerPrice = ref(Math.max(1000, Math.round((props.product.price || 0) * 0.9 / 10000) * 10000));
const note = ref('');
const submitting = ref(false);
const errorMessage = ref('');
const successChatUrl = ref('');

function openHandler() {
    open.value = true;
    errorMessage.value = '';
}

function closeOnEscape(event) {
    if (event.key === 'Escape') {
        open.value = false;
    }
}

onMounted(() => {
    window.addEventListener('iem-open-nego', openHandler);
    window.addEventListener('keydown', closeOnEscape);
});

onUnmounted(() => {
    window.removeEventListener('iem-open-nego', openHandler);
    window.removeEventListener('keydown', closeOnEscape);
});

function formatRupiah(value) {
    return 'Rp' + Number(value || 0).toLocaleString('id-ID');
}

function getErrorMessage(err) {
    const status = err.response?.status;
    if (status >= 500) {
        return 'Terjadi gangguan saat memproses penawaran. Silakan coba lagi.';
    }

    return err.response?.data?.errors?.offer_price?.[0]
        || err.response?.data?.message
        || 'Gagal mengirim penawaran.';
}

async function submitOffer() {
    submitting.value = true;
    errorMessage.value = '';

    try {
        const response = await axios.post(
            props.endpoint,
            {
                offer_price: Number(offerPrice.value),
                quantity: 1,
                note: note.value || null,
            },
            { headers: { Accept: 'application/json' } }
        );

        successChatUrl.value = response.data?.data?.chat_url || '/chat';
    } catch (err) {
        errorMessage.value = getErrorMessage(err);
    } finally {
        submitting.value = false;
    }
}
</script>

<template>
    <div v-if="open" class="fixed inset-0 z-50 flex items-center justify-center overflow-y-auto bg-black/75 p-3 sm:p-4" @click.self="open = false">
        <div role="dialog" aria-modal="true" aria-labelledby="nego-modal-title" class="nego-dialog surface-card my-auto max-h-[calc(100dvh-1.5rem)] w-full max-w-md overflow-y-auto overscroll-contain p-4 sm:max-h-[90dvh] sm:p-6 space-y-4">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <h2 id="nego-modal-title" class="text-xl font-semibold">{{ labels.modal_title }}</h2>
                    <p class="mt-1 text-sm text-[var(--text-secondary)]">{{ product.name }}</p>
                </div>
                <button type="button" class="btn-secondary h-11 w-11 shrink-0 p-0 text-lg cursor-pointer" :aria-label="labels.close" @click="open = false">
                    &times;
                </button>
            </div>

            <div class="surface-elevated rounded-sm p-3 flex items-center justify-between gap-3 text-sm">
                <span class="text-[var(--text-secondary)]">Harga tertera</span>
                <span class="font-mono text-base font-semibold">{{ formatRupiah(product.price) }}</span>
            </div>

            <p class="text-sm text-[var(--text-secondary)]">
                {{ labels.max_rounds_hint.replace(':rounds', String(Math.min(3, Math.max(1, Number(product.max_nego_rounds) || 3)))) }}
            </p>

            <div v-if="errorMessage" class="rounded-lg border border-rose-500/40 bg-rose-500/10 px-3 py-2 text-xs text-rose-500">
                {{ errorMessage }}
            </div>

            <div v-if="successChatUrl" class="rounded-sm border border-emerald-500/40 bg-emerald-500/10 p-4 space-y-3 text-sm">
                <p class="font-semibold text-emerald-500">Penawaran terkirim ke penjual.</p>
                <a :href="successChatUrl" class="btn-accent block w-full py-2 text-center text-xs">
                    Buka Live Chat & Nego
                </a>
            </div>

            <form v-else class="space-y-4" @submit.prevent="submitOffer">
                <div>
                    <label class="block text-xs font-medium text-[var(--text-secondary)] mb-1">{{ labels.offer_label }}</label>
                    <input v-model="offerPrice" type="number" min="1000" step="10000" required class="input-field font-mono" />
                </div>

                <div>
                    <label class="block text-xs font-medium text-[var(--text-secondary)] mb-1">{{ labels.note_label }}</label>
                    <input v-model="note" type="text" maxlength="255" class="input-field" />
                </div>

                <button type="submit" :disabled="submitting" class="btn-accent w-full py-2.5 text-sm cursor-pointer">
                    {{ labels.submit_offer }}
                </button>
            </form>
        </div>
    </div>
</template>
