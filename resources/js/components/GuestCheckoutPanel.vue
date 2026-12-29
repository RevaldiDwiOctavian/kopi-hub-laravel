<script setup lang="ts">
import { router, useHttp } from '@inertiajs/vue3';
import { computed, nextTick, onMounted, ref, watch } from 'vue';
import {
    quote as quoteRoute,
    reorder,
    reorderQuote,
    show,
    store as storeRoute,
} from '@/routes/guest/orders';

type Item = {
    product_id: string;
    quantity: number;
    notes: string;
    modifier_option_ids: string[];
};
type Pricing = {
    subtotal: number;
    service_charge: number;
    tax_amount: number;
    rounding_adjustment: number;
    grand_total: number;
};
type Quote = {
    quote_token: string;
    pricing: Pricing;
    items: {
        product_id: string;
        name: string;
        quantity: number;
        notes: string | null;
        line_total: number;
        options: { name: string }[];
    }[];
};
type Flow = 'PAY_AT_OUTLET_PREPAID' | 'PAY_LATER_POSTPAID';
type RecoveryResponse = { replacement_id: string | null; quote: Quote | null };
type Pending = { key: string; token: string; items: Item[]; flow?: Flow };
type Conflict = {
    message?: string;
    quote?: Quote;
    changes?: { line: number; name?: string }[];
};
const props = defineProps<{
    items: Item[];
    storageKey: string;
    recoveryId?: string;
    orderingEnabled: boolean;
    payLaterAvailable: boolean;
    online: boolean;
    cartSubtotal: number;
}>();
const emit = defineEmits<{ submitted: []; pending: [value: boolean] }>();
const quote = ref<Quote>();
const pending = ref<Pending>();
const message = ref('');
const flow = ref<Flow>(
    props.payLaterAvailable ? 'PAY_LATER_POSTPAID' : 'PAY_AT_OUTLET_PREPAID',
);
const flowLabel = computed(() =>
    flow.value === 'PAY_LATER_POSTPAID'
        ? 'Bayar belakangan'
        : 'Bayar di outlet',
);
const rupiah = new Intl.NumberFormat('id-ID', {
    style: 'currency',
    currency: 'IDR',
    maximumFractionDigits: 0,
});
const quoteRequest = useHttp<
    { items: Item[]; payment_flow: string },
    Quote | RecoveryResponse
>({
    items: [],
    payment_flow: 'PAY_LATER_POSTPAID',
});
const submitRequest = useHttp<
    { items: Item[]; payment_flow: string; quote_token: string },
    { tracker_url: string } | RecoveryResponse
>({
    items: [],
    payment_flow: 'PAY_LATER_POSTPAID',
    quote_token: '',
});
const loading = computed(
    () => quoteRequest.processing || submitRequest.processing,
);
const canQuote = computed(
    () =>
        props.online &&
        props.orderingEnabled &&
        props.items.length > 0 &&
        !loading.value,
);
const amountLabels: Record<keyof Pricing, string> = {
    subtotal: 'Subtotal',
    service_charge: 'Biaya layanan',
    tax_amount: 'Pajak',
    rounding_adjustment: 'Pembulatan',
    grand_total: 'Total',
};

onMounted(() => {
    try {
        const stored: Pending | null = JSON.parse(
            localStorage.getItem(props.storageKey) ?? 'null',
        );
        if (
            stored &&
            typeof stored.key === 'string' &&
            typeof stored.token === 'string' &&
            Array.isArray(stored.items)
        ) {
            pending.value = stored;
        }
    } catch {
        message.value =
            'Pengiriman terakhir tidak dapat dipulihkan dari browser.';
    }
});

watch(
    () => JSON.stringify([props.items, flow.value]),
    () => {
        quote.value = undefined;
    },
);
watch(
    () => props.payLaterAvailable,
    (available) => {
        if (!available) flow.value = 'PAY_AT_OUTLET_PREPAID';
    },
);
watch(pending, (value) => emit('pending', !!value), { flush: 'sync' });

function handleConflict(data: string) {
    try {
        const conflict: Conflict = JSON.parse(data);
        quote.value = conflict.quote;
        const affected = conflict.changes?.map(
            (line) => line.name ?? 'Item ' + (line.line + 1),
        );
        message.value = [conflict.message, affected?.join(', ')]
            .filter(Boolean)
            .join(' ');
    } catch {
        message.value = 'Pesanan belum dapat diproses. Coba kembali.';
    }
}

async function review() {
    message.value = '';
    const submittedItems = JSON.stringify(props.items);
    const submittedFlow = flow.value;
    quoteRequest.items = JSON.parse(submittedItems) as Item[];
    quoteRequest.payment_flow = submittedFlow;

    try {
        const form = quoteRequest.transform((data) =>
            props.recoveryId ? { items: data.items } : data,
        );
        const result = await form.post(
            props.recoveryId
                ? reorderQuote.url(props.recoveryId)
                : quoteRoute.url(),
            {
                headers: { Accept: 'application/json' },
                onHttpException: (response) => handleConflict(response.data),
                onError: () => {
                    message.value =
                        'Periksa jumlah dan pilihan item dalam keranjang.';
                },
                onNetworkError: () => {
                    message.value =
                        'Koneksi terputus. Keranjang masih tersimpan.';
                },
            },
        );
        if (
            result &&
            JSON.stringify(props.items) === submittedItems &&
            flow.value === submittedFlow
        ) {
            if ('replacement_id' in result) {
                if (result.replacement_id)
                    router.visit(show.url(result.replacement_id));
                else quote.value = result.quote ?? undefined;
            } else {
                quote.value = result;
            }
            if (quote.value) {
                await nextTick();
                quoteHeading.value?.focus();
            }
        }
    } catch {
        // The request callbacks show the relevant error and keep the cart.
    }
}
const quoteHeading = ref<HTMLHeadingElement>();

function clearPending() {
    pending.value = undefined;
    try {
        localStorage.removeItem(props.storageKey);
    } catch {
        // Checkout can still complete with in-memory state.
    }
}

async function submit() {
    if (loading.value || !props.online) return;

    if (!pending.value && quote.value) {
        pending.value = {
            key: crypto.randomUUID(),
            token: quote.value.quote_token,
            items: JSON.parse(JSON.stringify(props.items)) as Item[],
            flow: flow.value,
        };
        try {
            localStorage.setItem(
                props.storageKey,
                JSON.stringify(pending.value),
            );
        } catch {
            message.value =
                'Browser tidak dapat menyimpan pengiriman. Tetap di halaman ini jika koneksi terputus.';
        }
    }
    if (!pending.value) return;

    submitRequest.quote_token = pending.value.token;
    submitRequest.items = pending.value.items;
    submitRequest.payment_flow = pending.value.flow ?? 'PAY_LATER_POSTPAID';

    try {
        const form = submitRequest.transform((data) =>
            props.recoveryId
                ? { items: data.items, quote_token: data.quote_token }
                : data,
        );
        const result = await form.post(
            props.recoveryId ? reorder.url(props.recoveryId) : storeRoute.url(),
            {
                headers: {
                    Accept: 'application/json',
                    'Idempotency-Key': pending.value.key,
                },
                onHttpException: (response) => {
                    if (response.status >= 500 || response.status === 429) {
                        message.value =
                            'Hasil kiriman belum pasti. Coba lagi untuk memeriksa kiriman yang sama.';
                        return;
                    }
                    clearPending();
                    handleConflict(response.data);
                },
                onError: () => {
                    clearPending();
                    quote.value = undefined;
                    message.value =
                        'Periksa kembali isi keranjang sebelum mengirim.';
                },
                onNetworkError: () => {
                    message.value =
                        'Hasil kiriman belum diketahui. Coba lagi setelah tersambung.';
                },
            },
        );
        if (!result) return;
        clearPending();
        emit('submitted');
        if ('tracker_url' in result) router.visit(result.tracker_url);
        else if (result.replacement_id)
            router.visit(show.url(result.replacement_id));
    } catch {
        // Keep pending submissions until the server confirms an outcome.
    }
}
</script>

<template>
    <div class="mt-4 grid min-w-0 grid-cols-1 gap-3">
        <p v-if="message" role="status" class="text-sm text-red-800">
            {{ message }}
        </p>
        <button
            v-if="pending"
            type="button"
            :disabled="!online || loading"
            class="m1-primary min-h-11 disabled:opacity-50"
            @click="submit"
        >
            Periksa kiriman terakhir
        </button>
        <template v-else-if="quote">
            <p
                v-if="quote.pricing.subtotal !== cartSubtotal"
                role="status"
                class="rounded bg-amber-100 p-2 text-sm text-amber-950"
            >
                Subtotal berubah. Periksa harga terbaru sebelum mengirim.
            </p>
            <h3
                id="guest-quote-heading"
                ref="quoteHeading"
                tabindex="-1"
                class="font-semibold"
            >
                Ringkasan · {{ flowLabel }}
            </h3>
            <ul class="grid gap-1 text-sm">
                <li
                    v-for="(item, index) in quote.items"
                    :key="index"
                    class="flex flex-wrap justify-between gap-x-[8px]"
                >
                    <span class="min-w-0"
                        >{{ item.quantity }} × {{ item.name
                        }}<span v-if="item.options.length" class="block">{{
                            item.options.map((option) => option.name).join(', ')
                        }}</span></span
                    >
                    <span>{{ rupiah.format(item.line_total) }}</span>
                </li>
            </ul>
            <dl class="grid gap-1 text-sm">
                <div
                    v-for="(label, field) in amountLabels"
                    :key="field"
                    class="flex flex-wrap justify-between gap-x-[8px]"
                    :class="{ 'font-semibold': field === 'grand_total' }"
                >
                    <dt>{{ label }}</dt>
                    <dd>{{ rupiah.format(quote.pricing[field]) }}</dd>
                </div>
            </dl>
            <button
                type="button"
                :disabled="!canQuote"
                class="m1-primary min-h-11 disabled:opacity-50"
                @click="submit"
            >
                Setujui dan kirim
            </button>
        </template>
        <template v-else-if="items.length && orderingEnabled">
            <label class="m1-field"
                >Pilihan pembayaran
                <select v-model="flow" :disabled="loading">
                    <option value="PAY_AT_OUTLET_PREPAID">
                        Bayar di outlet
                    </option>
                    <option v-if="payLaterAvailable" value="PAY_LATER_POSTPAID">
                        Bayar belakangan
                    </option>
                </select>
            </label>
            <button
                type="button"
                :disabled="!canQuote"
                class="m1-primary min-h-11 disabled:opacity-50"
                @click="review"
            >
                Tinjau {{ flowLabel }}
            </button>
        </template>
    </div>
</template>
