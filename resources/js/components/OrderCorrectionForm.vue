<script setup lang="ts">
import { useHttp } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';
import { correctSamePrice } from '@/routes/pos/orders';

const props = defineProps<{
    orderId: string;
    items: {
        id: number;
        name: string;
        product_id: string;
        notes: string | null;
        modifier_ids: string[];
    }[];
    categories: {
        products: {
            id: string;
            groups: {
                id: string;
                name: string;
                options: { id: string; name: string; available: boolean }[];
            }[];
        }[];
    }[];
}>();
const emit = defineEmits<{ changed: [] }>();
const selected = ref<number>();
const item = computed(() =>
    props.items.find((line) => line.id === selected.value),
);
const product = computed(() =>
    props.categories
        .flatMap((category) => category.products)
        .find((product) => product.id === item.value?.product_id),
);
const options = ref<string[]>([]);
const notes = ref('');
const reason = ref('');
const confirmed = ref(false);
const message = ref('');
let key = '';
const form = useHttp<
    {
        item_id?: number;
        modifier_option_ids: string[];
        notes: string;
        reason: string;
        customer_confirmed: boolean;
    },
    { approval_id: string | null }
>({
    modifier_option_ids: [],
    notes: '',
    reason: '',
    customer_confirmed: false,
});
watch(item, (entry) => {
    options.value = entry?.modifier_ids.map(String) ?? [];
    notes.value = entry?.notes ?? '';
    confirmed.value = false;
});
async function submit() {
    if (!item.value) return;
    key ||= Array.from(crypto.getRandomValues(new Uint8Array(16)), (byte) =>
        byte.toString(16).padStart(2, '0'),
    ).join('');
    form.item_id = item.value.id;
    form.modifier_option_ids = options.value.slice();
    form.notes = notes.value;
    form.reason = reason.value;
    form.customer_confirmed = confirmed.value;
    try {
        await form.post(correctSamePrice.url(props.orderId), {
            headers: { Accept: 'application/json', 'Idempotency-Key': key },
            onSuccess: (result) => {
                message.value = result.approval_id
                    ? 'Koreksi diajukan ke manajer.'
                    : 'Koreksi diterapkan pada tiket.';
                key = '';
                emit('changed');
            },
            onError: () => {
                message.value =
                    'Periksa pilihan, alasan, dan persetujuan pelanggan.';
            },
            onHttpException: (response) => {
                try {
                    message.value = JSON.parse(response.data).message;
                } catch {
                    message.value = 'Koreksi belum dapat diproses.';
                }
            },
        });
    } catch {
        message.value ||= 'Hasil pengiriman belum diketahui.';
    }
}
</script>

<template>
    <details class="rounded border border-slate-200 p-3">
        <summary class="cursor-pointer font-medium">Koreksi item</summary>
        <form class="mt-3 grid gap-3" @submit.prevent="submit">
            <label class="m1-field"
                >Item
                <select v-model.number="selected" required>
                    <option disabled :value="undefined">Pilih item</option>
                    <option
                        v-for="line in items"
                        :key="line.id"
                        :value="line.id"
                    >
                        {{ line.name }}
                    </option>
                </select>
            </label>
            <fieldset
                v-for="group in product?.groups"
                :key="group.id"
                class="grid gap-1"
            >
                <legend class="text-sm font-medium">{{ group.name }}</legend>
                <label
                    v-for="option in group.options"
                    :key="option.id"
                    class="flex gap-2 text-sm"
                >
                    <input
                        v-model="options"
                        type="checkbox"
                        :value="option.id"
                        :disabled="
                            !option.available && !options.includes(option.id)
                        "
                    />{{ option.name }}
                </label>
            </fieldset>
            <label class="m1-field"
                >Catatan baru<input v-model.trim="notes" maxlength="250"
            /></label>
            <label class="m1-field"
                >Alasan<input v-model.trim="reason" maxlength="500" required
            /></label>
            <label class="flex gap-2 text-sm"
                ><input v-model="confirmed" type="checkbox" required />
                Pelanggan menyetujui koreksi ini.</label
            >
            <button
                class="m1-primary w-fit"
                :disabled="!selected || form.processing"
            >
                Kirim koreksi
            </button>
            <p v-if="message" role="status">{{ message }}</p>
        </form>
    </details>
</template>
