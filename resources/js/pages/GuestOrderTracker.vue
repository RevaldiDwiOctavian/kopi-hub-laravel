<script setup lang="ts">
import { Head, Link, router, useHttp } from '@inertiajs/vue3';
import { ref } from 'vue';
import LiveConnectionStatus from '@/components/LiveConnectionStatus.vue';
import { useLiveScreen } from '@/lib/useLiveScreen';
import { menu } from '@/routes/guest';
import { cancel, receipt, show } from '@/routes/guest/orders';

type Status = {
    id: string;
    shortCode: string;
    orderStatus: string;
    paymentStatus: string;
    placedAt: string;
};
type Detail = Status & {
    tableNumber: string;
    paymentFlow: string;
    productionStatus: string | null;
    deliveryStatus: string | null;
    paymentExpiresAt: string | null;
    canCancel: boolean;
    canRecover: boolean;
    replacementId: string | null;
    hasReceipt: boolean;
    pricing: {
        subtotal: number;
        service_charge: number;
        tax_amount: number;
        rounding_adjustment: number;
        grand_total: number;
    };
    items: {
        name: string;
        quantity: number;
        lineTotal: number;
        notes: string | null;
        status: string;
        modifiers: string[];
    }[];
};
const props = defineProps<{ order: Detail; history: Status[] }>();
const confirming = ref(false);
const cancellation = useHttp<Record<string, never>, { recovery_url: string }>(
    {},
);
const cancelMessage = ref('');
const { mode: liveMode, lastSync } = useLiveScreen(
    () => [{ name: `guest-order.${props.order.id}`, private: true }],
    ['order', 'history'],
);

async function cancelOrder() {
    cancelMessage.value = '';
    try {
        const result = await cancellation.post(cancel.url(props.order.id), {
            headers: { Accept: 'application/json' },
            onHttpException: (response) => {
                try {
                    cancelMessage.value = JSON.parse(response.data).message;
                } catch {
                    cancelMessage.value = 'Pesanan belum dapat dibatalkan.';
                }
                router.reload({ only: ['order'] });
            },
            onNetworkError: () => {
                cancelMessage.value =
                    'Hasil pembatalan belum diketahui. Coba lagi pada pesanan ini.';
            },
        });
        if (result) router.visit(result.recovery_url);
    } catch {
        /* Keep the same order available for a retry. */
    }
}

const rupiah = new Intl.NumberFormat('id-ID', {
    style: 'currency',
    currency: 'IDR',
    maximumFractionDigits: 0,
});
const time = new Intl.DateTimeFormat('id-ID', {
    dateStyle: 'medium',
    timeStyle: 'short',
});
const payment: Record<string, string> = {
    UNPAID: 'Belum bayar',
    IN_PROGRESS: 'Pembayaran diproses',
    NEEDS_REVIEW: 'Pembayaran perlu diperiksa',
    PAID: 'Sudah dibayar',
    REFUND_PENDING: 'Pengembalian dana diproses',
    REFUNDED: 'Dana dikembalikan',
    WRITTEN_OFF: 'Tagihan ditutup',
};
const production: Record<string, string> = {
    QUEUED: 'Menunggu diracik',
    BREWING: 'Sedang diracik',
    READY: 'Selesai diracik',
    CANCELLED: 'Dibatalkan',
};
const delivery: Record<string, string> = {
    NOT_READY: 'Belum siap diantar',
    WAITING_PICKUP: 'Siap diantar',
    DELIVERING: 'Sedang diantar',
    DELIVERED: 'Sudah diantar',
    CANCELLED: 'Dibatalkan',
};
const lifecycle: Record<string, string> = {
    COMPLETED: 'Selesai',
    CANCELLED: 'Dibatalkan',
    EXPIRED: 'Kedaluwarsa',
    WRITTEN_OFF: 'Tagihan ditutup',
};
const flows: Record<string, string> = {
    PAY_LATER_POSTPAID: 'Bayar belakangan',
    PAY_AT_OUTLET_PREPAID: 'Bayar di outlet',
    QRIS_PREPAID: 'QRIS',
};
</script>

<template>
    <main class="m1-shell min-h-screen px-[16px] py-6 wrap-anywhere">
        <Head :title="'Pesanan ' + order.shortCode" />
        <div class="mx-auto grid max-w-lg grid-cols-1 gap-4">
            <LiveConnectionStatus :mode="liveMode" :last-sync="lastSync" />
            <Link :href="menu()" class="w-fit underline">Kembali ke menu</Link>
            <section class="m1-card grid min-w-0 grid-cols-1 gap-3 p-[16px]">
                <p class="m1-brand">Meja {{ order.tableNumber }}</p>
                <h1 class="text-3xl font-semibold">
                    Pesanan {{ order.shortCode }}
                </h1>
                <Link
                    v-if="order.hasReceipt"
                    :href="receipt(order.id)"
                    class="m1-neutral w-fit"
                    >Lihat struk digital</Link
                >
                <p class="text-sm text-slate-600">
                    {{ time.format(new Date(order.placedAt)) }}
                </p>
                <p
                    v-if="lifecycle[order.orderStatus]"
                    class="rounded bg-amber-100 p-2 font-medium text-amber-950"
                >
                    {{ lifecycle[order.orderStatus] }}
                </p>
                <dl class="grid gap-2" aria-live="polite" aria-atomic="true">
                    <div>
                        <dt class="text-sm text-slate-600">
                            Pembayaran · {{ flows[order.paymentFlow] }}
                        </dt>
                        <dd>{{ payment[order.paymentStatus] }}</dd>
                    </div>
                    <div>
                        <dt class="text-sm text-slate-600">Produksi</dt>
                        <dd>
                            {{
                                order.productionStatus
                                    ? production[order.productionStatus]
                                    : 'Belum masuk bar'
                            }}
                        </dd>
                    </div>
                    <div v-if="order.deliveryStatus">
                        <dt class="text-sm text-slate-600">Pengantaran</dt>
                        <dd>{{ delivery[order.deliveryStatus] }}</dd>
                    </div>
                </dl>
                <p
                    v-if="
                        order.productionStatus === 'READY' &&
                        ['WAITING_PICKUP', 'DELIVERING'].includes(
                            order.deliveryStatus ?? '',
                        )
                    "
                >
                    Tunggu di meja {{ order.tableNumber }}. Staf akan mengantar
                    pesanan.
                </p>
                <p
                    v-if="
                        order.orderStatus === 'OPEN' &&
                        order.paymentStatus === 'UNPAID' &&
                        order.paymentFlow === 'PAY_LATER_POSTPAID'
                    "
                >
                    Tunjukkan kode {{ order.shortCode }} kepada kasir untuk
                    melunasi sebelum pulang.
                </p>
                <p
                    v-if="
                        order.orderStatus === 'OPEN' &&
                        order.paymentStatus === 'UNPAID' &&
                        order.paymentExpiresAt
                    "
                >
                    Bayar di kasir paling lambat
                    {{ time.format(new Date(order.paymentExpiresAt)) }}.
                    Tunjukkan kode {{ order.shortCode }}.
                </p>
                <p
                    v-if="order.paymentStatus === 'NEEDS_REVIEW'"
                    class="text-sm text-amber-900"
                >
                    Kasir sedang memeriksa pembayaran. Tunggu hasil sebelum
                    membayar lagi.
                </p>
                <Link
                    v-if="order.replacementId"
                    :href="show(order.replacementId)"
                    class="m1-primary w-fit"
                    >Lihat pesanan pengganti</Link
                >
                <Link
                    v-else-if="order.canRecover"
                    :href="menu({ query: { recovery: order.id } })"
                    class="m1-primary w-fit"
                >
                    {{
                        order.orderStatus === 'EXPIRED'
                            ? 'Pesan ulang'
                            : 'Perbaiki pesanan'
                    }}
                </Link>
                <button
                    v-else-if="order.canCancel && !confirming"
                    type="button"
                    class="m1-neutral w-fit"
                    @click="confirming = true"
                >
                    Batalkan pesanan
                </button>
                <div
                    v-if="order.canCancel && confirming"
                    class="grid gap-2 rounded border border-slate-200 p-3"
                >
                    <p>
                        Kode {{ order.shortCode }} akan dibatalkan. Kamu bisa
                        mengubah item dari keranjang.
                    </p>
                    <div class="flex gap-2">
                        <button
                            class="m1-neutral"
                            type="button"
                            @click="confirming = false"
                        >
                            Kembali
                        </button>
                        <button
                            class="m1-primary"
                            type="button"
                            :disabled="cancellation.processing"
                            @click="cancelOrder"
                        >
                            Batalkan dan perbaiki
                        </button>
                    </div>
                </div>
                <p
                    v-if="cancelMessage"
                    role="status"
                    class="text-sm text-red-800"
                >
                    {{ cancelMessage }}
                </p>
            </section>
            <section class="m1-card grid gap-3">
                <h2 class="text-xl font-semibold">Rincian pesanan</h2>
                <ul class="grid grid-cols-1 gap-2">
                    <li
                        v-for="(item, index) in order.items"
                        :key="index"
                        class="flex flex-wrap justify-between gap-x-[8px] border-b border-slate-200 pb-2"
                    >
                        <div class="min-w-0">
                            <p>
                                {{ item.quantity }} × {{ item.name }}
                                <span
                                    v-if="item.status === 'CANCELLED'"
                                    class="text-red-800"
                                    >· Dibatalkan</span
                                >
                            </p>
                            <p
                                v-if="item.modifiers.length"
                                class="text-sm text-slate-600"
                            >
                                {{ item.modifiers.join(', ') }}
                            </p>
                            <p
                                v-if="item.notes"
                                class="text-sm break-words text-slate-600"
                            >
                                {{ item.notes }}
                            </p>
                        </div>
                        <p>{{ rupiah.format(item.lineTotal) }}</p>
                    </li>
                </ul>
                <dl class="grid gap-1">
                    <div class="flex flex-wrap justify-between gap-x-[8px]">
                        <dt>Subtotal</dt>
                        <dd>{{ rupiah.format(order.pricing.subtotal) }}</dd>
                    </div>
                    <div class="flex flex-wrap justify-between gap-x-[8px]">
                        <dt>Biaya layanan</dt>
                        <dd>
                            {{ rupiah.format(order.pricing.service_charge) }}
                        </dd>
                    </div>
                    <div class="flex flex-wrap justify-between gap-x-[8px]">
                        <dt>Pajak</dt>
                        <dd>{{ rupiah.format(order.pricing.tax_amount) }}</dd>
                    </div>
                    <div class="flex flex-wrap justify-between gap-x-[8px]">
                        <dt>Pembulatan</dt>
                        <dd>
                            {{
                                rupiah.format(order.pricing.rounding_adjustment)
                            }}
                        </dd>
                    </div>
                    <div
                        class="flex flex-wrap justify-between gap-x-[8px] font-semibold"
                    >
                        <dt>Total</dt>
                        <dd>{{ rupiah.format(order.pricing.grand_total) }}</dd>
                    </div>
                </dl>
            </section>
            <section
                v-if="history.length"
                class="m1-card grid min-w-0 gap-2 p-[16px]"
            >
                <h2 class="text-xl font-semibold">
                    Pesanan lain dalam kunjungan ini
                </h2>
                <ul class="grid gap-2">
                    <li v-for="entry in history" :key="entry.id">
                        <Link
                            :href="show(entry.id)"
                            class="block rounded border border-slate-200 p-2"
                        >
                            <span class="font-semibold">{{
                                entry.shortCode
                            }}</span>
                            ·
                            {{
                                lifecycle[entry.orderStatus] ??
                                payment[entry.paymentStatus]
                            }}
                            <span class="block text-sm text-slate-600">{{
                                time.format(new Date(entry.placedAt))
                            }}</span>
                        </Link>
                    </li>
                </ul>
            </section>
        </div>
    </main>
</template>
