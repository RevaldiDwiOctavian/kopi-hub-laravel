<script setup lang="ts">
import { useHttp } from '@inertiajs/vue3';
import { ref } from 'vue';
import { usePendingPosRequest } from '@/lib/usePendingPosRequest';
import { extend } from '@/routes/pos/deadline';

type Extension = {
    duration_minutes: number;
    period_minutes: number;
    reason: string;
};
const props = defineProps<{
    window: { default: number; current: number; ends_at: string | null };
    storageScope: string;
}>();
const emit = defineEmits<{ changed: [] }>();
const form = useHttp<
    Extension,
    { updated_orders: number; duration_minutes: number }
>({
    duration_minutes: Math.max(30, props.window.default + 1),
    period_minutes: 15,
    reason: '',
});
const message = ref('');
const pending = usePendingPosRequest<{ key: string; payload: Extension }>(
    'kopihub:outlet-deadline:' + props.storageScope,
);
const when = new Intl.DateTimeFormat('id-ID', {
    dateStyle: 'short',
    timeStyle: 'short',
});
async function save() {
    message.value = '';
    pending.value ??= { key: crypto.randomUUID(), payload: form.data() };
    const request = pending.value;
    form.transform(() => request.payload);
    try {
        const result = await form.post(extend.url(), {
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
                    message.value = JSON.parse(response.data).message;
                } catch {
                    message.value =
                        'Tenggat belum diperpanjang. Periksa status POS.';
                }
            },
            onNetworkError: () => {
                message.value =
                    'Hasil belum diketahui. Periksa kiriman yang sama.';
            },
        });
        if (!result) return;
        pending.value = undefined;
        message.value =
            'Durasi ' +
            result.duration_minutes +
            ' menit. ' +
            result.updated_orders +
            ' pesanan diperpanjang.';
        form.reason = '';
        emit('changed');
    } catch {
        emit('changed');
    }
}
</script>

<template>
    <details class="m1-card">
        <summary class="cursor-pointer font-semibold">
            Perpanjang tenggat Bayar di outlet
        </summary>
        <p class="mt-2 text-sm">
            Pesanan baru mendapat {{ window.current }} menit<span
                v-if="window.ends_at && window.current > window.default"
            >
                sampai {{ when.format(new Date(window.ends_at)) }}</span
            >.
        </p>
        <button
            v-if="pending"
            type="button"
            class="m1-neutral mt-2"
            :disabled="form.processing"
            @click="save"
        >
            Periksa kiriman perpanjangan
        </button>
        <form
            v-else
            class="mt-3 grid gap-2 sm:grid-cols-2"
            @submit.prevent="save"
        >
            <label class="m1-field"
                >Tenggat sejak kode terbit (menit)<input
                    v-model.number="form.duration_minutes"
                    type="number"
                    :min="window.default + 1"
                    max="1440"
                    required
            /></label>
            <label class="m1-field"
                >Periode perpanjangan (menit)<input
                    v-model.number="form.period_minutes"
                    type="number"
                    min="1"
                    max="1440"
                    required
            /></label>
            <label class="m1-field"
                >Alasan<input
                    v-model.trim="form.reason"
                    maxlength="500"
                    required
            /></label>
            <button
                class="m1-primary self-end"
                type="submit"
                :disabled="form.processing"
            >
                Perpanjang tenggat
            </button>
        </form>
        <p v-if="message" class="mt-2 text-sm" role="status">{{ message }}</p>
    </details>
</template>
