<script setup lang="ts">
import { useHttp } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import { usePendingPosRequest } from '@/lib/usePendingPosRequest';
import { resolveReview } from '@/routes/pos/orders';

type Decision =
    | 'STILL_UNCERTAIN'
    | 'CONFIRMED_PAID'
    | 'RELEASED_UNPAID'
    | 'REFUND_REQUIRED';
type Payload = {
    attempt_public_id: string;
    decision: Decision;
    evidence: string;
    amount_received?: number;
    received_at?: string;
    external_proof_ref: string | null;
};
const props = defineProps<{
    orderId: string;
    storageScope: string;
    attempt: {
        attempt_public_id: string;
        status: string;
        review_resolution: string | null;
        amount_due: number;
    };
}>();
const emit = defineEmits<{ changed: [] }>();
const pending = usePendingPosRequest<{ key: string; payload: Payload }>(
    'kopihub:pos-review:' +
        props.storageScope +
        ':' +
        props.attempt.attempt_public_id,
);
const form = useHttp<Payload>({
    attempt_public_id: props.attempt.attempt_public_id,
    decision: 'STILL_UNCERTAIN',
    evidence: '',
    external_proof_ref: null,
});
const open = ref(false);
const decision = ref<Decision>('STILL_UNCERTAIN');
const evidence = ref('');
const proof = ref('');
const amount = ref<number | string>('');
const received = ref('');
const message = ref('');
const matched = computed(
    () =>
        decision.value === 'CONFIRMED_PAID' ||
        decision.value === 'REFUND_REQUIRED',
);
const allowed = computed(
    () =>
        props.attempt.status === 'IN_PROGRESS' ||
        props.attempt.status === 'NEEDS_REVIEW',
);

async function submit() {
    if (!pending.value) {
        if (!evidence.value.trim()) return;
        if (
            matched.value &&
            (amount.value === '' ||
                !received.value ||
                Number.isNaN(new Date(received.value).getTime()))
        )
            return;
        pending.value = {
            key: crypto.randomUUID(),
            payload: {
                attempt_public_id: props.attempt.attempt_public_id,
                decision: decision.value,
                evidence: evidence.value.trim(),
                amount_received: matched.value
                    ? Number(amount.value)
                    : undefined,
                received_at: matched.value
                    ? new Date(received.value).toISOString()
                    : undefined,
                external_proof_ref: proof.value.trim() || null,
            },
        };
    }
    const request = pending.value;
    message.value = '';
    const payload = request.payload;
    form.transform(() => payload);
    try {
        const result = await form.post(resolveReview.url(props.orderId), {
            headers: {
                Accept: 'application/json',
                'Idempotency-Key': request.key,
            },
            onError: (errors) => {
                pending.value = undefined;
                message.value = Object.values(errors).flat().join(' ');
            },
            onHttpException: (response) => {
                if (response.status < 500 && response.status !== 429)
                    pending.value = undefined;
                try {
                    message.value =
                        JSON.parse(response.data).message ||
                        'Keputusan belum tersimpan.';
                } catch {
                    message.value = 'Keputusan belum tersimpan.';
                }
            },
            onNetworkError: () => {
                message.value =
                    'Hasil kiriman belum diketahui. Periksa kiriman yang sama.';
            },
        });
        if (!result) return;
        pending.value = undefined;
        message.value = 'Bukti pemeriksaan tersimpan.';
        open.value = false;
        evidence.value = '';
        proof.value = '';
        received.value = '';
        amount.value = '';
        emit('changed');
    } catch {
        emit('changed');
    }
}
</script>

<template>
    <section
        v-if="allowed || pending"
        class="grid gap-2 rounded border border-slate-200 p-3"
    >
        <button
            v-if="pending"
            type="button"
            class="m1-neutral w-fit"
            :disabled="form.processing"
            @click="submit"
        >
            Periksa kiriman pemeriksaan
        </button>
        <p
            v-else-if="attempt.review_resolution === 'REFUND_REQUIRED'"
            class="text-sm text-amber-900"
        >
            Dana terverifikasi. Pengajuan refund menunggu persetujuan manajer.
        </p>
        <button
            v-else-if="!open && !attempt.review_resolution"
            type="button"
            class="m1-neutral w-fit"
            @click="open = true"
        >
            Periksa pembayaran
        </button>
        <form
            v-else-if="!attempt.review_resolution"
            class="grid gap-2"
            @submit.prevent="submit"
        >
            <label class="m1-field"
                >Hasil pemeriksaan
                <select v-model="decision">
                    <option value="STILL_UNCERTAIN">
                        Hasil masih belum pasti
                    </option>
                    <template v-if="attempt.status === 'NEEDS_REVIEW'">
                        <option value="CONFIRMED_PAID">
                            Dana cocok, lunasi pesanan
                        </option>
                        <option value="RELEASED_UNPAID">
                            Dana dipastikan nihil
                        </option>
                        <option value="REFUND_REQUIRED">
                            Dana diterima, ajukan refund
                        </option>
                    </template>
                </select>
            </label>
            <label v-if="matched" class="m1-field"
                >{{
                    decision === 'REFUND_REQUIRED'
                        ? 'Dana bersih yang diterima (Rp)'
                        : 'Uang diterima sebelum kembalian (Rp)'
                }}
                <input v-model.number="amount" type="number" min="0" required />
            </label>
            <label v-if="matched" class="m1-field"
                >Waktu penerimaan yang terbukti
                <input
                    v-model="received"
                    type="datetime-local"
                    step="1"
                    required
            /></label>
            <label class="m1-field"
                >Bukti pemeriksaan<textarea
                    v-model.trim="evidence"
                    maxlength="500"
                    required
                />
            </label>
            <label class="m1-field"
                >Nomor referensi jika tersedia<input
                    v-model.trim="proof"
                    maxlength="255"
            /></label>
            <div class="flex gap-2">
                <button type="button" class="m1-neutral" @click="open = false">
                    Batal
                </button>
                <button
                    type="submit"
                    class="m1-primary"
                    :disabled="form.processing"
                >
                    Simpan hasil pemeriksaan
                </button>
            </div>
        </form>
        <p v-if="message" class="text-sm" role="status">{{ message }}</p>
    </section>
</template>
