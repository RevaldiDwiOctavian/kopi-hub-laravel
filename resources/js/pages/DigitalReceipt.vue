<script setup lang="ts">
import { Head, Link, useHttp } from '@inertiajs/vue3';
import { ref } from 'vue';
import { show as guestOrder } from '@/routes/guest/orders';
import { index as pointOfSale } from '@/routes/pos';
import { receiptPrint } from '@/routes/pos/orders';

const props = defineProps<{
    orderId: string;
    number: string;
    canPrint: boolean;
    printCount: number | null;
    snapshot: {
        outlet_name?: string;
        order_code: string;
        table_number: string;
        items: {
            name: string;
            quantity: number;
            modifiers: { name: string }[];
            line_total: number;
        }[];
        pricing: {
            subtotal: number;
            service_charge: number;
            tax_amount: number;
            rounding_adjustment: number;
            grand_total: number;
        };
        payment: {
            method: string;
            confirmed_at: string;
            amount_tendered: number | null;
            change_amount: number | null;
            currency: string;
        };
    };
}>();

const methods: Record<string, string> = {
    CASH: 'Tunai',
    EDC_DEBIT: 'Debit',
    EDC_CREDIT: 'Kredit',
    STATIC_QRIS_POS: 'QRIS outlet',
    QRIS_GATEWAY: 'QRIS mandiri',
};
const money = new Intl.NumberFormat('id-ID', {
    style: 'currency',
    currency: props.snapshot.payment.currency,
    maximumFractionDigits: 0,
});
const paidAt = new Intl.DateTimeFormat('id-ID', {
    year: 'numeric',
    month: 'short',
    day: 'numeric',
    hour: '2-digit',
    minute: '2-digit',
    timeZoneName: 'short',
}).format(new Date(props.snapshot.payment.confirmed_at));
const width = ref<58 | 80>(58);
const printed = ref(props.printCount ?? 0);
const message = ref('');
const printRequest = useHttp<{ width: 58 | 80 }, { print_count: number }>({
    width: 58,
});

async function printReceipt() {
    if (printRequest.processing) return;

    message.value = '';
    printRequest.width = width.value;
    try {
        const result = await printRequest.post(
            receiptPrint.url(props.orderId),
            {
                headers: { Accept: 'application/json' },
            },
        );
        if (!result) return;

        printed.value = result.print_count;
        window.print();
    } catch {
        message.value =
            'Permintaan cetak belum terkonfirmasi. Silakan coba lagi.';
    }
}
</script>

<template>
    <main class="receipt-page m1-shell min-h-screen px-4 py-6">
        <Head :title="'Struk ' + number" />
        <div class="mx-auto grid max-w-md gap-4">
            <div class="grid gap-3 print:hidden">
                <Link
                    :href="
                        canPrint
                            ? pointOfSale({ query: { order: orderId } })
                            : guestOrder(orderId)
                    "
                    class="w-fit underline"
                    >{{
                        canPrint ? 'Kembali ke POS' : 'Kembali ke pesanan'
                    }}</Link
                >
                <div v-if="canPrint" class="m1-card grid gap-3">
                    <label class="m1-field" for="receipt-width">
                        Ukuran kertas
                        <select
                            id="receipt-width"
                            v-model.number="width"
                            :disabled="printRequest.processing"
                        >
                            <option :value="58">58 mm</option>
                            <option :value="80">80 mm</option>
                        </select>
                    </label>
                    <p class="text-sm text-slate-600">
                        Pilih lebar kertas yang sama di dialog printer.
                    </p>
                    <button
                        type="button"
                        class="m1-primary w-fit"
                        :disabled="printRequest.processing"
                        @click="printReceipt"
                    >
                        {{ printed ? 'Cetak ulang' : 'Cetak struk' }}
                    </button>
                    <p role="status" class="text-sm text-slate-600">
                        Permintaan cetak tercatat {{ printed }}
                    </p>
                    <p v-if="message" role="alert" class="text-sm text-red-700">
                        {{ message }}
                    </p>
                </div>
            </div>

            <article
                class="receipt-paper m1-card grid gap-4 text-sm"
                :style="{ '--paper-width': width + 'mm' }"
            >
                <header class="grid gap-1 text-center">
                    <p v-if="snapshot.outlet_name" class="font-semibold">
                        {{ snapshot.outlet_name }}
                    </p>
                    <h1 class="text-lg font-semibold">Struk pembayaran</h1>
                    <p class="break-all">{{ number }}</p>
                    <p>
                        Pesanan {{ snapshot.order_code }} · Meja
                        {{ snapshot.table_number }}
                    </p>
                    <time :datetime="snapshot.payment.confirmed_at">{{
                        paidAt
                    }}</time>
                </header>

                <ul class="grid gap-2 border-y border-dashed py-3">
                    <li
                        v-for="(item, index) in snapshot.items"
                        :key="index"
                        class="receipt-row flex justify-between gap-2"
                    >
                        <div class="min-w-0 wrap-anywhere">
                            <p>{{ item.quantity }} × {{ item.name }}</p>
                            <p v-if="item.modifiers.length" class="text-xs">
                                {{
                                    item.modifiers
                                        .map((option) => option.name)
                                        .join(', ')
                                }}
                            </p>
                        </div>
                        <span class="shrink-0 whitespace-nowrap">{{
                            money.format(item.line_total)
                        }}</span>
                    </li>
                </ul>

                <dl class="grid gap-1">
                    <div class="receipt-row flex justify-between gap-2">
                        <dt>Subtotal</dt>
                        <dd>{{ money.format(snapshot.pricing.subtotal) }}</dd>
                    </div>
                    <div
                        v-if="snapshot.pricing.service_charge"
                        class="receipt-row flex justify-between gap-2"
                    >
                        <dt>Layanan</dt>
                        <dd>
                            {{ money.format(snapshot.pricing.service_charge) }}
                        </dd>
                    </div>
                    <div
                        v-if="snapshot.pricing.tax_amount"
                        class="receipt-row flex justify-between gap-2"
                    >
                        <dt>Pajak</dt>
                        <dd>{{ money.format(snapshot.pricing.tax_amount) }}</dd>
                    </div>
                    <div
                        v-if="snapshot.pricing.rounding_adjustment"
                        class="receipt-row flex justify-between gap-2"
                    >
                        <dt>Pembulatan</dt>
                        <dd>
                            {{
                                money.format(
                                    snapshot.pricing.rounding_adjustment,
                                )
                            }}
                        </dd>
                    </div>
                    <div
                        class="receipt-row flex justify-between gap-2 font-semibold"
                    >
                        <dt>Total</dt>
                        <dd>
                            {{ money.format(snapshot.pricing.grand_total) }}
                        </dd>
                    </div>
                    <div class="receipt-row flex justify-between gap-2">
                        <dt>Pembayaran</dt>
                        <dd>
                            {{
                                methods[snapshot.payment.method] ??
                                snapshot.payment.method
                            }}
                        </dd>
                    </div>
                    <template
                        v-if="
                            snapshot.payment.method === 'CASH' &&
                            snapshot.payment.amount_tendered !== null
                        "
                    >
                        <div class="receipt-row flex justify-between gap-2">
                            <dt>Tunai diterima</dt>
                            <dd>
                                {{
                                    money.format(
                                        snapshot.payment.amount_tendered,
                                    )
                                }}
                            </dd>
                        </div>
                        <div class="receipt-row flex justify-between gap-2">
                            <dt>Kembalian</dt>
                            <dd>
                                {{
                                    money.format(
                                        snapshot.payment.change_amount ?? 0,
                                    )
                                }}
                            </dd>
                        </div>
                    </template>
                </dl>
            </article>
        </div>
    </main>
</template>

<style scoped>
@media print {
    @page {
        margin: 0;
    }

    .receipt-page {
        min-height: 0;
        padding: 0;
        background: white;
    }

    .receipt-paper {
        box-sizing: border-box;
        width: var(--paper-width);
        max-width: 100%;
        margin-inline: auto;
        padding: 4mm 5mm;
        border: 0;
        border-radius: 0;
        box-shadow: none;
        background: white;
        color: black;
        font-size: 9pt;
    }

    .receipt-row {
        break-inside: avoid;
    }
}
</style>
