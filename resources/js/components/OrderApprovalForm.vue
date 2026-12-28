<script setup lang="ts">
import { useHttp } from '@inertiajs/vue3';
import { reactive, ref } from 'vue';
import { approvals } from '@/routes/pos';

const props = defineProps<{
    orderId: string;
    kind: 'CANCELLATION' | 'REMAKE' | 'BAD_DEBT_WRITE_OFF';
    items: { id: number; name: string; quantity: number }[];
}>();
const emit = defineEmits<{ submitted: [] }>();
const mode = ref<'FULL' | 'PARTIAL'>('PARTIAL');
const reason = ref('');
const quantities = reactive<Record<number, number>>({});
const error = ref('');
const request = useHttp<{
    order_public_id: string;
    request_type: 'CANCELLATION' | 'REMAKE' | 'BAD_DEBT_WRITE_OFF';
    reason: string;
    cancel_mode?: 'FULL' | 'PARTIAL';
    cancel_items?: { item_id: number; quantity: number }[];
    remake_items?: { item_id: number; quantity: number }[];
}>({
    order_public_id: props.orderId,
    request_type: props.kind,
    reason: '',
});
const title = {
    CANCELLATION: 'Ajukan pembatalan',
    REMAKE: 'Ajukan racik ulang',
    BAD_DEBT_WRITE_OFF: 'Ajukan kerugian tagihan',
}[props.kind];
const key = Array.from(crypto.getRandomValues(new Uint8Array(16)), (byte) =>
    byte.toString(16).padStart(2, '0'),
).join('');

async function submit() {
    error.value = '';
    const lines = props.items.flatMap(({ id }) =>
        quantities[id] > 0 ? [{ item_id: id, quantity: quantities[id] }] : [],
    );
    request.cancel_mode =
        props.kind === 'CANCELLATION' ? mode.value : undefined;
    request.reason = reason.value.trim();
    request.cancel_items =
        props.kind === 'CANCELLATION' && mode.value === 'PARTIAL'
            ? lines
            : undefined;
    request.remake_items = props.kind === 'REMAKE' ? lines : undefined;

    try {
        await request.post(approvals.url(), {
            headers: { Accept: 'application/json', 'Idempotency-Key': key },
            onError: () => {
                error.value =
                    'Periksa jenis pembatalan, jumlah item, dan alasan.';
            },
            onHttpException: (response) => {
                try {
                    error.value = JSON.parse(response.data).message;
                } catch {
                    error.value = 'Pengajuan belum dapat diproses.';
                }
            },
            onNetworkError: () => {
                error.value =
                    'Hasil pengajuan belum diketahui. Coba kirim ulang.';
            },
            onSuccess: () => emit('submitted'),
        });
    } catch {
        // The request callbacks provide the operator message.
    }
}
</script>

<template>
    <details class="rounded border border-slate-200 p-3">
        <summary class="cursor-pointer font-medium">{{ title }}</summary>
        <form class="mt-3 grid gap-3" @submit.prevent="submit">
            <label v-if="kind === 'CANCELLATION'" class="m1-field"
                >Jenis pembatalan
                <select v-model="mode">
                    <option value="PARTIAL">Sebagian item</option>
                    <option value="FULL">Seluruh tagihan</option>
                </select>
            </label>
            <div
                v-if="
                    kind === 'REMAKE' ||
                    (kind === 'CANCELLATION' && mode === 'PARTIAL')
                "
                class="grid gap-2"
            >
                <label v-for="item in items" :key="item.id" class="m1-field">
                    {{ item.name }} (maks. {{ item.quantity }})
                    <input
                        v-model.number="quantities[item.id]"
                        type="number"
                        min="0"
                        :max="item.quantity"
                        step="1"
                        placeholder="0"
                    />
                </label>
            </div>
            <label class="m1-field"
                >Alasan
                <input v-model="reason" required maxlength="500" />
            </label>
            <p v-if="error" class="m1-error" role="alert">{{ error }}</p>
            <button
                type="submit"
                class="m1-primary w-fit"
                :disabled="request.processing"
            >
                Ajukan ke manajer
            </button>
        </form>
    </details>
</template>
