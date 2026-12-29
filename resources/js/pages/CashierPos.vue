<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { computed, nextTick, ref, watch } from 'vue';
import CashDrawerPanel from '@/components/CashDrawerPanel.vue';
import LiveConnectionStatus from '@/components/LiveConnectionStatus.vue';
import OutletDeadlinePanel from '@/components/OutletDeadlinePanel.vue';
import PosPaymentPanel from '@/components/PosPaymentPanel.vue';
import PosPaymentReviewPanel from '@/components/PosPaymentReviewPanel.vue';
import OrderApprovalForm from '@/components/OrderApprovalForm.vue';
import OrderCorrectionForm from '@/components/OrderCorrectionForm.vue';
import RefundPanel from '@/components/RefundPanel.vue';
import PosWalkIn from '@/components/PosWalkIn.vue';
import { useLiveScreen } from '@/lib/useLiveScreen';
import { index, production } from '@/routes/pos';
import { receipt } from '@/routes/pos/orders';
import { workspace } from '@/routes/staff';

type Order = {
    id: string;
    code: string;
    table: string;
    placed_at: string;
    deadline: string | null;
    flow: string;
    method: string | null;
    status: string;
    payment: string;
    attempt_status: string | null;
    walk_in: boolean;
    total: number;
    items: {
        id: number;
        product_id: string;
        modifier_ids: string[];
        name: string;
        quantity: number;
        notes: string | null;
        options: string[];
        status: string;
        total: number;
    }[];
};
type Page = { orders: Order[]; next: string | null; previous: string | null };
const props = defineProps<{
    outletId: number;
    actorId: number;
    outletName: string;
    storageScope: string;
    serviceOpen: boolean;
    deadlineWindow: InstanceType<
        typeof OutletDeadlinePanel
    >['$props']['window'];
    manager: boolean;
    filters: {
        code: string | null;
        table: string | null;
        order?: string;
        shift?: string;
    };
    tables: InstanceType<typeof PosWalkIn>['$props']['tables'];
    categories: InstanceType<typeof PosWalkIn>['$props']['categories'];
    recovery: InstanceType<typeof PosWalkIn>['$props']['recovery'];
    groups: Record<'waiting' | 'tabs' | 'review' | 'history', Page>;
    selected:
        | (Order & {
              hasReceipt: boolean;
              canCancel: boolean;
              cancellationRequested: boolean;
              withdrawalPending: boolean;
              canRemake: boolean;
              canWriteOff: boolean;
              canCorrect: boolean;
          })
        | null;
    paymentAttempt: InstanceType<typeof PosPaymentPanel>['$props']['attempt'];
    drawers: InstanceType<typeof CashDrawerPanel>['$props']['drawers'];
    refunds: InstanceType<typeof RefundPanel>['$props']['refunds'];
    refundSources: InstanceType<typeof RefundPanel>['$props']['sources'];
}>();
const code = ref(props.filters.code ?? '');
const table = ref(props.filters.table ?? '');
const resultCount = computed(() =>
    Object.values(props.groups).reduce(
        (total, group) => total + group.orders.length,
        0,
    ),
);
watch(
    () => props.filters,
    (query) => {
        code.value = query.code ?? '';
        table.value = query.table ?? '';
    },
);
const { mode, lastSync } = useLiveScreen(
    () => [
        { name: `outlet.${props.outletId}.pos`, private: true },
        { name: `outlet.${props.outletId}.catalog` },
    ],
    [
        'groups',
        'selected',
        'recovery',
        'paymentAttempt',
        'drawers',
        'serviceOpen',
        'tables',
        'categories',
        'deadlineWindow',
        'refunds',
        'refundSources',
    ],
);
const titles = {
    waiting: 'Menunggu Bayar',
    tabs: 'Tagihan Terbuka',
    review: 'Perlu Diperiksa',
    history: 'Riwayat',
};
const payment: Record<string, string> = {
    UNPAID: 'Belum bayar',
    IN_PROGRESS: 'Sedang diproses',
    NEEDS_REVIEW: 'Perlu diperiksa',
    PAID: 'Lunas',
    REFUND_PENDING: 'Refund diproses',
    REFUNDED: 'Dana dikembalikan',
    WRITTEN_OFF: 'Tagihan ditutup',
};
const methods: Record<string, string> = {
    CASH: 'Tunai',
    EDC_DEBIT: 'Debit',
    EDC_CREDIT: 'Kredit',
    STATIC_QRIS_POS: 'QRIS outlet',
    QRIS_GATEWAY: 'QRIS mandiri',
};
const flows: Record<string, string> = {
    PAY_AT_OUTLET_PREPAID: 'Bayar di outlet',
    PAY_LATER_POSTPAID: 'Bayar belakangan',
    QRIS_PREPAID: 'QRIS mandiri',
};
const terminal: Record<string, string> = {
    COMPLETED: 'Selesai',
    CANCELLED: 'Dibatalkan',
    EXPIRED: 'Kedaluwarsa',
    WRITTEN_OFF: 'Kerugian',
};
const rupiah = new Intl.NumberFormat('id-ID', {
    style: 'currency',
    currency: 'IDR',
    maximumFractionDigits: 0,
});
const when = new Intl.DateTimeFormat('id-ID', {
    dateStyle: 'short',
    timeStyle: 'medium',
});
function search() {
    router.get(
        index.url(),
        {
            code: code.value.trim() || undefined,
            table: table.value || undefined,
        },
        {
            preserveScroll: true,
            onSuccess: () => focusRegion('pos-search-results'),
        },
    );
}
function showPlaced(id: string) {
    router.get(
        index.url(),
        { order: id },
        { preserveScroll: true, onSuccess: focusSelected },
    );
}
function focusSelected() {
    return focusRegion('selected-heading');
}
function focusRegion(id: string) {
    return nextTick(() => document.getElementById(id)?.focus());
}
function updateDrawers() {
    router.reload({ only: ['drawers'] });
}

function updatePayment() {
    router.reload({
        only: [
            'groups',
            'selected',
            'paymentAttempt',
            'drawers',
            'deadlineWindow',
            'refunds',
            'refundSources',
        ],
    });
}
</script>

<template>
    <main class="m1-shell min-h-screen px-4 py-6 sm:px-6">
        <Head title="POS Kasir" />
        <div class="mx-auto grid max-w-7xl gap-4">
            <header class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <p class="m1-brand">{{ outletName }}</p>
                    <h1 class="text-3xl font-semibold">POS Kasir</h1>
                </div>
                <nav class="flex flex-wrap gap-2">
                    <Link :href="production()" class="m1-neutral"
                        >Produksi dan meja</Link
                    >
                    <Link :href="workspace()" class="m1-neutral"
                        >Operasi outlet</Link
                    >
                </nav>
            </header>
            <LiveConnectionStatus :mode="mode" :last-sync="lastSync" />
            <div
                class="grid items-start gap-4 xl:grid-cols-[minmax(0,2fr)_minmax(0,1fr)]"
            >
                <div class="grid gap-4">
                    <section
                        class="m1-card grid gap-3"
                        aria-labelledby="find-order"
                    >
                        <h2 id="find-order" class="text-xl font-semibold">
                            Cari pesanan
                        </h2>
                        <form
                            class="grid items-end gap-2 sm:grid-cols-[1fr_1fr_auto]"
                            @submit.prevent="search"
                        >
                            <label class="m1-field"
                                >Kode pesanan<input
                                    v-model="code"
                                    type="search"
                                    maxlength="10"
                                    autocomplete="off"
                            /></label>
                            <label class="m1-field"
                                >Meja<select v-model="table">
                                    <option value="">Semua meja</option>
                                    <option
                                        v-for="entry in tables"
                                        :key="entry.public_id"
                                        :value="entry.public_id"
                                    >
                                        {{ entry.table_number }}
                                    </option>
                                </select></label
                            >
                            <button type="submit" class="m1-primary">
                                Cari
                            </button>
                        </form>
                    </section>
                    <section
                        v-if="selected"
                        class="m1-card grid gap-2"
                        aria-labelledby="selected-heading"
                    >
                        <h2
                            id="selected-heading"
                            tabindex="-1"
                            class="text-xl font-semibold"
                        >
                            {{ selected.code }} · Meja {{ selected.table }}
                        </h2>
                        <p class="text-sm">
                            {{ when.format(new Date(selected.placed_at)) }} ·
                            {{
                                selected.walk_in
                                    ? 'Pesan di kasir'
                                    : 'Pesan dari meja'
                            }}
                        </p>
                        <p class="text-sm">
                            {{ flows[selected.flow]
                            }}<span v-if="selected.method">
                                · {{ methods[selected.method] }}</span
                            >
                            ·
                            {{
                                terminal[selected.status] ??
                                payment[selected.payment]
                            }}
                        </p>
                        <p
                            v-if="
                                selected.deadline &&
                                selected.status === 'OPEN' &&
                                selected.payment === 'UNPAID'
                            "
                            class="text-sm"
                        >
                            Tenggat
                            {{ when.format(new Date(selected.deadline)) }}
                        </p>
                        <ul class="grid gap-2">
                            <li
                                v-for="(item, position) in selected.items"
                                :key="position"
                                class="flex justify-between gap-3 border-b border-slate-200 pb-2 text-sm"
                            >
                                <p>
                                    {{ item.quantity }} × {{ item.name
                                    }}<span
                                        v-if="item.options.length"
                                        class="block"
                                        >{{ item.options.join(', ') }}</span
                                    ><span v-if="item.notes" class="block">{{
                                        item.notes
                                    }}</span
                                    ><span
                                        v-if="item.status === 'CANCELLED'"
                                        class="text-red-800"
                                    >
                                        · Dibatalkan</span
                                    >
                                </p>
                                <p>{{ rupiah.format(item.total) }}</p>
                            </li>
                        </ul>
                        <p class="text-right font-semibold">
                            Total {{ rupiah.format(selected.total) }}
                        </p>
                        <Link
                            v-if="selected.hasReceipt"
                            :href="receipt(selected.id)"
                            class="m1-neutral w-fit"
                            >Buka struk</Link
                        >
                        <p
                            v-if="selected.withdrawalPending"
                            role="status"
                            class="text-sm text-red-800"
                        >
                            Penagihan ditahan sampai pengantar mengonfirmasi
                            hasil penarikan.
                        </p>
                        <p
                            v-else-if="selected.cancellationRequested"
                            role="status"
                            class="text-sm"
                        >
                            Pengajuan pembatalan menunggu manajer.
                        </p>
                        <OrderApprovalForm
                            v-else-if="selected.canCancel"
                            :key="selected.id"
                            :order-id="selected.id"
                            kind="CANCELLATION"
                            :items="
                                selected.items.filter(
                                    (item) => item.status === 'ACTIVE',
                                )
                            "
                            @submitted="updatePayment"
                        />
                        <OrderApprovalForm
                            v-if="selected.canRemake"
                            :key="'remake-' + selected.id"
                            :order-id="selected.id"
                            kind="REMAKE"
                            :items="
                                selected.items.filter(
                                    (item) => item.status === 'ACTIVE',
                                )
                            "
                            @submitted="updatePayment"
                        />
                        <OrderApprovalForm
                            v-if="selected.canWriteOff"
                            :key="'loss-' + selected.id"
                            :order-id="selected.id"
                            kind="BAD_DEBT_WRITE_OFF"
                            :items="[]"
                            @submitted="updatePayment"
                        />
                        <RefundPanel
                            :key="'refund-' + selected.id"
                            :order-id="selected.id"
                            :actor-id="actorId"
                            :refunds="refunds"
                            :sources="refundSources"
                            :shifts="drawers.active"
                            @changed="updatePayment"
                        />
                        <OrderCorrectionForm
                            v-if="selected.canCorrect"
                            :key="'correction-' + selected.id"
                            :order-id="selected.id"
                            :items="
                                selected.items.filter(
                                    (item) => item.status === 'ACTIVE',
                                )
                            "
                            :categories="categories"
                            @changed="updatePayment"
                        />
                        <PosPaymentPanel
                            :key="selected.id"
                            :order-id="selected.id"
                            :storage-scope="storageScope"
                            :total="selected.total"
                            :deadline="selected.deadline"
                            :eligible="
                                selected.flow !== 'QRIS_PREPAID' &&
                                !selected.withdrawalPending &&
                                selected.status === 'OPEN' &&
                                selected.payment === 'UNPAID'
                            "
                            :attempt="paymentAttempt"
                            :drawers="drawers.active"
                            @changed="updatePayment"
                        />
                        <PosPaymentReviewPanel
                            v-if="paymentAttempt"
                            :key="paymentAttempt.attempt_public_id"
                            :attempt="paymentAttempt"
                            :order-id="selected.id"
                            :storage-scope="storageScope"
                            @changed="updatePayment"
                        />
                    </section>
                    <div class="grid items-start gap-3 lg:grid-cols-2">
                        <h2
                            id="pos-search-results"
                            tabindex="-1"
                            class="text-lg font-semibold lg:col-span-2"
                        >
                            {{
                                filters.code || filters.table
                                    ? 'Hasil pencarian'
                                    : 'Daftar pesanan'
                            }}
                            <span
                                v-if="filters.code || filters.table"
                                class="text-sm font-normal"
                            >
                                ·
                                {{
                                    resultCount
                                        ? resultCount +
                                          ' pesanan pada halaman ini'
                                        : 'Tidak ada pesanan'
                                }}
                            </span>
                        </h2>
                        <section
                            v-for="(title, key) in titles"
                            :key="key"
                            class="m1-card grid gap-2"
                        >
                            <h2 class="text-lg font-semibold">{{ title }}</h2>
                            <p
                                v-if="!groups[key].orders.length"
                                class="text-sm text-slate-600"
                            >
                                Tidak ada pesanan.
                            </p>
                            <ul v-else class="grid gap-2">
                                <li
                                    v-for="order in groups[key].orders"
                                    :key="order.id"
                                >
                                    <Link
                                        :href="
                                            index({
                                                query: {
                                                    code:
                                                        filters.code ??
                                                        undefined,
                                                    table:
                                                        filters.table ??
                                                        undefined,
                                                    order: order.id,
                                                },
                                            })
                                        "
                                        class="block rounded-lg border border-slate-200 p-3 hover:bg-slate-50"
                                        @success="focusSelected"
                                        :aria-current="
                                            selected?.id === order.id
                                                ? 'true'
                                                : undefined
                                        "
                                    >
                                        <div
                                            class="flex justify-between gap-2 font-semibold"
                                        >
                                            <p>
                                                {{ order.code }} · Meja
                                                {{ order.table }}
                                            </p>
                                            <p>
                                                {{ rupiah.format(order.total) }}
                                            </p>
                                        </div>
                                        <p class="text-sm">
                                            {{
                                                when.format(
                                                    new Date(order.placed_at),
                                                )
                                            }}
                                            ·
                                            {{
                                                order.walk_in
                                                    ? 'Kasir'
                                                    : 'QR meja'
                                            }}
                                        </p>
                                        <p class="text-sm">
                                            {{
                                                order.items
                                                    .slice(0, 3)
                                                    .map(
                                                        (item) =>
                                                            item.quantity +
                                                            ' × ' +
                                                            item.name +
                                                            (item.options.length
                                                                ? ' (' +
                                                                  item.options.join(
                                                                      ', ',
                                                                  ) +
                                                                  ')'
                                                                : ''),
                                                    )
                                                    .join(', ')
                                            }}<span
                                                v-if="order.items.length > 3"
                                            >
                                                dan
                                                {{ order.items.length - 3 }}
                                                lainnya</span
                                            >
                                        </p>
                                        <p class="text-sm">
                                            {{
                                                order.method
                                                    ? methods[order.method]
                                                    : flows[order.flow]
                                            }}
                                            ·
                                            {{
                                                key === 'review'
                                                    ? 'Perlu diperiksa'
                                                    : (terminal[order.status] ??
                                                      payment[order.payment])
                                            }}
                                        </p>
                                    </Link>
                                </li>
                            </ul>
                            <div class="flex gap-3 text-sm">
                                <Link
                                    v-if="groups[key].previous"
                                    :href="groups[key].previous"
                                    preserve-scroll
                                    class="underline"
                                    >Sebelumnya</Link
                                >
                                <Link
                                    v-if="groups[key].next"
                                    :href="groups[key].next"
                                    preserve-scroll
                                    class="underline"
                                    >Berikutnya</Link
                                >
                            </div>
                        </section>
                    </div>
                </div>
                <div class="grid gap-4">
                    <OutletDeadlinePanel
                        :window="deadlineWindow"
                        :storage-scope="storageScope"
                        @changed="updatePayment"
                    />
                    <PosWalkIn
                        :key="recovery?.id ?? 'walk-in'"
                        :recovery="recovery"
                        :storage-scope="storageScope"
                        :categories="categories"
                        :tables="tables"
                        :service-open="serviceOpen"
                        @placed="showPlaced"
                    />
                    <CashDrawerPanel
                        :storage-scope="storageScope"
                        :drawers="drawers"
                        :manager="manager"
                        @changed="updateDrawers"
                    />
                </div>
            </div>
        </div>
    </main>
</template>
