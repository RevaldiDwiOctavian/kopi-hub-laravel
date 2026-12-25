<script setup lang="ts">
import { Link, useHttp } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';
import { usePendingPosRequest } from '@/lib/usePendingPosRequest';
import { index } from '@/routes/pos';
import { quote, reorder, reorderQuote, store } from '@/routes/pos/orders';

type Product = {
    id: string;
    name: string;
    basePrice: number;
    available: boolean;
    groups: {
        id: string;
        name: string;
        min: number;
        max: number;
        options: {
            id: string;
            name: string;
            priceDelta: number;
            available: boolean;
        }[];
    }[];
};
type Category = { id: string; name: string; products: Product[] };
type Table = { public_id: string; table_number: string; is_active: boolean };
type CartLine = {
    product_id: string;
    quantity: number;
    notes: string;
    modifier_option_ids: string[];
};
type Cart = { table_id: string; items: CartLine[] };
type Recovery = {
    id: string;
    code: string;
    table: string;
    replacementId: string | null;
    lines: {
        productId: string;
        quantity: number;
        notes: string;
        options: { id: string }[];
    }[];
};
type RecoveryResponse = { replacement_id: string | null; quote: Quote | null };
type Quote = {
    quote_token: string;
    items: {
        name: string;
        quantity: number;
        line_total: number;
        options: { name: string }[];
    }[];
    pricing: {
        subtotal: number;
        service_charge: number;
        tax_amount: number;
        rounding_adjustment: number;
        grand_total: number;
    };
};
const props = defineProps<{
    tables: Table[];
    categories: Category[];
    serviceOpen: boolean;
    storageScope: string;
    recovery?: Recovery | null;
}>();
const emit = defineEmits<{ placed: [id: string] }>();
const table = ref(props.recovery?.table ?? '');
const portion = ref(1);
const search = ref('');
const productId = ref('');
const optionIds = ref<string[]>([]);
const notes = ref('');
const lines = ref<CartLine[]>(
    props.recovery?.lines.map((line) => ({
        product_id: line.productId,
        quantity: line.quantity,
        notes: line.notes,
        modifier_option_ids: line.options.map((option) => option.id),
    })) ?? [],
);
const offer = ref<Quote>();
const pending = usePendingPosRequest<{
    key: string;
    payload: Cart & { quote_token: string };
}>(
    'kopihub:pos-order:' +
        props.storageScope +
        (props.recovery ? ':recovery:' + props.recovery.id : ''),
);
const message = ref('');
const tried = ref(false);
const products = computed(() =>
    props.categories.flatMap((category) => category.products),
);
const product = computed(() =>
    products.value.find((item) => item.id === productId.value),
);
const listed = computed(() =>
    props.categories
        .map((category) => ({
            ...category,
            products: category.products.filter(
                (item) =>
                    (category.name + ' ' + item.name)
                        .toLocaleLowerCase('id-ID')
                        .includes(
                            search.value.trim().toLocaleLowerCase('id-ID'),
                        ) || item.id === productId.value,
            ),
        }))
        .filter((category) => category.products.length),
);
const quoteRequest = useHttp<Cart, Quote | RecoveryResponse>({
    table_id: '',
    items: [],
});
const submitRequest = useHttp<
    Cart & { quote_token: string },
    { public_id: string } | RecoveryResponse
>({ table_id: '', items: [], quote_token: '' });
const working = computed(
    () => quoteRequest.processing || submitRequest.processing,
);
const rupiah = new Intl.NumberFormat('id-ID', {
    style: 'currency',
    currency: 'IDR',
    maximumFractionDigits: 0,
});
watch(productId, () => {
    optionIds.value = [];
    notes.value = '';
    portion.value = 1;
    tried.value = false;
});
watch(
    () => JSON.stringify({ table: table.value, lines: lines.value }),
    () => {
        offer.value = undefined;
    },
);
const amountLabels = {
    subtotal: 'Subtotal',
    service_charge: 'Biaya layanan',
    tax_amount: 'Pajak',
    rounding_adjustment: 'Pembulatan',
    grand_total: 'Total',
};

function choices(group: Product['groups'][number]) {
    return group.options.filter(
        (option) => option.available && optionIds.value.includes(option.id),
    );
}

function select(group: Product['groups'][number], id: string) {
    if (optionIds.value.includes(id)) {
        optionIds.value = optionIds.value.filter((entry) => entry !== id);
    } else {
        if (group.max === 1)
            optionIds.value = optionIds.value.filter(
                (entry) => !group.options.some((option) => option.id === entry),
            );
        optionIds.value.push(id);
    }
}

function add() {
    tried.value = true;
    if (
        !product.value?.available ||
        product.value.groups.some(
            (group) => choices(group).length < group.min,
        ) ||
        portion.value < 1 ||
        portion.value > 99
    )
        return;
    lines.value.push({
        product_id: product.value.id,
        quantity: portion.value,
        notes: notes.value.trim(),
        modifier_option_ids: product.value.groups.flatMap((group) =>
            choices(group).map((option) => option.id),
        ),
    });
    productId.value = '';
    notes.value = '';
    tried.value = false;
}

function lineText(line: CartLine) {
    const item = products.value.find(({ id }) => id === line.product_id);
    const choices = item?.groups.flatMap((group) =>
        group.options.filter((option) =>
            line.modifier_option_ids.includes(option.id),
        ),
    );
    return [
        item?.name ?? 'Item tidak tersedia',
        ...(choices ?? []).map((option) => option.name),
    ].join(' · ');
}

function callbacks() {
    return {
        headers: { Accept: 'application/json' },
        onError: (errors: Record<string, string | string[]>) => {
            message.value = Object.values(errors).flat().join(' ');
        },
        onNetworkError: () => {
            message.value =
                'Koneksi terputus. Gunakan pengiriman ulang yang sama setelah tersambung.';
        },
        onHttpException: (response: { data: string }) => {
            try {
                const error: {
                    message?: string;
                    quote?: Quote;
                    changes?: { line: number; name?: string }[];
                } = JSON.parse(response.data);
                message.value = [
                    error.message,
                    error.changes
                        ?.map((line) => line.name ?? 'Baris ' + (line.line + 1))
                        .join(', '),
                ]
                    .filter(Boolean)
                    .join(' ');
                offer.value = error.quote;
            } catch {
                message.value = 'Pesanan belum dapat diproses.';
            }
        },
    };
}

async function review() {
    quoteRequest.table_id = table.value;
    quoteRequest.items = JSON.parse(JSON.stringify(lines.value)) as CartLine[];
    message.value = '';
    try {
        const form = quoteRequest.transform((data) =>
            props.recovery ? { items: data.items } : data,
        );
        const result = await form.post(
            props.recovery ? reorderQuote.url(props.recovery.id) : quote.url(),
            callbacks(),
        );
        if (!result) return;
        if ('replacement_id' in result) {
            if (result.replacement_id) emit('placed', result.replacement_id);
            else offer.value = result.quote ?? undefined;
        } else {
            offer.value = result;
        }
    } catch {
        /* Keep the cart while a quote cannot be accepted. */
    }
}

async function place() {
    if (!pending.value) {
        if (!offer.value) return;
        pending.value = {
            key: crypto.randomUUID(),
            payload: {
                table_id: table.value,
                items: JSON.parse(JSON.stringify(lines.value)) as CartLine[],
                quote_token: offer.value.quote_token,
            },
        };
    }
    const { key, payload } = pending.value;
    submitRequest.table_id = payload.table_id;
    submitRequest.items = payload.items;
    submitRequest.quote_token = payload.quote_token;
    const base = callbacks();

    try {
        const form = submitRequest.transform((data) =>
            props.recovery
                ? { items: data.items, quote_token: data.quote_token }
                : data,
        );
        const order = await form.post(
            props.recovery ? reorder.url(props.recovery.id) : store.url(),
            {
                ...base,
                headers: { ...base.headers, 'Idempotency-Key': key },
                onError: (errors) => {
                    pending.value = undefined;
                    base.onError(errors);
                },
                onHttpException: (response) => {
                    if (response.status < 500 && response.status !== 429)
                        pending.value = undefined;
                    base.onHttpException(response);
                },
            },
        );
        if (!order) return;
        pending.value = undefined;
        lines.value = [];
        offer.value = undefined;
        if ('public_id' in order) emit('placed', order.public_id);
        else if (order.replacement_id) emit('placed', order.replacement_id);
    } catch {
        /* Retain the submission identity until there is a definite result. */
    }
}
</script>

<template>
    <section class="m1-card grid gap-3" aria-labelledby="walk-in-heading">
        <h2 id="walk-in-heading" class="text-xl font-semibold">
            {{ recovery ? 'Pesan ulang ' + recovery.code : 'Pesanan langsung' }}
        </h2>
        <Link
            v-if="recovery?.replacementId"
            :href="index({ query: { order: recovery.replacementId } })"
            class="underline"
            >Buka pengganti</Link
        >
        <Link v-if="recovery" :href="index()" class="underline"
            >Kembali ke pesanan langsung</Link
        >
        <p v-if="!serviceOpen" class="text-sm text-amber-900">
            Penerimaan pesanan baru dijeda.
        </p>
        <p v-if="message" class="text-sm text-red-800" role="status">
            {{ message }}
        </p>
        <fieldset
            class="grid min-w-0 gap-3 disabled:opacity-60"
            :disabled="
                working ||
                !!pending ||
                !serviceOpen ||
                !!recovery?.replacementId
            "
        >
            <label class="m1-field"
                >Meja
                <select v-model="table" :disabled="!!recovery">
                    <option value="">Pilih meja</option>
                    <option
                        v-for="entry in tables.filter((row) => row.is_active)"
                        :key="entry.public_id"
                        :value="entry.public_id"
                    >
                        {{ entry.table_number }}
                    </option>
                </select>
            </label>
            <form class="grid gap-2" @submit.prevent="add">
                <label class="m1-field"
                    >Cari menu<input v-model="search" type="search"
                /></label>
                <label class="m1-field"
                    >Menu<select v-model="productId" required>
                        <option value="">Pilih menu</option>
                        <optgroup
                            v-for="category in listed"
                            :key="category.id"
                            :label="category.name"
                        >
                            <option
                                v-for="entry in category.products"
                                :key="entry.id"
                                :value="entry.id"
                                :disabled="!entry.available"
                            >
                                {{ entry.name }} ·
                                {{ rupiah.format(entry.basePrice)
                                }}{{ entry.available ? '' : ' · Habis' }}
                            </option>
                        </optgroup>
                    </select></label
                >
                <fieldset
                    v-for="group in product?.groups"
                    :key="group.id"
                    class="grid gap-1"
                >
                    <legend class="font-medium">
                        {{ group.name }} ·
                        {{ group.min ? 'Wajib ' + group.min : 'Opsional' }} ·
                        Maks {{ group.max }}
                    </legend>
                    <label
                        v-for="option in group.options"
                        :key="option.id"
                        class="flex min-h-8 items-center gap-2 text-sm"
                    >
                        <input
                            type="checkbox"
                            :checked="optionIds.includes(option.id)"
                            :disabled="
                                !option.available ||
                                (group.max !== 1 &&
                                    !optionIds.includes(option.id) &&
                                    choices(group).length >= group.max)
                            "
                            @change="select(group, option.id)"
                        />
                        {{ option.name
                        }}{{
                            option.priceDelta
                                ? ' · ' + rupiah.format(option.priceDelta)
                                : ''
                        }}{{ option.available ? '' : ' · Habis' }}
                    </label>
                    <p
                        v-if="tried && choices(group).length < group.min"
                        class="text-sm text-red-800"
                        role="alert"
                    >
                        Pilih minimal {{ group.min }} opsi.
                    </p>
                </fieldset>
                <template v-if="product">
                    <label class="m1-field"
                        >Jumlah<input
                            v-model.number="portion"
                            required
                            type="number"
                            min="1"
                            max="99"
                    /></label>
                    <label class="m1-field"
                        >Catatan item<input
                            v-model.trim="notes"
                            maxlength="250"
                    /></label>
                    <button class="m1-neutral" type="submit">
                        Tambahkan item
                    </button>
                </template>
            </form>
            <ul v-if="lines.length" class="grid gap-2">
                <li
                    v-for="(line, index) in lines"
                    :key="index"
                    class="flex justify-between gap-2 border-t border-slate-200 pt-2 text-sm"
                >
                    <p>
                        {{ line.quantity }} × {{ lineText(line)
                        }}<span v-if="line.notes" class="block">{{
                            line.notes
                        }}</span>
                    </p>
                    <button
                        type="button"
                        class="underline"
                        :aria-label="'Hapus ' + lineText(line)"
                        @click="lines.splice(index, 1)"
                    >
                        Hapus
                    </button>
                </li>
            </ul>
            <button
                v-if="!offer"
                type="button"
                class="m1-primary"
                :disabled="!table || !lines.length"
                @click="review"
            >
                Tinjau harga
            </button>
        </fieldset>
        <div
            v-if="offer && !pending"
            class="grid gap-2 border-t border-slate-200 pt-2 text-sm"
        >
            <h3 class="font-semibold">Ringkasan pesanan</h3>
            <p v-for="(item, index) in offer.items" :key="index">
                {{ item.quantity }} × {{ item.name }} ·
                {{ item.options.map((option) => option.name).join(', ') }}
                {{ rupiah.format(item.line_total) }}
            </p>
            <dl class="grid gap-1">
                <div
                    v-for="(label, key) in amountLabels"
                    :key="key"
                    class="flex justify-between gap-2"
                    :class="{ 'font-semibold': key === 'grand_total' }"
                >
                    <dt>{{ label }}</dt>
                    <dd>{{ rupiah.format(offer.pricing[key]) }}</dd>
                </div>
            </dl>
            <button
                type="button"
                class="m1-primary"
                :disabled="working || !serviceOpen"
                @click="place"
            >
                Buat pesanan
            </button>
        </div>
        <button
            v-if="pending"
            type="button"
            class="m1-neutral"
            :disabled="working"
            @click="place"
        >
            Periksa kiriman terakhir
        </button>
    </section>
</template>
