<script setup lang="ts">
import { useHttp } from '@inertiajs/vue3';
import { computed, nextTick, onMounted, onUnmounted, ref, watch } from 'vue';
import { usePendingPosRequest } from '@/lib/usePendingPosRequest';
import { confirmPayment, startPayment } from '@/routes/pos/orders';

type Method = 'CASH' | 'EDC_DEBIT' | 'EDC_CREDIT' | 'STATIC_QRIS_POS';
type Start = { method: Method; shift_id: string | null };
type Confirm = {
    attempt_public_id: string;
    method: Method;
    amount_tendered: number;
    external_proof_ref: string | null;
};
type Attempt = {
    attempt_public_id: string;
    status: string;
    method: Method;
    drawer_code: string | null;
    amount_due: number;
    amount_tendered: number | null;
    change_amount: number;
    can_collect: boolean;
    can_confirm: boolean;
    receipt_number: string | null;
    review_resolution: string | null;
};
const props = defineProps<{
    orderId: string;
    storageScope: string;
    total: number;
    eligible: boolean;
    deadline: string | null;
    attempt: Attempt | null;
    drawers: { id: string; code: string }[];
}>();
const emit = defineEmits<{ changed: [] }>();
const start = useHttp<Start, Attempt>({ method: 'CASH', shift_id: null });
const confirm = useHttp<Confirm, Attempt>({
    attempt_public_id: '',
    method: 'CASH',
    amount_tendered: 0,
    external_proof_ref: null,
});
const pendingStart = usePendingPosRequest<{ key: string; payload: Start }>(
    'kopihub:pos-payment-start:' + props.storageScope + ':' + props.orderId,
);
const pendingConfirm = usePendingPosRequest<{ key: string; payload: Confirm }>(
    'kopihub:pos-payment-confirm:' + props.storageScope + ':' + props.orderId,
);
const active = ref<Attempt | null>(props.attempt);
const method = ref<Method>('CASH');
const shift = ref('');
const amount = ref<number | string>('');
const proof = ref('');
const message = ref('');
const errorMessage = ref<HTMLElement>();
const tenderInput = ref<HTMLInputElement>();
const proofInput = ref<HTMLInputElement>();
const confirmationResult = ref<HTMLElement>();
const showCollection = ref(false);
const busy = computed(() => start.processing || confirm.processing);
const methods: Record<Method, string> = {
    CASH: 'Tunai',
    EDC_DEBIT: 'Debit',
    EDC_CREDIT: 'Kredit',
    STATIC_QRIS_POS: 'QRIS outlet',
};
const rupiah = new Intl.NumberFormat('id-ID', {
    style: 'currency',
    currency: 'IDR',
    maximumFractionDigits: 0,
});
const time = ref(Date.now());
let ticker: number | undefined;
const expired = computed(
    () => props.deadline !== null && Date.parse(props.deadline) <= time.value,
);
const change = computed(() =>
    active.value?.method === 'CASH' && amount.value !== ''
        ? Math.max(0, Number(amount.value) - active.value.amount_due)
        : null,
);

watch(
    () => props.attempt,
    (value) => {
        active.value = value;
        if (!value?.can_confirm) showCollection.value = false;
    },
);
watch(
    () => active.value?.attempt_public_id,
    () => {
        amount.value = '';
        proof.value = '';
    },
);
onMounted(() => {
    ticker = window.setInterval(() => {
        time.value = Date.now();
    }, 1_000);
});
onUnmounted(() => window.clearInterval(ticker));

function callbacks() {
    return {
        headers: { Accept: 'application/json' },
        onError: (errors: Record<string, string | string[]>) => {
            message.value =
                Object.values(errors).flat().join(' ') ||
                'Periksa kembali rincian pembayaran.';
            void nextTick(() => errorMessage.value?.focus());
        },
        onHttpException: (response: { data: string }) => {
            try {
                message.value =
                    JSON.parse(response.data).message ??
                    'Pembayaran belum tercatat.';
            } catch {
                message.value = 'Pembayaran belum tercatat.';
            }
            void nextTick(() => errorMessage.value?.focus());
        },
        onNetworkError: () => {
            message.value =
                'Hasil kiriman belum diketahui. Periksa kiriman yang sama sebelum menerima dana lagi.';
            void nextTick(() => errorMessage.value?.focus());
        },
    };
}

async function begin() {
    message.value = '';
    if (!pendingStart.value) {
        pendingStart.value = {
            key: crypto.randomUUID(),
            payload: {
                method: method.value,
                shift_id: method.value === 'CASH' ? shift.value : null,
            },
        };
    }
    const { key, payload } = pendingStart.value;
    start.method = payload.method;
    start.shift_id = payload.shift_id;
    const base = callbacks();
    try {
        const result = await start.post(startPayment.url(props.orderId), {
            ...base,
            headers: { ...base.headers, 'Idempotency-Key': key },
            onError: (errors) => {
                pendingStart.value = undefined;
                base.onError(errors);
            },
            onHttpException: (response) => {
                if (response.status < 500 && response.status !== 429)
                    pendingStart.value = undefined;
                base.onHttpException(response);
            },
        });
        if (!result) return;
        pendingStart.value = undefined;
        active.value = result;
        showCollection.value = result.can_collect;
        await nextTick();
        (result.status === 'CONFIRMED'
            ? confirmationResult.value
            : result.method === 'CASH'
              ? tenderInput.value
              : proofInput.value
        )?.focus();
        emit('changed');
    } catch {
        emit('changed');
    }
}

async function record() {
    message.value = '';
    if (!pendingConfirm.value) {
        const attempt = active.value;
        if (
            !attempt?.can_confirm ||
            (attempt.method === 'CASH' && amount.value === '')
        )
            return;
        pendingConfirm.value = {
            key: crypto.randomUUID(),
            payload: {
                attempt_public_id: attempt.attempt_public_id,
                method: attempt.method,
                amount_tendered:
                    attempt.method === 'CASH'
                        ? Number(amount.value)
                        : attempt.amount_due,
                external_proof_ref:
                    attempt.method === 'CASH'
                        ? null
                        : proof.value.trim() || null,
            },
        };
    }
    const { key, payload } = pendingConfirm.value;
    Object.assign(confirm, payload);
    const base = callbacks();
    try {
        const result = await confirm.post(confirmPayment.url(props.orderId), {
            ...base,
            headers: { ...base.headers, 'Idempotency-Key': key },
            onError: (errors) => {
                pendingConfirm.value = undefined;
                base.onError(errors);
            },
            onHttpException: (response) => {
                if (response.status < 500 && response.status !== 429)
                    pendingConfirm.value = undefined;
                base.onHttpException(response);
            },
        });
        if (!result) return;
        pendingConfirm.value = undefined;
        active.value = result;
        showCollection.value = false;
        await nextTick();
        confirmationResult.value?.focus();
        emit('changed');
    } catch {
        emit('changed');
    }
}
</script>

<template>
    <section
        v-if="eligible || active || pendingStart || pendingConfirm"
        class="grid gap-2 border-t border-slate-200 pt-3"
        aria-labelledby="pos-payment-heading"
    >
        <h3 id="pos-payment-heading" class="font-semibold">Pembayaran POS</h3>
        <p
            v-if="message"
            ref="errorMessage"
            tabindex="-1"
            role="alert"
            class="text-sm text-red-800"
        >
            {{ message }}
        </p>
        <template v-if="pendingConfirm">
            <button
                type="button"
                class="m1-neutral w-fit"
                :disabled="busy"
                @click="record"
            >
                Periksa konfirmasi terakhir
            </button>
        </template>
        <template v-else-if="pendingStart">
            <button
                type="button"
                class="m1-neutral w-fit"
                :disabled="busy"
                @click="begin"
            >
                Periksa percobaan terakhir
            </button>
        </template>
        <template v-else-if="active?.status === 'CONFIRMED'">
            <div
                id="pos-payment-result"
                ref="confirmationResult"
                tabindex="-1"
                role="status"
                class="grid gap-1 text-sm"
            >
                <p>
                    Lunas · {{ methods[active.method] }} ·
                    {{ rupiah.format(active.amount_due) }}
                </p>
                <p v-if="active.method === 'CASH'">
                    Uang diterima
                    {{ rupiah.format(active.amount_tendered ?? 0) }} · Kembalian
                    {{ rupiah.format(active.change_amount) }}
                </p>
                <p v-if="active.receipt_number">
                    Struk {{ active.receipt_number }}
                </p>
            </div>
        </template>
        <template v-else-if="active?.can_confirm">
            <p id="pos-payment-amount" class="text-sm">
                {{ methods[active.method] }} ·
                {{ rupiah.format(active.amount_due)
                }}<span v-if="active.drawer_code">
                    · Laci {{ active.drawer_code }}</span
                >
            </p>
            <p
                v-if="showCollection && !expired"
                id="pos-payment-guidance"
                class="rounded bg-teal-50 p-2 text-sm text-teal-950"
            >
                Terminal ini dapat menerima pembayaran. Konfirmasi setelah dana
                diterima.
            </p>
            <p v-else id="pos-payment-guidance" class="text-sm text-slate-600">
                Periksa penerimaan yang sudah dimulai. Konfirmasi hanya jika
                dana sudah diterima.
            </p>
            <form
                class="grid gap-2 sm:grid-cols-[1fr_auto] sm:items-end"
                @submit.prevent="record"
            >
                <label v-if="active.method === 'CASH'" class="m1-field"
                    >Uang diterima (Rp)<input
                        id="pos-payment-tender"
                        ref="tenderInput"
                        v-model.number="amount"
                        aria-describedby="pos-payment-amount pos-payment-guidance"
                        required
                        type="number"
                        :min="active.amount_due"
                        step="1"
                /></label>
                <label v-else class="m1-field"
                    >Referensi bukti (jika ada)<input
                        id="pos-payment-proof"
                        ref="proofInput"
                        v-model.trim="proof"
                        aria-describedby="pos-payment-amount pos-payment-guidance"
                        maxlength="255"
                /></label>
                <button type="submit" class="m1-primary" :disabled="busy">
                    Konfirmasi pembayaran
                </button>
                <p v-if="change !== null" class="text-sm">
                    Kembalian {{ rupiah.format(change) }}
                </p>
            </form>
        </template>
        <p
            v-else-if="active"
            class="rounded bg-amber-100 p-2 text-sm text-amber-950"
        >
            {{
                active.status === 'NEEDS_REVIEW'
                    ? 'Pembayaran perlu diperiksa. Jangan menerima dana lagi.'
                    : 'Penerimaan sudah dimulai di terminal lain. Pantau hasil melalui pesanan ini.'
            }}
        </p>
        <p v-else-if="expired" class="text-sm text-amber-900">
            Tenggat habis. Jangan menerima dana.
        </p>
        <form
            v-else
            class="grid gap-2 sm:grid-cols-[1fr_1fr_auto] sm:items-end"
            @submit.prevent="begin"
        >
            <label class="m1-field"
                >Metode
                <select v-model="method">
                    <option
                        v-for="(label, value) in methods"
                        :key="value"
                        :value="value"
                    >
                        {{ label }}
                    </option>
                </select>
            </label>
            <label v-if="method === 'CASH'" class="m1-field"
                >Laci aktif
                <select v-model="shift" required>
                    <option value="">Pilih laci</option>
                    <option
                        v-for="drawer in drawers"
                        :key="drawer.id"
                        :value="drawer.id"
                    >
                        {{ drawer.code }}
                    </option>
                </select>
            </label>
            <button
                type="submit"
                class="m1-primary"
                :disabled="busy || (method === 'CASH' && !shift)"
            >
                Mulai pembayaran {{ rupiah.format(total) }}
            </button>
        </form>
    </section>
</template>
