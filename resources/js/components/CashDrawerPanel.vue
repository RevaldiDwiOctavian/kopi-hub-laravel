<script setup lang="ts">
import { Link, useHttp } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';
import { usePendingPosRequest } from '@/lib/usePendingPosRequest';
import { index } from '@/routes/pos';
import { close, movements, open } from '@/routes/pos/shifts';

type Balance = {
    opening: number;
    sales: number;
    reconciled?: number;
    refunds: number;
    cash_in: number;
    cash_out: number;
    expected: number;
};
type Handover = {
    balance?: Balance;
    open_tabs: { public_id: string; short_code: string; grand_total: number }[];
    payment_reviews: {
        public_id: string;
        short_code: string;
        grand_total: number;
    }[];
    pending_refunds: {
        public_id: string;
        amount: number;
        refund_method: string;
        status: string;
    }[];
};
type Closed = {
    id: string;
    code: string;
    closed_at: string;
    expected: number;
    counted: number;
    variance: number;
    reason: string | null;
    handover: Handover | null;
    movements: {
        id: number;
        actor_name: string;
        movement_type: string;
        amount: number;
        reason: string;
        created_at: string;
    }[];
};
type Panel = {
    active: {
        id: string;
        code: string;
        opened_at: string;
        balance: Balance;
        uncertain: boolean;
    }[];
    history: { public_id: string; drawer_code: string; closed_at: string }[];
    closed: Closed | null;
};
const props = defineProps<{
    drawers: Panel;
    manager: boolean;
    storageScope: string;
}>();
const emit = defineEmits<{ changed: [] }>();
const selection = ref('');
const selected = computed(
    () =>
        props.drawers.active.find(({ id }) => id === selection.value) ??
        props.drawers.active[0],
);
const message = ref('');
const pendingMovement = usePendingPosRequest<{
    key: string;
    payload: { shift_id: string; type: string; amount: number; reason: string };
}>('kopihub:cash-movement:' + props.storageScope);
const start = useHttp({
    drawer_code: 'MAIN',
    opening_balance: '' as string | number,
});
const movement = useHttp({
    shift_id: '',
    type: 'CASH_IN',
    amount: '' as string | number,
    reason: '',
});
const finish = useHttp({
    shift_id: '',
    actual_cash_counted: '' as string | number,
    reason: '',
});
const adjustment = useHttp({
    shift_id: '',
    type: 'POST_CLOSE_ADJUSTMENT',
    amount: '' as string | number,
    reason: '',
});
const loading = computed(
    () =>
        start.processing ||
        movement.processing ||
        finish.processing ||
        adjustment.processing,
);
const rupiah = new Intl.NumberFormat('id-ID', {
    style: 'currency',
    currency: 'IDR',
    maximumFractionDigits: 0,
});
const time = new Intl.DateTimeFormat('id-ID', {
    dateStyle: 'short',
    timeStyle: 'short',
});
const labels: Record<keyof Balance, string> = {
    opening: 'Saldo awal',
    sales: 'Penjualan tunai bersih',
    reconciled: 'Dana tunai untuk rekonsiliasi',
    refunds: 'Refund tunai selesai',
    cash_in: 'Kas masuk',
    cash_out: 'Kas keluar',
    expected: 'Saldo yang diharapkan',
};
const movementLabels: Record<string, string> = {
    CASH_IN: 'Kas masuk',
    CASH_OUT: 'Kas keluar',
    POST_CLOSE_ADJUSTMENT: 'Penyesuaian setelah tutup',
};

watch(
    () => selected.value?.id,
    () => {
        finish.actual_cash_counted = '';
        finish.reason = '';
    },
);

function callbacks() {
    return {
        headers: { Accept: 'application/json' },
        onError: (errors: Record<string, string | string[]>) => {
            message.value = Object.values(errors).flat().join(' ');
        },
        onHttpException: (response: { data: string }) => {
            try {
                message.value =
                    JSON.parse(response.data).message ??
                    'Tindakan belum berhasil.';
            } catch {
                message.value = 'Tindakan belum berhasil.';
            }
        },
        onNetworkError: () => {
            message.value =
                'Hasil tindakan belum diketahui. Periksa keadaan laci atau ulangi mutasi yang sama.';
        },
    };
}

async function openDrawer() {
    message.value = '';
    try {
        const result = await start.post(open.url(), callbacks());
        if (!result) return;
        start.opening_balance = '';
        emit('changed');
    } catch {
        emit('changed');
    }
}

async function recordMovement(closed = false) {
    const source = closed ? adjustment : movement;
    const target = closed ? props.drawers.closed : selected.value;
    if (!pendingMovement.value) {
        if (!target || source.amount === '') return;
        pendingMovement.value = {
            key: crypto.randomUUID(),
            payload: {
                shift_id: target.id,
                type: source.type,
                amount: Number(source.amount),
                reason: source.reason,
            },
        };
    }
    const operation = pendingMovement.value;
    message.value = '';
    const submitting =
        operation.payload.type === 'POST_CLOSE_ADJUSTMENT'
            ? adjustment
            : movement;
    submitting.shift_id = operation.payload.shift_id;
    submitting.type = operation.payload.type;
    submitting.amount = operation.payload.amount;
    submitting.reason = operation.payload.reason;
    const base = callbacks();
    try {
        const result = await submitting.post(movements.url(), {
            ...base,
            headers: { ...base.headers, 'Idempotency-Key': operation.key },
            onError: (errors) => {
                pendingMovement.value = undefined;
                base.onError(errors);
            },
            onHttpException: (response) => {
                if (response.status < 500 && response.status !== 429)
                    pendingMovement.value = undefined;
                base.onHttpException(response);
            },
        });
        if (!result) return;
        pendingMovement.value = undefined;
        submitting.amount = '';
        submitting.reason = '';
        emit('changed');
    } catch {
        emit('changed');
    }
}

async function closeDrawer() {
    if (!selected.value || finish.actual_cash_counted === '') return;
    finish.shift_id = selected.value.id;
    message.value = '';
    try {
        const result = await finish.post(close.url(), callbacks());
        if (!result) return;
        finish.actual_cash_counted = '';
        finish.reason = '';
        emit('changed');
    } catch {
        emit('changed');
    }
}
</script>

<template>
    <section class="m1-card grid gap-4" aria-labelledby="drawers-heading">
        <h2 id="drawers-heading" class="text-xl font-semibold">Shift laci</h2>
        <p v-if="message" class="text-sm text-red-800" role="status">
            {{ message }}
        </p>
        <button
            v-if="pendingMovement"
            type="button"
            class="m1-primary w-fit"
            :disabled="loading"
            @click="recordMovement()"
        >
            Ulangi mutasi yang sama
        </button>
        <form
            class="grid items-end gap-2 sm:grid-cols-3"
            @submit.prevent="openDrawer"
        >
            <label class="m1-field"
                >Laci<input
                    v-model.trim="start.drawer_code"
                    required
                    maxlength="32"
                    pattern="[A-Z0-9_\-]{1,32}"
            /></label>
            <label class="m1-field"
                >Saldo awal (Rp)<input
                    v-model.number="start.opening_balance"
                    required
                    type="number"
                    min="0"
                    max="999999999999"
            /></label>
            <button
                class="m1-primary"
                type="submit"
                :disabled="
                    loading ||
                    drawers.active.some(
                        (shift) => shift.code === start.drawer_code,
                    )
                "
            >
                Buka shift
            </button>
        </form>
        <p v-if="!selected" class="text-sm text-slate-600">
            Belum ada shift aktif.
        </p>
        <template v-else>
            <label v-if="drawers.active.length > 1" class="m1-field"
                >Shift aktif
                <select v-model="selection">
                    <option value="">Laci {{ drawers.active[0]?.code }}</option>
                    <option
                        v-for="shift in drawers.active.slice(1)"
                        :key="shift.id"
                        :value="shift.id"
                    >
                        Laci {{ shift.code }}
                    </option>
                </select>
            </label>
            <div class="grid gap-4 md:grid-cols-2">
                <div
                    class="grid content-start gap-2 rounded-lg border border-slate-200 p-3"
                >
                    <h3 class="font-semibold">Laci {{ selected.code }}</h3>
                    <dl class="grid gap-1 text-sm">
                        <div
                            v-for="(label, key) in labels"
                            :key="key"
                            class="flex justify-between gap-2"
                        >
                            <dt>{{ label }}</dt>
                            <dd>
                                {{ rupiah.format(selected.balance[key] ?? 0) }}
                            </dd>
                        </div>
                    </dl>
                    <p v-if="selected.uncertain" class="text-sm text-red-800">
                        Cocokkan hasil transaksi tunai sebelum tutup.
                    </p>
                    <form class="grid gap-2" @submit.prevent="closeDrawer">
                        <label class="m1-field"
                            >Hitung fisik (Rp)<input
                                v-model.number="finish.actual_cash_counted"
                                type="number"
                                required
                                min="0"
                                max="999999999999"
                        /></label>
                        <label class="m1-field"
                            >Alasan selisih<input
                                v-model.trim="finish.reason"
                                :required="
                                    finish.actual_cash_counted !== '' &&
                                    Number(finish.actual_cash_counted) !==
                                        selected.balance.expected
                                "
                                maxlength="500"
                        /></label>
                        <button
                            type="submit"
                            class="m1-neutral"
                            :disabled="
                                loading ||
                                selected.uncertain ||
                                !!pendingMovement
                            "
                        >
                            Tutup shift
                        </button>
                    </form>
                </div>
                <form
                    class="grid content-start gap-2 rounded-lg border border-slate-200 p-3"
                    @submit.prevent="recordMovement()"
                >
                    <h3 class="font-semibold">Mutasi kas</h3>
                    <label class="m1-field"
                        >Jenis<select v-model="movement.type">
                            <option value="CASH_IN">Kas masuk</option>
                            <option value="CASH_OUT">Kas keluar</option>
                        </select></label
                    >
                    <label class="m1-field"
                        >Nominal (Rp)<input
                            v-model.number="movement.amount"
                            type="number"
                            min="1"
                            max="999999999999"
                            required
                    /></label>
                    <label class="m1-field"
                        >Alasan<input
                            v-model.trim="movement.reason"
                            maxlength="500"
                            required
                    /></label>
                    <button
                        type="submit"
                        class="m1-neutral"
                        :disabled="loading || !!pendingMovement"
                    >
                        Simpan mutasi
                    </button>
                </form>
            </div>
        </template>
        <div
            v-if="drawers.closed"
            class="grid gap-3 border-t border-slate-200 pt-3"
        >
            <h3 class="font-semibold">
                Serah terima laci {{ drawers.closed.code }}
            </h3>
            <p class="text-sm">
                {{ time.format(new Date(drawers.closed.closed_at)) }}
            </p>
            <details v-if="drawers.history.length > 1">
                <summary class="cursor-pointer underline">
                    Riwayat shift
                </summary>
                <ul class="grid gap-1">
                    <li v-for="shift in drawers.history" :key="shift.public_id">
                        <Link
                            :href="index({ query: { shift: shift.public_id } })"
                            class="underline"
                            >Laci {{ shift.drawer_code }} ·
                            {{ time.format(new Date(shift.closed_at)) }}</Link
                        >
                    </li>
                </ul>
            </details>
            <dl class="grid gap-1 text-sm">
                <template v-if="drawers.closed.handover?.balance">
                    <div
                        v-for="(label, key) in labels"
                        :key="key"
                        class="flex justify-between gap-2"
                    >
                        <dt>{{ label }}</dt>
                        <dd>
                            {{
                                rupiah.format(
                                    drawers.closed.handover.balance[key] ?? 0,
                                )
                            }}
                        </dd>
                    </div>
                </template>
                <div class="flex justify-between">
                    <dt>Fisik</dt>
                    <dd>{{ rupiah.format(drawers.closed.counted) }}</dd>
                </div>
                <div class="flex justify-between">
                    <dt>Selisih</dt>
                    <dd>{{ rupiah.format(drawers.closed.variance) }}</dd>
                </div>
            </dl>
            <p v-if="drawers.closed.reason" class="text-sm">
                {{ drawers.closed.reason }}
            </p>
            <div
                v-if="drawers.closed.handover"
                class="grid gap-2 text-sm sm:grid-cols-3"
            >
                <div>
                    <h4 class="font-medium">Tagihan saat tutup</h4>
                    <ul>
                        <li
                            v-for="tab in drawers.closed.handover.open_tabs"
                            :key="tab.public_id"
                        >
                            <Link
                                class="underline"
                                :href="
                                    index({ query: { order: tab.public_id } })
                                "
                                >{{ tab.short_code }} ·
                                {{ rupiah.format(tab.grand_total) }}</Link
                            >
                        </li>
                    </ul>
                </div>
                <div>
                    <h4 class="font-medium">Pembayaran perlu diperiksa</h4>
                    <ul>
                        <li
                            v-for="tab in drawers.closed.handover
                                .payment_reviews"
                            :key="tab.public_id"
                        >
                            <Link
                                class="underline"
                                :href="
                                    index({ query: { order: tab.public_id } })
                                "
                                >{{ tab.short_code }} ·
                                {{ rupiah.format(tab.grand_total) }}</Link
                            >
                        </li>
                    </ul>
                </div>
                <div>
                    <h4 class="font-medium">Refund belum cair</h4>
                    <ul>
                        <li
                            v-for="refund in drawers.closed.handover
                                .pending_refunds"
                            :key="refund.public_id"
                        >
                            {{
                                refund.refund_method === 'CASH'
                                    ? 'Tunai'
                                    : 'Nontunai'
                            }}
                            · {{ rupiah.format(refund.amount) }}
                        </li>
                    </ul>
                </div>
            </div>
            <ul
                v-if="drawers.closed.movements.length"
                class="grid gap-2 text-sm"
            >
                <li
                    v-for="entry in drawers.closed.movements"
                    :key="entry.id"
                    class="border-t border-slate-200 pt-2"
                >
                    {{ movementLabels[entry.movement_type] }} ·
                    {{ rupiah.format(entry.amount) }} · {{ entry.actor_name }}
                    <p>{{ entry.reason }}</p>
                </li>
            </ul>
            <form
                v-if="manager"
                class="grid gap-2 sm:grid-cols-[1fr_2fr_auto] sm:items-end"
                @submit.prevent="recordMovement(true)"
            >
                <label class="m1-field"
                    >Penyesuaian setelah tutup (Rp)<input
                        v-model.number="adjustment.amount"
                        type="number"
                        min="-999999999999"
                        max="999999999999"
                        required
                /></label>
                <label class="m1-field"
                    >Alasan penyesuaian<input
                        v-model.trim="adjustment.reason"
                        required
                        maxlength="500"
                /></label>
                <button
                    type="submit"
                    class="m1-neutral"
                    :disabled="
                        loading ||
                        !!pendingMovement ||
                        Number(adjustment.amount) === 0
                    "
                >
                    Catat penyesuaian
                </button>
            </form>
        </div>
    </section>
</template>
