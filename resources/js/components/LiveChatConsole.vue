<script setup>
import { onMounted, onUnmounted, reactive, ref } from 'vue';
import axios from 'axios';

const props = defineProps({
    initial: {
        type: Object,
        required: true,
    },
    currentUserId: {
        type: Number,
        required: true,
    },
    messagesUrl: {
        type: String,
        required: true,
    },
    labels: {
        type: Object,
        required: true,
    },
});

const conversation = ref(props.initial.conversation);
const messages = ref(props.initial.messages || []);
const negotiations = ref(props.initial.negotiations || []);
const draft = ref('');
const sending = ref(false);
const actionError = ref('');
const counterInputs = reactive({});

let pollHandle = null;

function formatRupiah(value) {
    return 'Rp' + Number(value || 0).toLocaleString('id-ID');
}

function getActionError(err, fallback) {
    if (err.response?.status >= 500) {
        return 'Terjadi gangguan saat memproses nego. Silakan coba lagi.';
    }

    return err.response?.data?.message || fallback;
}

async function refreshThread() {
    try {
        const response = await axios.get(props.messagesUrl, { headers: { Accept: 'application/json' } });
        if (response.data?.data) {
            messages.value = response.data.data.messages || [];
            negotiations.value = response.data.data.negotiations || [];
        }
    } catch {
        // Silent retry on next poll tick.
    }
}

async function sendTextMessage() {
    const body = draft.value.trim();
    if (!body || sending.value) {
        return;
    }

    sending.value = true;
    actionError.value = '';

    try {
        const response = await axios.post(
            props.messagesUrl,
            { body },
            { headers: { Accept: 'application/json' } }
        );
        if (response.data?.data) {
            messages.value.push(response.data.data);
            draft.value = '';
        }
    } catch (err) {
        actionError.value = err.response?.data?.message || 'Gagal mengirim pesan.';
    } finally {
        sending.value = false;
    }
}

async function acceptNegotiation(negoId) {
    actionError.value = '';
    try {
        await axios.post(`/api/negotiations/${negoId}/accept`, {}, { headers: { Accept: 'application/json' } });
        await refreshThread();
    } catch (err) {
        actionError.value = getActionError(err, 'Gagal menerima deal.');
    }
}

async function rejectNegotiation(negoId) {
    actionError.value = '';
    try {
        await axios.post(`/api/negotiations/${negoId}/reject`, {}, { headers: { Accept: 'application/json' } });
        await refreshThread();
    } catch (err) {
        actionError.value = getActionError(err, 'Gagal menolak penawaran.');
    }
}

async function sendCounterOffer(negoId) {
    actionError.value = '';
    const amount = Number(counterInputs[negoId] || 0);
    if (!amount) {
        return;
    }
    try {
        await axios.post(
            `/api/negotiations/${negoId}/counter`,
            { counter_price: amount },
            { headers: { Accept: 'application/json' } }
        );
        counterInputs[negoId] = '';
        await refreshThread();
    } catch (err) {
        actionError.value = err.response?.status >= 500
            ? 'Terjadi gangguan saat memproses nego. Silakan coba lagi.'
            : err.response?.data?.errors?.counter_price?.[0]
                || err.response?.data?.message
                || 'Gagal mengirim counter-offer.';
    }
}

onMounted(() => {
    pollHandle = setInterval(refreshThread, 4000);
});

onUnmounted(() => {
    if (pollHandle) {
        clearInterval(pollHandle);
    }
});
</script>

<template>
    <div class="flex h-[min(70vh,620px)] min-h-[420px] flex-col md:h-[620px]">
        <div class="flex items-center justify-between gap-2 border-b border-[var(--border-subtle)] p-3 sm:gap-3 sm:p-4">
            <div class="min-w-0">
                <h2 class="truncate font-bold text-base">{{ conversation.peer_name }}</h2>
                <a v-if="conversation.product" :href="conversation.product.url" class="line-clamp-2 break-words text-xs text-[#D97706] dark:text-[#E5A93C] hover:underline">
                    {{ conversation.product.name }} ({{ formatRupiah(conversation.product.price) }})
                </a>
            </div>
            <a :href="conversation.store_url" class="btn-secondary shrink-0 px-3 py-1.5 text-xs">Storefront</a>
        </div>

        <div v-if="negotiations.length > 0" class="border-b border-[var(--border-subtle)] p-3 space-y-2 max-h-52 overflow-y-auto bg-[var(--bg-elevated)]/60">
            <div v-for="nego in negotiations" :key="nego.id" class="surface-card p-3 text-sm space-y-2">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <span class="font-semibold">{{ nego.product_name }}</span>
                    <span class="font-mono px-2 py-0.5 rounded bg-[#E5A93C]/20 text-[#D97706] dark:text-[#E5A93C]">
                        {{ nego.status.toUpperCase() }} ({{ nego.round_count }}/{{ nego.max_rounds }})
                    </span>
                </div>

                <div class="flex flex-wrap gap-4 font-mono">
                    <span>Tawar: {{ formatRupiah(nego.buyer_offer_price) }}</span>
                    <span v-if="nego.seller_counter_price">Counter: {{ formatRupiah(nego.seller_counter_price) }}</span>
                    <span v-if="nego.locked_price" class="text-emerald-500 font-bold">Locked: {{ formatRupiah(nego.locked_price) }}</span>
                </div>

                <div v-if="nego.can_accept || nego.can_counter || nego.can_reject" class="flex flex-wrap items-center gap-2 pt-1">
                    <button v-if="nego.can_accept" type="button" class="btn-accent px-3 py-1 text-xs cursor-pointer" @click="acceptNegotiation(nego.id)">
                        {{ labels.accept }}
                    </button>

                    <div v-if="nego.can_counter" class="flex items-center gap-1.5">
                        <input
                            v-model="counterInputs[nego.id]"
                            type="number"
                            min="1000"
                            step="10000"
                            placeholder="Counter IDR"
                            class="input-field !py-1 !px-2 w-32 font-mono text-xs"
                        />
                        <button type="button" class="btn-secondary px-3 py-1 text-xs cursor-pointer" @click="sendCounterOffer(nego.id)">
                            {{ labels.counter_submit }}
                        </button>
                    </div>

                    <button v-if="nego.can_reject" type="button" class="btn-secondary px-3 py-1 text-xs text-rose-500 cursor-pointer" @click="rejectNegotiation(nego.id)">
                        {{ labels.reject }}
                    </button>
                </div>
            </div>
        </div>

        <div class="min-h-0 flex-1 space-y-3 overflow-y-auto p-3 sm:p-4">
            <div
                v-for="msg in messages"
                :key="msg.id"
                class="flex flex-col"
                :class="msg.sender_id === currentUserId ? 'items-end' : 'items-start'"
            >
                <div
                    class="chat-message max-w-[80%] rounded-sm px-4 py-2.5 text-sm space-y-1"
                    :class="msg.sender_id === currentUserId
                        ? 'bg-[#E5A93C] text-[#0A0A0C]'
                        : 'surface-elevated text-[var(--text-primary)]'"
                >
                    <p class="text-xs font-semibold opacity-80">{{ msg.sender_name }} &middot; {{ msg.created_at }}</p>
                    <p class="whitespace-pre-line break-words">{{ msg.body }}</p>
                </div>
            </div>
        </div>

        <div v-if="actionError" class="px-4 py-2 text-xs text-rose-500 border-t border-[var(--border-subtle)]">
            {{ actionError }}
        </div>

        <form class="flex gap-2 border-t border-[var(--border-subtle)] p-2 sm:p-3" @submit.prevent="sendTextMessage">
            <label for="chat-message-input" class="sr-only">{{ labels.send_placeholder }}</label>
            <input
                id="chat-message-input"
                v-model="draft"
                type="text"
                maxlength="1500"
                :placeholder="labels.send_placeholder"
                class="input-field min-w-0 flex-1"
            />
            <button type="submit" :disabled="sending" class="btn-accent shrink-0 px-4 py-2 text-xs cursor-pointer sm:px-5">
                {{ labels.send_button }}
            </button>
        </form>
    </div>
</template>
