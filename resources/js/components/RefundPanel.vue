<script setup lang="ts">
import { useHttp } from '@inertiajs/vue3';
import { ref } from 'vue';
import { approvals } from '@/routes/pos';
import { disburse, resolve, start } from '@/routes/pos/refunds';

type Refund = {
    public_id: string;
    amount: number;
    status: string;
    refund_method: string;
    disbursement_reference: string | null;
    disbursed_by_user_id: number | null;
    simulated: boolean;
};
const props = defineProps<{
    orderId: string;
    actorId: number;
    refunds: Refund[];
    sources: {
        public_id: string;
        method: string;
        verified_received_amount: number | null;
        amount_due: number;
    }[];
    shifts: { id: string; code: string }[];
}>();
const emit = defineEmits<{ changed: [] }>();
const form = useHttp<Record<string, string | number>>({});
const message = ref('');
const shift = ref('');
const evidence = ref('');
const source = ref('');
const amount = ref<number>();
const reason = ref('');
const active = ref('');
const keys = new Map<string, string>();
const labels: Record<string, string> = {
    WAITING_WITHDRAWAL: 'Menunggu penarikan',
    APPROVED_PENDING_DISBURSEMENT: 'Siap dicairkan',
    DISBURSEMENT_IN_PROGRESS: 'Pencairan berlangsung',
    DISBURSEMENT_NEEDS_REVIEW: 'Perlu diperiksa',
    COMPLETED: 'Selesai',
    VOIDED: 'Dibatalkan',
};
const money = new Intl.NumberFormat('id-ID', {
    style: 'currency',
    currency: 'IDR',
    maximumFractionDigits: 0,
});

async function send(
    url: string,
    body: Record<string, string | number>,
    operation: string,
) {
    message.value = '';
    if (!keys.has(operation)) {
        keys.set(
            operation,
            Array.from(crypto.getRandomValues(new Uint8Array(16)), (byte) =>
                byte.toString(16).padStart(2, '0'),
            ).join(''),
        );
    }
    form.transform(() => body);
    try {
        await form.post(url, {
            headers: {
                Accept: 'application/json',
                'Idempotency-Key': keys.get(operation)!,
            },
            onSuccess: () => {
                keys.delete(operation);
                evidence.value = '';
                message.value = 'Tindakan refund tercatat.';
                emit('changed');
            },
            onError: () => {
                message.value =
                    'Periksa jumlah, identitas pencairan, atau bukti.';
            },
            onHttpException: (response) => {
                try {
                    message.value = JSON.parse(response.data).message;
                } catch {
                    message.value = 'Tindakan refund belum dapat diproses.';
                }
            },
            onNetworkError: () => {
                message.value =
                    'Hasil tindakan belum diketahui. Muat ulang status sebelum memindahkan uang.';
            },
        });
    } catch {
        // The request callbacks provide the message for the operator.
    }
}

function requestRefund() {
    if (!amount.value) return;
    void send(
        approvals.url(),
        {
            order_public_id: props.orderId,
            request_type: 'REFUND',
            payment_public_id: source.value,
            amount: amount.value,
            reason: reason.value,
            evidence: evidence.value,
        },
        'request',
    );
}

function startRefund(refund: Refund) {
    void send(
        start.url(refund.public_id),
        refund.refund_method === 'CASH' ? { shift_id: shift.value } : {},
        refund.public_id,
    );
}

function record(refund: Refund, outcome: string, review: boolean) {
    if (!refund.disbursement_reference || !evidence.value.trim()) return;
    const route = review ? resolve : disburse;
    void send(
        route.url(refund.public_id),
        {
            disbursement_reference: refund.disbursement_reference,
            outcome,
            evidence: evidence.value,
        },
        refund.public_id + outcome,
    );
}
</script>

<template>
    <section
        v-if="refunds.length || sources.length"
        class="grid gap-3 border-t border-slate-200 pt-3"
    >
        <h3 class="font-semibold">Refund</h3>
        <details v-if="sources.length">
            <summary class="cursor-pointer">Ajukan refund</summary>
            <form class="mt-2 grid gap-2" @submit.prevent="requestRefund">
                <label class="m1-field"
                    >Dana sumber
                    <select v-model="source" required>
                        <option value="">Pilih pembayaran</option>
                        <option
                            v-for="payment in sources"
                            :key="payment.public_id"
                            :value="payment.public_id"
                        >
                            {{ payment.method }} ·
                            {{
                                money.format(
                                    payment.verified_received_amount ??
                                        payment.amount_due,
                                )
                            }}
                            · {{ payment.public_id }}
                        </option>
                    </select>
                </label>
                <label class="m1-field"
                    >Nominal<input
                        v-model.number="amount"
                        type="number"
                        min="1"
                        step="1"
                        required
                /></label>
                <label class="m1-field"
                    >Alasan<input
                        v-model.trim="reason"
                        maxlength="500"
                        required
                /></label>
                <label class="m1-field"
                    >Bukti dana<input
                        v-model.trim="evidence"
                        maxlength="255"
                        required
                /></label>
                <button class="m1-primary w-fit" :disabled="form.processing">
                    Ajukan ke manajer
                </button>
            </form>
        </details>
        <div
            v-for="refund in refunds"
            :key="refund.public_id"
            class="grid gap-2 rounded border border-slate-200 p-3"
        >
            <p>
                {{ money.format(refund.amount) }} ·
                {{ labels[refund.status] }} ·
                {{ refund.refund_method === 'CASH' ? 'Tunai' : 'Nontunai' }}
            </p>
            <p v-if="refund.simulated" class="text-sm">Transaksi simulasi</p>
            <button
                v-if="
                    active !== refund.public_id &&
                    [
                        'APPROVED_PENDING_DISBURSEMENT',
                        'DISBURSEMENT_IN_PROGRESS',
                        'DISBURSEMENT_NEEDS_REVIEW',
                    ].includes(refund.status)
                "
                class="m1-neutral w-fit"
                type="button"
                @click="
                    active = refund.public_id;
                    evidence = '';
                "
            >
                Buka pencairan
            </button>
            <template v-if="active === refund.public_id">
                <template
                    v-if="refund.status === 'APPROVED_PENDING_DISBURSEMENT'"
                >
                    <label
                        v-if="refund.refund_method === 'CASH'"
                        class="m1-field"
                        >Laci aktual
                        <select v-model="shift">
                            <option value="">Pilih laci</option>
                            <option
                                v-for="drawer in shifts"
                                :key="drawer.id"
                                :value="drawer.id"
                            >
                                {{ drawer.code }}
                            </option>
                        </select>
                    </label>
                    <button
                        class="m1-primary w-fit"
                        type="button"
                        :disabled="
                            form.processing ||
                            (refund.refund_method === 'CASH' && !shift)
                        "
                        @click="startRefund(refund)"
                    >
                        Mulai pencairan
                    </button>
                </template>
                <template
                    v-if="
                        [
                            'DISBURSEMENT_IN_PROGRESS',
                            'DISBURSEMENT_NEEDS_REVIEW',
                        ].includes(refund.status)
                    "
                >
                    <label class="m1-field"
                        >Bukti pencairan atau hasil pemeriksaan<input
                            v-model.trim="evidence"
                            maxlength="255"
                    /></label>
                    <div class="flex flex-wrap gap-2">
                        <button
                            v-if="
                                refund.status === 'DISBURSEMENT_NEEDS_REVIEW' ||
                                refund.disbursed_by_user_id === actorId
                            "
                            class="m1-primary"
                            type="button"
                            :disabled="!evidence || form.processing"
                            @click="
                                record(
                                    refund,
                                    'COMPLETED',
                                    refund.status ===
                                        'DISBURSEMENT_NEEDS_REVIEW',
                                )
                            "
                        >
                            Dana sudah diserahkan
                        </button>
                        <button
                            v-if="refund.status === 'DISBURSEMENT_IN_PROGRESS'"
                            class="m1-neutral"
                            type="button"
                            :disabled="!evidence || form.processing"
                            @click="record(refund, 'STILL_UNCERTAIN', true)"
                        >
                            Hasil belum pasti
                        </button>
                        <button
                            v-else
                            class="m1-neutral"
                            type="button"
                            :disabled="!evidence || form.processing"
                            @click="record(refund, 'NOT_DISBURSED', true)"
                        >
                            Dana belum berpindah
                        </button>
                    </div>
                </template>
            </template>
        </div>
        <p v-if="message" class="text-sm" role="status">{{ message }}</p>
    </section>
</template>
