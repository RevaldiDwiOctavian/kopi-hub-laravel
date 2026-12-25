<script setup lang="ts">
import { Form, Head, Link } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import CatalogEditor from '@/components/OutletCatalogEditor.vue';
import LiveConnectionStatus from '@/components/LiveConnectionStatus.vue';
import { useLiveScreen } from '@/lib/useLiveScreen';
import { logout } from '@/routes/staff';
import { update as saveSettings } from '@/routes/manager/settings';
import {
    store as addStaff,
    update as editStaff,
    revoke,
} from '@/routes/manager/staff';
import {
    store as addTable,
    update as editTable,
    rotate,
    printable,
} from '@/routes/manager/tables';
import { approve, reject } from '@/routes/manager/approvals';
import {
    availability as posAvailability,
    serviceStatus,
    approvals as requestApproval,
    production as posProduction,
    index as cashierPos,
} from '@/routes/pos';
import {
    availability as barAvailability,
    index as kdsIndex,
} from '@/routes/kds';
import { index as deliveryIndex } from '@/routes/delivery';
import { clearSession } from '@/routes/pos/tables';

type Choice = {
    id: number;
    name: string;
    is_active?: boolean;
    sort_order?: number;
};
type MenuItem = Choice & {
    public_id: string;
    category_id: number;
    base_price: number;
    description: string | null;
    is_available: boolean;
    can_be_ordered: boolean;
    modifier_groups: Choice[];
};
type ModifierOption = Choice & {
    modifier_group_id: number;
    price_delta: number;
    is_available: boolean;
};
type Group = Choice & {
    is_required: boolean;
    min_select: number;
    max_select: number;
    options: ModifierOption[];
};
type Staff = {
    public_id: string;
    name: string;
    email: string;
    role: string;
    is_active: boolean;
    can_deliver: boolean;
};
type Table = {
    public_id: string;
    table_number: string;
    is_active: boolean;
    qr_version: number;
};
type Approval = {
    public_id: string;
    request_type: string;
    status: string;
    reason: string;
    order_code: string | null;
    can_decide: boolean;
};
type Audit = {
    id: number;
    action: string;
    subject_type: string;
    reason?: string;
    created_at: string;
    actor_name: string | null;
};
const props = defineProps<{
    outlet: {
        name: string;
        timezone: string;
        is_service_open: boolean;
        service_paused_reason: string | null;
        tax_rate_bps: number;
        service_charge_bps: number;
        tax_includes_service: boolean;
        rounding_mode: string;
        pricing_config_version: number;
        pay_later_enabled: boolean;
        pay_later_max_amount: number | null;
        pay_later_max_active_per_session: number;
    };
    manager: boolean;
    outletId: number;
    canOperatePos: boolean;
    canOperateBar: boolean;
    canDeliver: boolean;
    initialPanel: string;
    categories: Choice[];
    products: MenuItem[];
    groups: Group[];
    staff: Staff[];
    tables: Table[];
    approvals: Approval[];
    audit: Audit[];
    notice?: string;
}>();
const { mode: liveMode, lastSync } = useLiveScreen(
    () => [
        { name: `outlet.${props.outletId}.catalog` },
        ...(props.manager
            ? [{ name: `outlet.${props.outletId}.manager`, private: true }]
            : []),
        ...(!props.manager && props.canOperatePos
            ? [{ name: `outlet.${props.outletId}.pos`, private: true }]
            : []),
    ],
    [
        'outlet',
        'products',
        'categories',
        'groups',
        'approvals',
        'tables',
        'audit',
    ],
);

const sections = computed(() => [
    { id: 'service', name: 'Layanan' },
    ...(props.manager
        ? [
              { id: 'settings', name: 'Outlet' },
              { id: 'catalog', name: 'Katalog' },
              { id: 'people', name: 'Staf' },
              { id: 'audit', name: 'Audit' },
          ]
        : []),
    { id: 'availability', name: 'Ketersediaan' },
    ...(props.canOperatePos
        ? [
              { id: 'tables', name: props.manager ? 'Meja & QR' : 'Meja' },
              { id: 'approvals', name: 'Persetujuan' },
          ]
        : []),
]);
const section = ref(props.initialPanel);
const activeSection = computed(
    () =>
        sections.value.find((item) => item.id === section.value) ??
        sections.value[0],
);
const price = new Intl.NumberFormat('id-ID', {
    style: 'currency',
    currency: 'IDR',
    maximumFractionDigits: 0,
});
const toggle = computed(() =>
    props.canOperatePos ? posAvailability() : barAvailability(),
);
const options = computed(() => props.groups.flatMap((group) => group.options));
const orderTypes = {
    TICKET_CORRECTION: 'Koreksi tiket',
    CANCELLATION: 'Pembatalan',
    REFUND: 'Pengembalian dana',
    REMAKE: 'Racik ulang',
    BAD_DEBT_WRITE_OFF: 'Tagihan tidak tertagih',
};
const approvalKey = ref('');
function renewApprovalKey() {
    approvalKey.value = Array.from(
        crypto.getRandomValues(new Uint8Array(16)),
        (byte) => byte.toString(16).padStart(2, '0'),
    ).join('');
}
if (typeof window !== 'undefined') {
    renewApprovalKey();
}
</script>

<template>
    <main class="m1-shell min-h-screen">
        <Head title="Operasi outlet" />
        <header class="border-b border-slate-200 bg-white">
            <div
                class="mx-auto flex max-w-6xl items-center justify-between gap-4 px-5 py-5"
            >
                <div>
                    <p class="m1-brand">KopiHub</p>
                    <h1 class="mt-1 text-xl font-semibold">
                        {{ outlet.name }}
                    </h1>
                </div>
                <Form :action="logout()" v-slot="{ processing }">
                    <button class="m1-neutral" :disabled="processing">
                        Keluar
                    </button>
                </Form>
            </div>
        </header>
        <div
            class="mx-auto grid max-w-6xl gap-6 px-5 py-6 md:grid-cols-[12rem_minmax(0,1fr)]"
        >
            <nav
                class="flex flex-wrap gap-1 self-start md:flex-col"
                aria-label="Operasi outlet"
            >
                <Link
                    v-if="canOperatePos"
                    :href="cashierPos()"
                    class="m1-neutral"
                    >POS Kasir</Link
                >
                <Link v-if="canOperateBar" :href="kdsIndex()" class="m1-neutral"
                    >Layar barista</Link
                >
                <Link
                    v-if="canDeliver"
                    :href="deliveryIndex()"
                    class="m1-neutral"
                    >Pengantaran</Link
                >
                <Link
                    v-if="canOperatePos"
                    :href="posProduction()"
                    class="m1-neutral"
                    >Produksi dan meja</Link
                >
                <button
                    v-for="item in sections"
                    :key="item.id"
                    type="button"
                    class="rounded-lg px-3 py-2 text-left text-sm font-medium hover:bg-white"
                    :aria-current="section === item.id ? 'page' : undefined"
                    :class="
                        section === item.id
                            ? 'bg-teal-950 text-white hover:bg-teal-950'
                            : 'text-slate-700'
                    "
                    @click="section = item.id"
                >
                    {{ item.name }}
                </button>
            </nav>

            <div class="min-w-0 space-y-5">
                <LiveConnectionStatus :mode="liveMode" :last-sync="lastSync" />
                <h2 class="text-2xl font-semibold">
                    {{ activeSection?.name }}
                </h2>
                <p
                    v-if="notice"
                    role="status"
                    class="rounded-lg bg-teal-50 px-4 py-3 text-teal-950"
                >
                    {{ notice }}
                </p>

                <section v-if="section === 'service'" class="m1-card">
                    <p class="text-lg font-medium">
                        {{
                            outlet.is_service_open
                                ? 'Menerima pesanan'
                                : 'Penerimaan dijeda'
                        }}
                    </p>
                    <p
                        v-if="outlet.service_paused_reason"
                        class="mt-1 text-slate-600"
                    >
                        {{ outlet.service_paused_reason }}
                    </p>
                    <Form
                        v-if="canOperatePos"
                        :action="serviceStatus()"
                        class="mt-4 space-y-3"
                        reset-on-success
                        v-slot="{ errors, processing }"
                    >
                        <input
                            type="hidden"
                            name="is_service_open"
                            :value="outlet.is_service_open ? '0' : '1'"
                        />
                        <label class="m1-field"
                            >Alasan
                            <input name="reason" required maxlength="500"
                        /></label>
                        <p v-if="errors.reason" class="m1-error" role="alert">
                            {{ errors.reason }}
                        </p>
                        <button class="m1-primary" :disabled="processing">
                            {{
                                outlet.is_service_open
                                    ? 'Jeda layanan'
                                    : 'Lanjutkan layanan'
                            }}
                        </button>
                    </Form>
                </section>

                <Form
                    v-if="section === 'settings' && manager"
                    :action="saveSettings()"
                    class="m1-card space-y-4"
                    v-slot="{ errors, processing }"
                >
                    <p class="text-sm text-slate-600">
                        Versi harga {{ outlet.pricing_config_version }}
                    </p>
                    <div class="m1-form-grid">
                        <label class="m1-field"
                            >Nama outlet
                            <input name="name" :value="outlet.name" required
                        /></label>
                        <label class="m1-field"
                            >Zona waktu
                            <input
                                name="timezone"
                                :value="outlet.timezone"
                                required
                        /></label>
                        <label class="m1-field"
                            >Pajak (bps)
                            <input
                                type="number"
                                min="0"
                                max="10000"
                                name="tax_rate_bps"
                                :value="outlet.tax_rate_bps"
                                required
                        /></label>
                        <label class="m1-field"
                            >Biaya layanan (bps)
                            <input
                                type="number"
                                min="0"
                                max="10000"
                                name="service_charge_bps"
                                :value="outlet.service_charge_bps"
                                required
                        /></label>
                        <label class="m1-field"
                            >Dasar pajak
                            <select
                                name="tax_includes_service"
                                :value="outlet.tax_includes_service ? '1' : '0'"
                            >
                                <option value="0">Subtotal</option>
                                <option value="1">
                                    Subtotal + biaya layanan
                                </option>
                            </select>
                        </label>
                        <label class="m1-field"
                            >Pembulatan
                            <select
                                name="rounding_mode"
                                :value="outlet.rounding_mode"
                            >
                                <option value="NONE">Tanpa pembulatan</option>
                                <option value="NEAREST_100">
                                    Rp100 terdekat
                                </option>
                                <option value="DOWN_100">Turun ke Rp100</option>
                                <option value="UP_100">Naik ke Rp100</option>
                            </select>
                        </label>
                        <label class="m1-field"
                            >Bayar belakangan
                            <select
                                name="pay_later_enabled"
                                :value="outlet.pay_later_enabled ? '1' : '0'"
                            >
                                <option value="1">Aktif</option>
                                <option value="0">Nonaktif</option>
                            </select>
                        </label>
                        <label class="m1-field"
                            >Batas per tagihan (Rp)
                            <input
                                type="number"
                                name="pay_later_max_amount"
                                :value="outlet.pay_later_max_amount ?? ''"
                                min="1"
                        /></label>
                        <label class="m1-field"
                            >Batas tagihan per sesi
                            <input
                                type="number"
                                name="pay_later_max_active_per_session"
                                :value="outlet.pay_later_max_active_per_session"
                                min="1"
                                required
                        /></label>
                    </div>
                    <p
                        v-if="Object.keys(errors).length"
                        class="m1-error"
                        role="alert"
                    >
                        {{ Object.values(errors).join(' ') }}
                    </p>
                    <button class="m1-primary" :disabled="processing">
                        Simpan pengaturan
                    </button>
                </Form>

                <section
                    v-if="section === 'tables' && canOperatePos"
                    class="space-y-3"
                >
                    <details v-if="manager" class="m1-card">
                        <summary class="cursor-pointer font-medium">
                            Tambah meja
                        </summary>
                        <Form
                            :action="addTable()"
                            class="mt-4 space-y-3"
                            reset-on-success
                            v-slot="{ errors, processing }"
                        >
                            <label class="m1-field"
                                >Nomor meja
                                <input
                                    name="table_number"
                                    maxlength="16"
                                    required
                            /></label>
                            <input type="hidden" name="is_active" value="1" />
                            <p
                                v-if="errors.table_number"
                                class="m1-error"
                                role="alert"
                            >
                                {{ errors.table_number }}
                            </p>
                            <button class="m1-primary" :disabled="processing">
                                Tambah meja
                            </button>
                        </Form>
                    </details>
                    <details
                        v-for="table in tables"
                        :key="table.public_id"
                        class="m1-card"
                    >
                        <summary class="cursor-pointer font-medium">
                            Meja {{ table.table_number }} ·
                            {{ table.is_active ? 'Aktif' : 'Nonaktif' }}
                        </summary>
                        <Form
                            v-if="manager"
                            :action="editTable(table.public_id)"
                            class="mt-4 space-y-3"
                            v-slot="{ errors, processing }"
                        >
                            <div class="m1-form-grid">
                                <label class="m1-field"
                                    >Nomor
                                    <input
                                        name="table_number"
                                        :value="table.table_number"
                                        maxlength="16"
                                        required
                                /></label>
                                <label class="m1-field"
                                    >Status
                                    <select
                                        name="is_active"
                                        :value="table.is_active ? '1' : '0'"
                                    >
                                        <option value="1">Aktif</option>
                                        <option value="0">Nonaktif</option>
                                    </select></label
                                >
                            </div>
                            <p
                                v-if="Object.keys(errors).length"
                                class="m1-error"
                                role="alert"
                            >
                                {{ Object.values(errors).join(' ') }}
                            </p>
                            <button class="m1-primary" :disabled="processing">
                                Simpan meja
                            </button>
                        </Form>
                        <div
                            v-if="manager"
                            class="mt-4 flex flex-wrap items-center gap-3"
                        >
                            <a
                                v-if="table.is_active"
                                class="m1-neutral"
                                :href="printable(table.public_id).url"
                                >Cetak QR</a
                            >
                            <Form
                                :action="rotate(table.public_id)"
                                v-slot="{ processing }"
                                ><button
                                    class="m1-neutral"
                                    :disabled="processing"
                                >
                                    Rotasi QR lama
                                </button></Form
                            >
                            <span class="text-sm text-slate-500"
                                >QR versi {{ table.qr_version }}</span
                            >
                        </div>
                        <Form
                            v-if="table.is_active"
                            :action="clearSession(table.public_id)"
                            class="mt-4"
                            v-slot="{ processing }"
                        >
                            <button class="m1-neutral" :disabled="processing">
                                Kosongkan meja
                            </button>
                        </Form>
                    </details>
                </section>

                <section
                    v-if="section === 'catalog' && manager"
                    class="space-y-4"
                >
                    <div
                        v-for="collection in [
                            {
                                entity: 'categories' as const,
                                label: 'Kategori',
                                records: categories,
                            },
                            {
                                entity: 'modifier-groups' as const,
                                label: 'Grup pilihan',
                                records: groups,
                            },
                            {
                                entity: 'modifier-options' as const,
                                label: 'Opsi bahan',
                                records: options,
                            },
                            {
                                entity: 'products' as const,
                                label: 'Produk',
                                records: products,
                            },
                        ]"
                        :key="collection.entity"
                        class="m1-card space-y-3"
                    >
                        <h3 class="font-semibold">{{ collection.label }}</h3>
                        <details
                            class="rounded-lg border border-slate-200 px-4 py-3"
                        >
                            <summary class="cursor-pointer text-sm font-medium">
                                Tambah
                            </summary>
                            <div class="mt-3">
                                <CatalogEditor
                                    :entity="collection.entity"
                                    :categories="categories"
                                    :groups="groups"
                                />
                            </div>
                        </details>
                        <details
                            v-for="record in collection.records"
                            :key="record.id"
                            class="rounded-lg border border-slate-200 px-4 py-3"
                        >
                            <summary class="cursor-pointer text-sm font-medium">
                                {{ record.name }}
                            </summary>
                            <div class="mt-3">
                                <CatalogEditor
                                    :entity="collection.entity"
                                    :record="record"
                                    :categories="categories"
                                    :groups="groups"
                                />
                            </div>
                        </details>
                    </div>
                </section>

                <section
                    v-if="section === 'availability'"
                    class="m1-card space-y-4"
                >
                    <div
                        v-for="collection in [
                            {
                                name: 'Produk',
                                kind: 'product',
                                entries: products,
                            },
                            {
                                name: 'Opsi bahan',
                                kind: 'option',
                                entries: options,
                            },
                        ]"
                        :key="collection.kind"
                    >
                        <h3 class="my-2 font-semibold">
                            {{ collection.name }}
                        </h3>
                        <div
                            v-for="entry in collection.entries"
                            :key="entry.id"
                            class="flex items-center justify-between gap-3 border-t border-slate-100 py-3"
                        >
                            <div>
                                <p class="text-sm font-medium">
                                    {{ entry.name }}
                                </p>
                                <p class="text-sm text-slate-600">
                                    {{
                                        entry.is_active === false
                                            ? 'Nonaktif'
                                            : entry.is_available
                                              ? 'Tersedia'
                                              : 'Habis'
                                    }}
                                    <span
                                        v-if="
                                            'can_be_ordered' in entry &&
                                            entry.is_available &&
                                            !entry.can_be_ordered &&
                                            entry.is_active
                                        "
                                    >
                                        · Belum dapat dipesan</span
                                    >
                                    <span v-if="'base_price' in entry">
                                        ·
                                        {{
                                            price.format(entry.base_price)
                                        }}</span
                                    >
                                </p>
                            </div>
                            <Form :action="toggle" v-slot="{ processing }">
                                <input
                                    type="hidden"
                                    name="kind"
                                    :value="collection.kind"
                                />
                                <input
                                    type="hidden"
                                    name="id"
                                    :value="entry.id"
                                />
                                <input
                                    type="hidden"
                                    name="is_available"
                                    :value="entry.is_available ? '0' : '1'"
                                />
                                <button
                                    class="m1-neutral"
                                    :disabled="processing"
                                >
                                    {{
                                        entry.is_available
                                            ? 'Tandai habis'
                                            : 'Tandai tersedia'
                                    }}
                                </button>
                            </Form>
                        </div>
                    </div>
                </section>

                <section
                    v-if="section === 'people' && manager"
                    class="space-y-3"
                >
                    <details
                        v-for="person in [null, ...staff]"
                        :key="person?.public_id ?? 'new'"
                        class="m1-card"
                    >
                        <summary class="cursor-pointer font-medium">
                            {{
                                person
                                    ? person.name + ' · ' + person.role
                                    : 'Tambah staf'
                            }}
                        </summary>
                        <Form
                            :action="
                                person
                                    ? editStaff(person.public_id)
                                    : addStaff()
                            "
                            :reset-on-success="person ? ['password'] : true"
                            class="mt-4 space-y-3"
                            v-slot="{ errors, processing }"
                        >
                            <div class="m1-form-grid">
                                <label class="m1-field"
                                    >Nama
                                    <input
                                        name="name"
                                        :value="person?.name"
                                        required
                                /></label>
                                <label class="m1-field"
                                    >Email
                                    <input
                                        type="email"
                                        name="email"
                                        :value="person?.email"
                                        required
                                /></label>
                                <label class="m1-field"
                                    >Kata sandi
                                    {{ person ? 'baru (opsional)' : '' }}
                                    <input
                                        type="password"
                                        name="password"
                                        autocomplete="new-password"
                                        minlength="12"
                                        :required="!person"
                                    />
                                </label>
                                <label class="m1-field"
                                    >Peran
                                    <select
                                        name="role"
                                        :value="person?.role ?? 'CASHIER'"
                                    >
                                        <option value="MANAGER">Manajer</option>
                                        <option value="CASHIER">Kasir</option>
                                        <option value="BARISTA">Barista</option>
                                    </select></label
                                >
                                <label class="m1-field"
                                    >Akun
                                    <select
                                        name="is_active"
                                        :value="
                                            person?.is_active === false
                                                ? '0'
                                                : '1'
                                        "
                                    >
                                        <option value="1">Aktif</option>
                                        <option value="0">Nonaktif</option>
                                    </select></label
                                >
                                <label class="m1-field"
                                    >Izin antar
                                    <select
                                        name="can_deliver"
                                        :value="person?.can_deliver ? '1' : '0'"
                                    >
                                        <option value="0">Tidak</option>
                                        <option value="1">Ya</option>
                                    </select></label
                                >
                            </div>
                            <p
                                v-if="Object.keys(errors).length"
                                class="m1-error"
                                role="alert"
                            >
                                {{ Object.values(errors).join(' ') }}
                            </p>
                            <button class="m1-primary" :disabled="processing">
                                {{ person ? 'Simpan staf' : 'Tambah staf' }}
                            </button>
                        </Form>
                        <Form
                            v-if="person"
                            :action="revoke(person.public_id)"
                            class="mt-4 space-y-3 border-t border-slate-200 pt-4"
                            reset-on-success
                            v-slot="{ errors, processing }"
                        >
                            <label class="m1-field"
                                >Alasan pencabutan
                                <input name="reason" maxlength="500" required
                            /></label>
                            <p
                                v-if="errors.reason"
                                class="m1-error"
                                role="alert"
                            >
                                {{ errors.reason }}
                            </p>
                            <button class="m1-neutral" :disabled="processing">
                                Cabut semua sesi
                            </button>
                        </Form>
                    </details>
                </section>

                <section
                    v-if="section === 'approvals' && canOperatePos"
                    class="space-y-3"
                >
                    <Form
                        :action="requestApproval()"
                        :headers="{ 'Idempotency-Key': approvalKey }"
                        reset-on-success
                        class="m1-card space-y-3"
                        @success="renewApprovalKey"
                        v-slot="{ errors, processing }"
                    >
                        <h3 class="font-semibold">Ajukan persetujuan</h3>
                        <div class="m1-form-grid">
                            <label class="m1-field"
                                >ID pesanan
                                <input
                                    name="order_public_id"
                                    maxlength="26"
                                    required
                            /></label>
                            <label class="m1-field"
                                >Jenis
                                <select name="request_type">
                                    <option
                                        v-for="(label, value) in orderTypes"
                                        :key="value"
                                        :value="value"
                                    >
                                        {{ label }}
                                    </option>
                                </select></label
                            >
                        </div>
                        <label class="m1-field"
                            >Alasan
                            <input name="reason" maxlength="500" required
                        /></label>
                        <p
                            v-if="Object.keys(errors).length"
                            class="m1-error"
                            role="alert"
                        >
                            {{ Object.values(errors).join(' ') }}
                        </p>
                        <button class="m1-primary" :disabled="processing">
                            Ajukan
                        </button>
                    </Form>
                    <div
                        v-for="item in approvals"
                        :key="item.public_id"
                        class="m1-card"
                    >
                        <p class="font-medium">
                            {{ item.order_code }} ·
                            {{
                                orderTypes[
                                    item.request_type as keyof typeof orderTypes
                                ]
                            }}
                            · {{ item.status }}
                        </p>
                        <p class="mt-1 text-sm text-slate-600">
                            {{ item.reason }}
                        </p>
                        <div
                            v-if="item.can_decide"
                            class="mt-3 flex flex-wrap items-end gap-3"
                        >
                            <Form
                                :action="approve(item.public_id)"
                                v-slot="{ processing }"
                                ><button
                                    class="m1-primary"
                                    :disabled="processing"
                                >
                                    Setujui
                                </button></Form
                            >
                            <Form
                                :action="reject(item.public_id)"
                                class="flex flex-wrap items-end gap-3"
                                v-slot="{ processing }"
                            >
                                <label class="m1-field"
                                    >Alasan penolakan
                                    <input
                                        name="reason"
                                        maxlength="500"
                                        required
                                /></label>
                                <button
                                    class="m1-neutral"
                                    :disabled="processing"
                                >
                                    Tolak
                                </button>
                            </Form>
                        </div>
                    </div>
                </section>

                <section v-if="section === 'audit' && manager" class="m1-card">
                    <p v-if="audit.length === 0" class="text-sm text-slate-600">
                        Belum ada aktivitas.
                    </p>
                    <div
                        v-for="event in audit"
                        :key="event.id"
                        class="border-b border-slate-100 py-3 last:border-0"
                    >
                        <p class="text-sm font-medium">
                            {{ event.action }} · {{ event.subject_type }}
                        </p>
                        <p class="text-sm text-slate-600">
                            {{ event.actor_name ?? 'Sistem' }} ·
                            {{
                                new Date(event.created_at).toLocaleString(
                                    'id-ID',
                                )
                            }}
                        </p>
                        <p v-if="event.reason" class="text-sm text-slate-600">
                            {{ event.reason }}
                        </p>
                    </div>
                </section>
            </div>
        </div>
    </main>
</template>
