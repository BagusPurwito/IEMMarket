<script setup>
import { computed, reactive, ref } from 'vue';
import axios from 'axios';

const props = defineProps({
    initial: {
        type: Object,
        required: true,
    },
    shippingUrl: {
        type: String,
        required: true,
    },
    voucherUrl: {
        type: String,
        required: true,
    },
    addressUrl: {
        type: String,
        required: true,
    },
    checkoutUrl: {
        type: String,
        required: true,
    },
    labels: {
        type: Object,
        required: true,
    },
});

const addresses = ref(props.initial.addresses || []);
const sellerGroups = ref(props.initial.seller_groups || []);
const paymentMethods = ref(props.initial.payment_methods || []);

const defaultAddr = addresses.value.find((a) => a.is_default) || addresses.value[0];
const selectedAddressId = ref(defaultAddr ? defaultAddr.id : null);
const selectedPaymentCode = ref(paymentMethods.value[0]?.code || 'bca_va');

const selectedCouriers = reactive({});
const buyerNotes = reactive({});

for (const group of sellerGroups.value) {
    const firstRate = group.rates?.[0];
    selectedCouriers[group.seller_profile_id] = firstRate
        ? `${firstRate.courier_code}|${firstRate.courier_service}`
        : 'jne|REG';
}

const voucherCode = ref('');
const appliedVoucher = ref(null);
const voucherMessage = ref('');
const voucherError = ref('');

const showNewAddress = ref(addresses.value.length === 0);
const newAddress = reactive({
    label: 'Rumah',
    recipient_name: '',
    recipient_phone: '',
    province_name: '',
    city_name: '',
    district: '',
    postal_code: '',
    full_address: '',
    is_default: true,
});

const submitting = ref(false);
const submitError = ref('');

function formatRupiah(value) {
    return 'Rp' + Number(value || 0).toLocaleString('id-ID');
}

function selectedRateFor(group) {
    const chosen = selectedCouriers[group.seller_profile_id] || '';
    const [code, svc] = chosen.split('|');
    return (group.rates || []).find((r) => r.courier_code === code && r.courier_service === svc)
        || group.rates?.[0]
        || { cost: 0 };
}

const totalSubtotal = computed(() =>
    sellerGroups.value.reduce((sum, g) => sum + Number(g.subtotal || 0), 0)
);

const totalShipping = computed(() =>
    sellerGroups.value.reduce((sum, g) => sum + Number(selectedRateFor(g).cost || 0), 0)
);

const totalDiscount = computed(() => Number(appliedVoucher.value?.total_discount || 0));

const serviceFee = computed(() => {
    const method = paymentMethods.value.find((m) => m.code === selectedPaymentCode.value);
    return Number(method?.fee || 0);
});

const grandTotal = computed(() =>
    Math.max(0, totalSubtotal.value + totalShipping.value - totalDiscount.value + serviceFee.value)
);

async function refreshShippingRates() {
    if (!selectedAddressId.value) {
        return;
    }
    for (const group of sellerGroups.value) {
        const response = await axios.post(
            props.shippingUrl,
            {
                seller_profile_id: group.seller_profile_id,
                address_id: selectedAddressId.value,
            },
            { headers: { Accept: 'application/json' } }
        );
        const rates = response.data?.data?.rates || [];
        group.rates = rates;
        if (rates.length > 0) {
            selectedCouriers[group.seller_profile_id] = `${rates[0].courier_code}|${rates[0].courier_service}`;
        }
    }
}

async function applyVoucher() {
    voucherError.value = '';
    voucherMessage.value = '';
    if (!voucherCode.value.trim()) {
        appliedVoucher.value = null;
        return;
    }
    try {
        const response = await axios.post(
            props.voucherUrl,
            { voucher_code: voucherCode.value.trim() },
            { headers: { Accept: 'application/json' } }
        );
        appliedVoucher.value = response.data?.data || null;
        voucherMessage.value = appliedVoucher.value?.message || '';
    } catch (err) {
        appliedVoucher.value = null;
        voucherError.value = err.response?.data?.message || props.labels.voucher_invalid;
    }
}

async function saveNewAddress() {
    submitError.value = '';
    try {
        const response = await axios.post(props.addressUrl, newAddress, {
            headers: { Accept: 'application/json' },
        });
        const created = response.data?.data;
        if (created) {
            addresses.value.unshift(created);
            selectedAddressId.value = created.id;
            showNewAddress.value = false;
            await refreshShippingRates();
        }
    } catch (err) {
        submitError.value = err.response?.data?.message || 'Gagal menyimpan alamat.';
    }
}

async function placeOrder() {
    if (submitting.value || !selectedAddressId.value) {
        return;
    }

    submitting.value = true;
    submitError.value = '';

    const couriersPayload = {};
    for (const group of sellerGroups.value) {
        const [courier_code, courier_service] = (selectedCouriers[group.seller_profile_id] || 'jne|REG').split('|');
        couriersPayload[group.seller_profile_id] = { courier_code, courier_service };
    }

    try {
        const response = await axios.post(
            props.checkoutUrl,
            {
                idempotency_key: props.initial.idempotency_key,
                address_id: selectedAddressId.value,
                payment_method_code: selectedPaymentCode.value,
                voucher_code: appliedVoucher.value?.code || null,
                couriers: couriersPayload,
                buyer_notes: buyerNotes,
            },
            { headers: { Accept: 'application/json' } }
        );

        window.location.href = response.data?.data?.redirect_url || '/orders';
    } catch (err) {
        submitError.value = err.response?.data?.message || 'Checkout gagal. Periksa kembali pesanan Anda.';
    } finally {
        submitting.value = false;
    }
}
</script>

<template>
    <div class="grid gap-6 lg:grid-cols-12 items-start">
        <div class="lg:col-span-8 space-y-6">
            <section class="surface-card p-4 sm:p-6 space-y-4">
                <div class="flex items-center justify-between gap-3">
                    <h2 class="text-base font-bold">{{ labels.address_section }}</h2>
                    <button type="button" class="text-xs text-[#D97706] dark:text-[#E5A93C] hover:underline cursor-pointer" @click="showNewAddress = !showNewAddress">
                        {{ labels.add_new_address }}
                    </button>
                </div>

                <div v-if="addresses.length > 0" class="space-y-2.5">
                    <label
                        v-for="addr in addresses"
                        :key="addr.id"
                        class="surface-elevated rounded-sm p-3.5 flex items-start gap-3 cursor-pointer"
                        :class="selectedAddressId === addr.id ? 'border-[#E5A93C]' : ''"
                    >
                        <input
                            v-model="selectedAddressId"
                            type="radio"
                            :value="addr.id"
                            class="mt-1 accent-[#E5A93C]"
                            @change="refreshShippingRates"
                        />
                        <div class="min-w-0 text-xs space-y-0.5">
                            <p class="break-words font-semibold text-sm">{{ addr.label }} &middot; {{ addr.recipient_name }} ({{ addr.recipient_phone }})</p>
                            <p class="break-words text-[var(--text-secondary)]">{{ addr.formatted }}</p>
                        </div>
                    </label>
                </div>

                <form v-if="showNewAddress" class="surface-elevated rounded-sm p-3 sm:p-4 space-y-3" @submit.prevent="saveNewAddress">
                    <div class="grid gap-3 sm:grid-cols-2">
                        <label class="block space-y-1 text-sm text-[var(--text-secondary)]">Label alamat<input v-model="newAddress.label" type="text" placeholder="Rumah atau kantor" required class="input-field text-[var(--text-primary)]" /></label>
                        <label class="block space-y-1 text-sm text-[var(--text-secondary)]">Kode pos<input v-model="newAddress.postal_code" type="text" placeholder="Kode pos" required class="input-field font-mono text-[var(--text-primary)]" /></label>
                    </div>
                    <div class="grid gap-3 sm:grid-cols-2">
                        <label class="block space-y-1 text-sm text-[var(--text-secondary)]">Nama penerima<input v-model="newAddress.recipient_name" type="text" placeholder="Nama lengkap" required class="input-field text-[var(--text-primary)]" /></label>
                        <label class="block space-y-1 text-sm text-[var(--text-secondary)]">Telepon penerima<input v-model="newAddress.recipient_phone" type="text" placeholder="Nomor telepon" required class="input-field text-[var(--text-primary)]" /></label>
                    </div>
                    <div class="grid gap-3 sm:grid-cols-3">
                        <label class="block space-y-1 text-sm text-[var(--text-secondary)]">Provinsi<input v-model="newAddress.province_name" type="text" placeholder="Provinsi" required class="input-field text-[var(--text-primary)]" /></label>
                        <label class="block space-y-1 text-sm text-[var(--text-secondary)]">Kota / kabupaten<input v-model="newAddress.city_name" type="text" placeholder="Kota / kabupaten" required class="input-field text-[var(--text-primary)]" /></label>
                        <label class="block space-y-1 text-sm text-[var(--text-secondary)]">Kecamatan<input v-model="newAddress.district" type="text" placeholder="Kecamatan" class="input-field text-[var(--text-primary)]" /></label>
                    </div>
                    <label class="block space-y-1 text-sm text-[var(--text-secondary)]">Alamat lengkap<textarea v-model="newAddress.full_address" rows="2" placeholder="Jalan, nomor bangunan, patokan" required class="input-field text-[var(--text-primary)]"></textarea></label>
                    <button type="submit" class="btn-secondary px-4 py-2 text-xs font-medium cursor-pointer">
                        Simpan & Pakai Alamat
                    </button>
                </form>
            </section>

            <section v-for="group in sellerGroups" :key="group.seller_profile_id" class="surface-card p-4 sm:p-6 space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-[var(--border-subtle)] pb-3">
                    <div>
                        <h3 class="font-bold text-sm">{{ group.store_name }}</h3>
                        <p class="text-xs text-[var(--text-secondary)] font-mono">
                            {{ group.origin_city_name }} &middot; {{ group.weight_grams }} g
                        </p>
                    </div>
                    <span class="font-mono text-sm font-bold">{{ formatRupiah(group.subtotal) }}</span>
                </div>

                <div class="space-y-3">
                    <div v-for="item in group.items" :key="item.product_id" class="flex min-w-0 items-start justify-between gap-2 text-xs">
                        <div class="min-w-0">
                            <p class="break-words font-semibold text-sm">{{ item.name }}</p>
                            <p class="font-mono text-[var(--text-secondary)]">
                                {{ item.quantity }} x {{ formatRupiah(item.unit_price) }}
                                <span v-if="item.pricing_type === 'negotiated'" class="text-[#E5A93C]">(Nego Terkunci)</span>
                            </p>
                        </div>
                        <span class="shrink-0 whitespace-nowrap font-mono font-semibold">{{ formatRupiah(item.line_total) }}</span>
                    </div>
                </div>

                <div class="grid min-w-0 gap-3 pt-2 border-t border-[var(--border-subtle)] sm:grid-cols-2">
                    <div>
                        <label class="block text-sm font-medium text-[var(--text-secondary)] mb-1">{{ labels.shipping_section }} · {{ group.weight_grams }} g</label>
                        <select v-model="selectedCouriers[group.seller_profile_id]" class="input-field font-mono text-xs">
                            <option v-for="rate in group.rates" :key="rate.courier_code + rate.courier_service" :value="rate.courier_code + '|' + rate.courier_service">
                                {{ rate.courier_name }} {{ rate.courier_service }} ({{ rate.etd }}) — {{ formatRupiah(rate.cost) }}
                            </option>
                        </select>
                        <p class="mt-1 text-sm text-[var(--text-secondary)]">Ongkir: <span class="font-mono font-medium text-[var(--text-primary)]">{{ formatRupiah(selectedRateFor(group).cost) }}</span></p>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-[var(--text-secondary)] mb-1">Catatan untuk toko</label>
                        <input v-model="buyerNotes[group.seller_profile_id]" type="text" maxlength="500" placeholder="Opsional" class="input-field" />
                    </div>
                </div>
            </section>
        </div>

        <aside class="lg:col-span-4 space-y-6">
            <section class="surface-card p-4 sm:p-6 space-y-4">
                <h2 class="text-base font-bold">{{ labels.voucher_section }}</h2>
                <div class="flex min-w-0 flex-wrap gap-2 sm:flex-nowrap">
                    <input v-model="voucherCode" type="text" :placeholder="labels.voucher_placeholder" class="input-field min-w-0 flex-1 font-mono uppercase" />
                    <button type="button" class="btn-secondary min-h-11 shrink-0 px-4 py-2 text-xs font-medium cursor-pointer" @click="applyVoucher">
                        {{ labels.apply_voucher }}
                    </button>
                </div>
                <p v-if="voucherMessage" class="text-xs text-emerald-500">{{ voucherMessage }}</p>
                <p v-if="voucherError" class="text-xs text-rose-500">{{ voucherError }}</p>
            </section>

            <section class="surface-card p-4 sm:p-6 space-y-4">
                <h2 class="text-base font-bold">{{ labels.payment_section }}</h2>
                <div class="space-y-2">
                    <label
                        v-for="pm in paymentMethods"
                        :key="pm.code"
                        class="surface-elevated rounded-sm p-3 flex items-center justify-between gap-2 text-sm cursor-pointer"
                        :class="selectedPaymentCode === pm.code ? 'border-[#E5A93C]' : ''"
                    >
                        <div class="flex items-center gap-2">
                            <input v-model="selectedPaymentCode" type="radio" :value="pm.code" class="accent-[#E5A93C]" />
                            <span class="font-medium">{{ pm.name }}</span>
                        </div>
                        <span class="font-mono text-[var(--text-secondary)]">+{{ formatRupiah(pm.fee) }}</span>
                    </label>
                </div>
            </section>

            <section class="checkout-summary surface-card p-4 sm:p-6 space-y-4">
                <h2 class="text-base font-bold">{{ labels.summary_section }}</h2>
                <div class="space-y-2 text-xs font-mono">
                    <div class="flex justify-between gap-2">
                        <span class="text-[var(--text-secondary)]">Subtotal Produk</span>
                        <span class="shrink-0 whitespace-nowrap">{{ formatRupiah(totalSubtotal) }}</span>
                    </div>
                    <div class="flex justify-between gap-2">
                        <span class="text-[var(--text-secondary)]">Total Ongkir</span>
                        <span class="shrink-0 whitespace-nowrap">{{ formatRupiah(totalShipping) }}</span>
                    </div>
                    <div v-if="totalDiscount > 0" class="flex justify-between gap-2 text-emerald-500">
                        <span>Diskon Voucher</span>
                        <span class="shrink-0 whitespace-nowrap">-{{ formatRupiah(totalDiscount) }}</span>
                    </div>
                    <div class="flex justify-between gap-2">
                        <span class="text-[var(--text-secondary)]">Biaya Layanan</span>
                        <span class="shrink-0 whitespace-nowrap">{{ formatRupiah(serviceFee) }}</span>
                    </div>
                    <div class="flex justify-between gap-2 pt-3 border-t border-[var(--border-subtle)] text-base font-bold text-[#D97706] dark:text-[#E5A93C]">
                        <span>Grand Total</span>
                        <span class="shrink-0 whitespace-nowrap">{{ formatRupiah(grandTotal) }}</span>
                    </div>
                </div>

                <div v-if="submitError" class="rounded-lg border border-rose-500/40 bg-rose-500/10 px-3 py-2 text-xs text-rose-500">
                    {{ submitError }}
                </div>

                <button
                    type="button"
                    :disabled="submitting || !selectedAddressId"
                    class="btn-accent w-full py-3 text-sm cursor-pointer"
                    @click="placeOrder"
                >
                    {{ submitting ? labels.processing : labels.submit }}
                </button>
            </section>
        </aside>
    </div>
</template>
