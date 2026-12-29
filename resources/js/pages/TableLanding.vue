<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { computed, onMounted, onUnmounted, ref, watch } from 'vue';
import GuestCheckoutPanel from '@/components/GuestCheckoutPanel.vue';
import LiveConnectionStatus from '@/components/LiveConnectionStatus.vue';
import { useLiveScreen } from '@/lib/useLiveScreen';
import { menu } from '@/routes/guest';
import { show } from '@/routes/guest/orders';

type Option = {
    id: string;
    name: string;
    priceDelta: number;
    available: boolean;
};
type Group = {
    id: string;
    name: string;
    min: number;
    max: number;
    options: Option[];
};
type Product = {
    id: string;
    name: string;
    description: string | null;
    basePrice: number;
    available: boolean;
    groups: Group[];
};
type Category = { id: string; name: string; products: Product[] };
type CartLine = {
    productId: string;
    name: string;
    options: { id: string; name: string }[];
    notes: string;
    quantity: number;
    unitPrice: number;
};

const props = defineProps<{
    tableNumber: string | null;
    sessionActive: boolean;
    cartScope: string | null;
    outletName: string | null;
    outletId: number | null;
    serviceOpen: boolean;
    payLaterAvailable: boolean;
    pauseReason: string | null;
    categories: Category[];
    lastOrderId: string | null;
    recovery: {
        id: string;
        code: string;
        tableNumber: string;
        available: boolean;
        sameTable: boolean;
        lines: CartLine[];
        replacementId: string | null;
    } | null;
}>();
const { mode: liveMode, lastSync } = useLiveScreen(
    () =>
        props.outletId ? [{ name: `outlet.${props.outletId}.catalog` }] : [],
    [
        'outletName',
        'outletId',
        'sessionActive',
        'tableNumber',
        'cartScope',
        'serviceOpen',
        'payLaterAvailable',
        'pauseReason',
        'categories',
        'lastOrderId',
        'recovery',
    ],
);

const lines = ref<CartLine[]>([]);
const storageFailed = ref(false);
const offline = ref(false);
const search = ref('');
const sheet = ref<HTMLDialogElement>();
const product = ref<Product>();
const selected = ref<string[]>([]);
const notes = ref('');
const attempted = ref(false);
const submissionPending = ref(false);

const rupiah = new Intl.NumberFormat('id-ID', {
    style: 'currency',
    currency: 'IDR',
    maximumFractionDigits: 0,
});
const storageKey = computed(() =>
    props.cartScope
        ? 'kopihub:cart:v1:' +
          props.cartScope +
          (props.recovery ? ':recovery:' + props.recovery.id : '')
        : null,
);
const checkoutItems = computed(() =>
    lines.value.map((line) => ({
        product_id: line.productId,
        quantity: line.quantity,
        notes: line.notes,
        modifier_option_ids: line.options.map((option) => option.id),
    })),
);
const categories = computed(() => {
    const term = search.value.trim().toLocaleLowerCase('id-ID');

    return props.categories
        .map((category) => ({
            ...category,
            products: category.name.toLocaleLowerCase('id-ID').includes(term)
                ? category.products
                : category.products.filter((item) =>
                      item.name.toLocaleLowerCase('id-ID').includes(term),
                  ),
        }))
        .filter((category) => category.products.length);
});
const products = computed(
    () =>
        new Map(
            props.categories.flatMap((category) =>
                category.products.map((item) => [item.id, item] as const),
            ),
        ),
);
watch(products, (items) => {
    if (!product.value) return;
    const current = items.get(product.value.id);
    if (!current?.available) {
        sheet.value?.close();
        product.value = undefined;
        return;
    }
    product.value = current;
    const available = new Set(
        current.groups.flatMap((group) =>
            group.options
                .filter((option) => option.available)
                .map((option) => option.id),
        ),
    );
    selected.value = selected.value.filter((id) => available.has(id));
});
const chosenOptions = computed(
    () =>
        product.value?.groups.flatMap((group) =>
            group.options.filter((option) =>
                selected.value.includes(option.id),
            ),
        ) ?? [],
);
const unitPrice = computed(
    () =>
        (product.value?.basePrice ?? 0) +
        chosenOptions.value.reduce(
            (total, option) => total + option.priceDelta,
            0,
        ),
);
const subtotal = computed(() =>
    lines.value.reduce(
        (total, line) => total + line.unitPrice * line.quantity,
        0,
    ),
);

function isStoredLine(value: unknown): value is CartLine {
    if (typeof value !== 'object' || value === null) {
        return false;
    }

    const line = value as Partial<CartLine>;

    return (
        typeof line.productId === 'string' &&
        typeof line.name === 'string' &&
        typeof line.notes === 'string' &&
        typeof line.quantity === 'number' &&
        Number.isSafeInteger(line.quantity) &&
        line.quantity > 0 &&
        line.quantity <= 99 &&
        typeof line.unitPrice === 'number' &&
        Number.isSafeInteger(line.unitPrice) &&
        Array.isArray(line.options) &&
        line.options.every(
            (option) =>
                option &&
                typeof option.id === 'string' &&
                typeof option.name === 'string',
        )
    );
}

function restore(key: string | null) {
    lines.value = [];
    storageFailed.value = false;

    if (!key) {
        return;
    }

    try {
        const stored = window.localStorage.getItem(key);
        const saved: unknown =
            stored === null
                ? (props.recovery?.lines ?? []).map((line) => ({ ...line }))
                : JSON.parse(stored);
        lines.value = Array.isArray(saved) ? saved.filter(isStoredLine) : [];
    } catch {
        storageFailed.value = true;
    }
}

function persist() {
    if (!storageKey.value) {
        return;
    }

    try {
        window.localStorage.setItem(
            storageKey.value,
            JSON.stringify(lines.value),
        );
        storageFailed.value = false;
    } catch {
        storageFailed.value = true;
    }
}

function clearSubmittedCart() {
    lines.value = [];
    persist();
}

function connectionChanged() {
    offline.value = !navigator.onLine;
}

function syncCart(event: StorageEvent) {
    if (event.key === storageKey.value || event.key === null) {
        restore(storageKey.value);
    }
}

onMounted(() => {
    restore(storageKey.value);
    connectionChanged();
    window.addEventListener('online', connectionChanged);
    window.addEventListener('offline', connectionChanged);
    window.addEventListener('storage', syncCart);
});
onUnmounted(() => {
    window.removeEventListener('online', connectionChanged);
    window.removeEventListener('offline', connectionChanged);
    window.removeEventListener('storage', syncCart);
});
watch(storageKey, (key) => {
    submissionPending.value = false;
    if (sheet.value?.open) {
        sheet.value.close();
    }
    restore(key);
});

function open(item: Product) {
    product.value = item;
    selected.value = [];
    notes.value = '';
    attempted.value = false;
    sheet.value?.showModal();
}

function selectedCount(group: Group) {
    return group.options.filter((option) => selected.value.includes(option.id))
        .length;
}

function toggle(group: Group, option: Option) {
    if (selected.value.includes(option.id)) {
        selected.value = selected.value.filter((id) => id !== option.id);
    } else if (group.max === 1) {
        selected.value = selected.value.filter(
            (id) => !group.options.some((entry) => entry.id === id),
        );
        selected.value.push(option.id);
    } else if (selectedCount(group) < group.max) {
        selected.value.push(option.id);
    }
}

function lineKey(line: CartLine) {
    return JSON.stringify([
        line.productId,
        line.options.map((option) => option.id).sort(),
        line.notes,
        line.unitPrice,
    ]);
}

function add() {
    attempted.value = true;
    const item = product.value;

    if (
        !props.serviceOpen ||
        !item ||
        !products.value.get(item.id)?.available ||
        item.groups.some((group) => selectedCount(group) < group.min)
    ) {
        return;
    }

    const line = {
        productId: item.id,
        name: item.name,
        options: chosenOptions.value.map(({ id, name }) => ({ id, name })),
        notes: notes.value.trim(),
        quantity: 1,
        unitPrice: unitPrice.value,
    };
    const existing = lines.value.find(
        (entry) => lineKey(entry) === lineKey(line),
    );

    if (existing) {
        existing.quantity = Math.min(99, existing.quantity + 1);
    } else {
        lines.value.push(line);
    }

    persist();
    sheet.value?.close();
}

function changeQuantity(line: CartLine, delta: number) {
    line.quantity = Math.min(99, line.quantity + delta);

    if (line.quantity === 0) {
        lines.value = lines.value.filter((entry) => entry !== line);
    }

    persist();
}

function needsReview(line: CartLine) {
    const item = products.value.get(line.productId);

    if (!item?.available) {
        return true;
    }

    const options = item.groups.flatMap((group) => group.options);
    const matches = line.options.map((option) =>
        options.find((entry) => entry.id === option.id),
    );
    const changedLimits = item.groups.some((group) => {
        const count = matches.filter((option) =>
            group.options.includes(option as Option),
        ).length;

        return count < group.min || count > group.max;
    });

    return (
        changedLimits ||
        matches.some((option) => !option?.available) ||
        item.basePrice +
            matches.reduce(
                (sum, option) => sum + (option?.priceDelta ?? 0),
                0,
            ) !==
            line.unitPrice
    );
}
</script>

<template>
    <main class="m1-shell min-h-screen px-[16px] py-6 wrap-anywhere sm:px-6">
        <div v-if="recovery" class="m1-card mx-auto mb-4 grid max-w-5xl gap-2">
            <p class="font-semibold">Pulihkan pesanan {{ recovery.code }}</p>
            <Link
                v-if="recovery.replacementId"
                :href="show(recovery.replacementId)"
                class="underline"
                >Lihat pesanan pengganti</Link
            >
            <p v-else-if="!recovery.sameTable">
                Pindai QR aktif meja {{ recovery.tableNumber }}, lalu buka
                kembali pesanan asal.
            </p>
            <p v-else-if="!recovery.available">
                Pesanan belum dapat dibuat ulang. Periksa status pembayaran
                pesanan asal.
            </p>
            <Link :href="show(recovery.id)" class="underline"
                >Lihat pesanan asal</Link
            >
            <Link v-if="sessionActive" :href="menu()" class="underline"
                >Kembali ke keranjang biasa</Link
            >
        </div>
        <Head
            :title="
                sessionActive ? 'Menu · Meja ' + tableNumber : 'Pindai QR meja'
            "
        />
        <section
            v-if="!sessionActive"
            class="m1-card mx-auto mt-10 w-full max-w-sm text-center"
        >
            <h1 class="text-2xl font-semibold">Pindai QR meja</h1>
            <p class="mt-3 text-slate-600">
                Pindai QR aktif di meja untuk membuka sesi pemesanan.
            </p>
        </section>

        <div v-else class="mx-auto max-w-5xl">
            <header
                class="mb-5 flex flex-wrap items-center justify-between gap-3"
            >
                <div>
                    <p class="m1-brand">{{ outletName }}</p>
                    <h1 class="text-3xl font-semibold">Menu</h1>
                </div>
                <p
                    class="rounded-full bg-amber-100 px-4 py-2 font-semibold text-amber-950"
                >
                    Meja {{ tableNumber }}
                </p>
            </header>
            <LiveConnectionStatus
                class="mb-4"
                :mode="liveMode"
                :last-sync="lastSync"
            />
            <p
                v-if="!serviceOpen"
                role="status"
                class="mb-4 rounded-lg bg-amber-100 p-3 text-amber-950"
            >
                Pemesanan sedang dijeda. {{ pauseReason }}
            </p>
            <p
                v-if="offline"
                role="status"
                class="mb-4 rounded-lg bg-amber-100 p-3 text-amber-950"
            >
                Koneksi terputus. Keranjang tetap tersedia di perangkat ini.
            </p>
            <p
                v-if="storageFailed"
                role="status"
                class="mb-4 rounded-lg bg-amber-100 p-3 text-amber-950"
            >
                Browser tidak dapat memulihkan atau menyimpan keranjang. Periksa
                isi keranjang sebelum memuat ulang halaman.
            </p>

            <div
                class="grid grid-cols-1 gap-5 md:grid-cols-[minmax(0,2fr)_minmax(0,1fr)]"
            >
                <div class="min-w-0">
                    <label for="guest-menu-search" class="sr-only"
                        >Cari menu</label
                    >
                    <input
                        id="guest-menu-search"
                        v-model="search"
                        type="search"
                        placeholder="Cari menu"
                        class="mb-4 w-full rounded-lg border border-slate-300 bg-white p-3 text-slate-950"
                    />
                    <p v-if="!categories.length" class="m1-card">
                        {{
                            search.trim()
                                ? 'Menu tidak ditemukan.'
                                : 'Belum ada menu.'
                        }}
                    </p>
                    <section
                        v-for="category in categories"
                        :key="category.id"
                        class="mb-5"
                    >
                        <h2 class="mb-2 text-xl font-semibold">
                            {{ category.name }}
                        </h2>
                        <ul class="grid gap-2">
                            <li
                                v-for="item in category.products"
                                :key="item.id"
                            >
                                <button
                                    type="button"
                                    class="m1-card flex w-full flex-wrap items-center justify-between gap-2 p-[16px] text-left disabled:opacity-70"
                                    :disabled="
                                        !serviceOpen ||
                                        !item.available ||
                                        submissionPending
                                    "
                                    @click="open(item)"
                                >
                                    <span class="min-w-0">
                                        <span class="block font-semibold">{{
                                            item.name
                                        }}</span>
                                        <span
                                            v-if="item.description"
                                            class="block text-sm text-slate-600"
                                            >{{ item.description }}</span
                                        >
                                    </span>
                                    <span class="shrink-0 text-right">
                                        <span class="block font-semibold">{{
                                            rupiah.format(item.basePrice)
                                        }}</span>
                                        <span
                                            v-if="!item.available"
                                            class="text-sm font-medium text-red-800"
                                            >Habis</span
                                        >
                                    </span>
                                </button>
                            </li>
                        </ul>
                    </section>
                </div>

                <section
                    class="m1-card min-w-0 self-start p-[16px]"
                    aria-labelledby="cart-heading"
                >
                    <h2 id="cart-heading" class="text-xl font-semibold">
                        Keranjang
                    </h2>
                    <p v-if="!lines.length" class="mt-2 text-slate-600">
                        Keranjang masih kosong.
                    </p>
                    <ul v-else class="grid">
                        <li
                            v-for="line in lines"
                            :key="lineKey(line)"
                            class="grid gap-1 border-b border-slate-200 py-3"
                        >
                            <p class="font-semibold">{{ line.name }}</p>
                            <p
                                v-if="line.options.length"
                                class="text-sm text-slate-600"
                            >
                                {{
                                    line.options
                                        .map((option) => option.name)
                                        .join(', ')
                                }}
                            </p>
                            <p
                                v-if="line.notes"
                                class="text-sm break-words text-slate-600"
                            >
                                {{ line.notes }}
                            </p>
                            <p
                                v-if="needsReview(line)"
                                class="text-sm text-red-800"
                            >
                                Harga atau pilihan berubah. Hapus dan pilih
                                ulang item ini.
                            </p>
                            <div
                                class="flex flex-wrap items-center justify-between gap-2"
                            >
                                <p>
                                    {{
                                        rupiah.format(
                                            line.unitPrice * line.quantity,
                                        )
                                    }}
                                </p>
                                <div class="flex items-center gap-1">
                                    <button
                                        type="button"
                                        :aria-label="
                                            'Kurangi jumlah ' + line.name
                                        "
                                        class="min-h-11 min-w-11 rounded border border-slate-300"
                                        :disabled="submissionPending"
                                        @click="changeQuantity(line, -1)"
                                    >
                                        −
                                    </button>
                                    <span
                                        class="min-w-5 text-center tabular-nums"
                                        >{{ line.quantity }}</span
                                    >
                                    <button
                                        type="button"
                                        :aria-label="
                                            'Tambah jumlah ' + line.name
                                        "
                                        :disabled="
                                            needsReview(line) ||
                                            !serviceOpen ||
                                            submissionPending ||
                                            line.quantity >= 99
                                        "
                                        class="min-h-11 min-w-11 rounded border border-slate-300 disabled:opacity-50"
                                        @click="changeQuantity(line, 1)"
                                    >
                                        +
                                    </button>
                                    <button
                                        v-if="recovery"
                                        type="button"
                                        class="min-h-11 px-2 underline"
                                        :disabled="submissionPending"
                                        :aria-label="'Hapus ' + line.name"
                                        @click="
                                            changeQuantity(line, -line.quantity)
                                        "
                                    >
                                        Hapus
                                    </button>
                                </div>
                            </div>
                        </li>
                    </ul>
                    <dl
                        v-if="lines.length"
                        class="mt-4 flex flex-wrap justify-between gap-x-[8px] font-semibold"
                    >
                        <dt>Subtotal</dt>
                        <dd>{{ rupiah.format(subtotal) }}</dd>
                    </dl>
                    <GuestCheckoutPanel
                        v-if="storageKey"
                        :key="storageKey"
                        :storage-key="storageKey + ':pending'"
                        :recovery-id="recovery?.id"
                        :items="checkoutItems"
                        :ordering-enabled="
                            serviceOpen &&
                            (!recovery ||
                                (recovery.available && !recovery.replacementId))
                        "
                        :pay-later-available="payLaterAvailable && !recovery"
                        :online="!offline"
                        :cart-subtotal="subtotal"
                        @pending="submissionPending = $event"
                        @submitted="clearSubmittedCart"
                    />
                    <Link
                        v-if="lastOrderId"
                        :href="show(lastOrderId)"
                        class="mt-3 inline-block underline"
                        >Lacak pesanan terakhir</Link
                    >
                </section>
            </div>

            <dialog
                ref="sheet"
                aria-labelledby="modifier-heading"
                class="fixed inset-x-0 top-auto bottom-0 m-0 max-h-[85dvh] w-full max-w-none overflow-y-auto rounded-t-2xl bg-white p-[16px] text-slate-950 shadow-xl backdrop:bg-slate-950/60 sm:mx-auto sm:max-w-lg"
            >
                <form
                    v-if="product"
                    class="grid min-w-0 grid-cols-1 gap-4"
                    @submit.prevent="add"
                >
                    <header
                        class="flex flex-wrap items-start justify-between gap-2"
                    >
                        <h2 id="modifier-heading" class="text-xl font-semibold">
                            {{ product.name }}
                        </h2>
                        <button
                            type="button"
                            class="min-h-11 rounded px-3 underline"
                            @click="sheet?.close()"
                        >
                            Tutup
                        </button>
                    </header>
                    <fieldset
                        v-for="group in product.groups"
                        :key="group.id"
                        class="grid min-w-0 gap-1"
                    >
                        <legend class="font-semibold">{{ group.name }}</legend>
                        <p class="text-sm text-slate-600">
                            {{
                                group.min
                                    ? 'Wajib · Minimal ' + group.min
                                    : 'Opsional'
                            }}
                            · Maksimal {{ group.max }}
                        </p>
                        <label
                            v-for="option in group.options"
                            :key="option.id"
                            class="flex min-h-11 items-center gap-2"
                        >
                            <input
                                type="checkbox"
                                :checked="selected.includes(option.id)"
                                :disabled="
                                    !option.available ||
                                    (!selected.includes(option.id) &&
                                        group.max !== 1 &&
                                        selectedCount(group) >= group.max)
                                "
                                @change="toggle(group, option)"
                            />
                            <span
                                >{{ option.name
                                }}{{
                                    option.priceDelta
                                        ? ' · ' +
                                          rupiah.format(option.priceDelta)
                                        : ''
                                }}</span
                            >
                            <span
                                v-if="!option.available"
                                class="text-sm text-red-800"
                                >Habis</span
                            >
                        </label>
                        <p
                            v-if="attempted && selectedCount(group) < group.min"
                            role="alert"
                            class="text-sm text-red-800"
                        >
                            Pilih minimal {{ group.min }} opsi.
                        </p>
                    </fieldset>
                    <label class="grid gap-1 font-semibold">
                        Catatan item
                        <textarea
                            v-model="notes"
                            maxlength="250"
                            rows="2"
                            class="w-full min-w-0 rounded-lg border border-slate-300 p-2 font-normal"
                        />
                    </label>
                    <button
                        type="submit"
                        :disabled="!serviceOpen"
                        class="m1-primary min-h-11 disabled:opacity-50"
                    >
                        Tambah · {{ rupiah.format(unitPrice) }}
                    </button>
                </form>
            </dialog>
        </div>
    </main>
</template>
