<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { index as auditIndex } from '@/routes/manager/audit';
import { pilotMetrics, shifts as shiftReport } from '@/routes/manager/reports';
import { index as pos } from '@/routes/pos';

type Shift = {
    public_id: string;
    drawer_code: string;
    opened_at: string;
    status: string;
};
type Trace = { order: string; code: string };
defineProps<{
    shifts: Shift[];
    report: {
        shift: Shift;
        cash: Record<string, number>;
        byMethod: Record<string, number>;
        totals: {
            refunds: number;
            losses: number;
            openTabs: number;
            reconciled: number;
        };
        reconciled: (Trace & {
            public_id: string;
            method: string;
            verified_received_amount: number;
            gateway_reference_id: string | null;
            merchant_attempt_ref: string | null;
        })[];
        payments: (Trace & {
            public_id: string;
            method: string;
            amount_due: number;
        })[];
        refunds: (Trace & {
            public_id: string;
            refund_method: string;
            amount: number;
            proof_reference: string;
        })[];
        losses: (Trace & { amount: number; reason: string })[];
        movements: {
            id: number;
            movement_type: string;
            amount: number;
            reason: string;
        }[];
        openTabs: {
            public_id: string;
            short_code: string;
            grand_total: number;
            payment_status: string;
        }[];
    } | null;
}>();
const money = new Intl.NumberFormat('id-ID', {
    style: 'currency',
    currency: 'IDR',
    maximumFractionDigits: 0,
});
const date = new Intl.DateTimeFormat('id-ID', {
    dateStyle: 'medium',
    timeStyle: 'short',
});
const cashLabels: Record<string, string> = {
    opening: 'Saldo awal',
    sales: 'Penjualan tunai',
    reconciled: 'Tunai direkonsiliasi',
    refunds: 'Refund tunai',
    cash_in: 'Kas masuk',
    cash_out: 'Kas keluar',
    expected: 'Saldo buku',
};
</script>

<template>
    <main class="m1-shell min-h-screen px-4 py-6">
        <Head title="Laporan shift" />
        <div class="mx-auto grid max-w-5xl gap-4">
            <header class="m1-card">
                <Link :href="auditIndex()" class="underline"
                    >Audit manajer</Link
                >
                <Link :href="pilotMetrics()" class="ml-4 underline"
                    >Metrik pilot</Link
                >
                <h1 class="mt-2 text-2xl font-semibold">Laporan shift</h1>
            </header>
            <nav
                v-if="shifts.length"
                class="m1-card flex flex-wrap gap-3"
                aria-label="Pilih shift"
            >
                <Link
                    v-for="shift in shifts"
                    :key="shift.public_id"
                    :href="shiftReport({ query: { shift: shift.public_id } })"
                    :aria-current="
                        report?.shift.public_id === shift.public_id
                            ? 'page'
                            : undefined
                    "
                    class="m1-neutral"
                >
                    {{ shift.drawer_code }} ·
                    {{ date.format(new Date(shift.opened_at)) }}
                </Link>
            </nav>
            <p v-if="!report">Belum ada shift.</p>
            <template v-else>
                <section class="m1-card">
                    <h2 class="font-semibold">
                        Saldo laci {{ report.shift.drawer_code }}
                    </h2>
                    <dl class="mt-2 grid gap-2 sm:grid-cols-3">
                        <div v-for="(value, key) in report.cash" :key="key">
                            <dt>{{ cashLabels[key] ?? key }}</dt>
                            <dd>{{ money.format(value) }}</dd>
                        </div>
                    </dl>
                </section>
                <section class="m1-card grid gap-2">
                    <h2 class="font-semibold">Penerimaan terkonfirmasi</h2>
                    <p v-for="(value, method) in report.byMethod" :key="method">
                        {{ method }} · {{ money.format(value) }}
                    </p>
                    <p class="text-sm text-slate-600">
                        Nontunai mencakup transaksi outlet pada jam shift ini.
                    </p>
                    <ul class="grid gap-1">
                        <li
                            v-for="payment in report.payments"
                            :key="payment.public_id"
                        >
                            <Link
                                class="underline"
                                :href="pos({ query: { order: payment.order } })"
                                >{{ payment.code }}</Link
                            >
                            · {{ payment.method }} ·
                            {{ money.format(payment.amount_due) }}
                        </li>
                    </ul>
                </section>
                <section class="m1-card grid gap-2">
                    <h2 class="font-semibold">
                        Dana nontunai untuk rekonsiliasi ·
                        {{ money.format(report.totals.reconciled) }}
                    </h2>
                    <p
                        v-for="payment in report.reconciled"
                        :key="payment.public_id"
                    >
                        <Link
                            class="underline"
                            :href="pos({ query: { order: payment.order } })"
                            >{{ payment.code }}</Link
                        >
                        · {{ payment.method }} ·
                        {{ money.format(payment.verified_received_amount) }} ·
                        {{
                            payment.gateway_reference_id ??
                            payment.merchant_attempt_ref
                        }}
                    </p>
                </section>
                <section class="m1-card grid gap-2">
                    <h2 class="font-semibold">
                        Refund selesai ·
                        {{ money.format(report.totals.refunds) }}
                    </h2>
                    <p v-if="!report.refunds.length">
                        Belum ada refund selesai.
                    </p>
                    <p v-for="refund in report.refunds" :key="refund.public_id">
                        <Link
                            class="underline"
                            :href="pos({ query: { order: refund.order } })"
                            >{{ refund.code }}</Link
                        >
                        · {{ refund.refund_method }} ·
                        {{ money.format(refund.amount) }} ·
                        {{ refund.proof_reference }}
                    </p>
                </section>
                <section class="m1-card grid gap-2">
                    <h2 class="font-semibold">Mutasi kas</h2>
                    <p v-if="!report.movements.length">Belum ada mutasi.</p>
                    <p v-for="movement in report.movements" :key="movement.id">
                        {{ movement.movement_type }} ·
                        {{ money.format(movement.amount) }} ·
                        {{ movement.reason }}
                    </p>
                </section>
                <section class="m1-card grid gap-2">
                    <h2 class="font-semibold">
                        Kerugian disetujui ·
                        {{ money.format(report.totals.losses) }}
                    </h2>
                    <p v-if="!report.losses.length">
                        Belum ada kerugian disetujui.
                    </p>
                    <p v-for="loss in report.losses" :key="loss.order">
                        <Link
                            class="underline"
                            :href="pos({ query: { order: loss.order } })"
                            >{{ loss.code }}</Link
                        >
                        · {{ money.format(loss.amount) }} · {{ loss.reason }}
                    </p>
                </section>
                <section class="m1-card grid gap-2">
                    <h2 class="font-semibold">
                        Tagihan terbuka ·
                        {{ money.format(report.totals.openTabs) }}
                    </h2>
                    <p v-if="!report.openTabs.length">
                        Belum ada tagihan terbuka.
                    </p>
                    <p v-for="tab in report.openTabs" :key="tab.public_id">
                        <Link
                            class="underline"
                            :href="pos({ query: { order: tab.public_id } })"
                            >{{ tab.short_code }}</Link
                        >
                        · {{ money.format(tab.grand_total) }} ·
                        {{ tab.payment_status }}
                    </p>
                </section>
            </template>
        </div>
    </main>
</template>
