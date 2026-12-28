<script setup lang="ts">
import { Head, Link, router, useHttp } from '@inertiajs/vue3';
import { computed, nextTick, onMounted, onUnmounted, ref, watch } from 'vue';
import LiveConnectionStatus from '@/components/LiveConnectionStatus.vue';
import { useLiveScreen } from '@/lib/useLiveScreen';
import { action as kitchenAction, flagIssue } from '@/routes/kds/tickets';
import { observe } from '@/routes/kds';
import {
    action as deliveryAction,
    resolveWithdrawal,
} from '@/routes/delivery/tickets';
import { move } from '@/routes/pos/production';
import { workspace } from '@/routes/staff';

type Item = {
    id: number;
    name: string;
    quantity: number;
    options: string[];
    notes: string | null;
    status: string;
    issue: string | null;
};
type Ticket = {
    id: string;
    shortCode: string;
    type: 'PRIMARY' | 'REMAKE';
    tableNumber: string;
    queuedAt: string;
    production: string;
    delivery: string;
    revision: number;
    hasIssue: boolean;
    withdrawalPending: boolean;
    withdrawalApprovalId: string | null;
    withdrawalItems: { item_id: number; name: string; quantity: number }[];
    baristaId: number | null;
    barista: string | null;
    runnerId: number | null;
    runner: string | null;
    items: Item[];
};
type BoardAction =
    | 'claim'
    | 'ready'
    | 'takeover'
    | 'handoff'
    | 'return-ready'
    | 'deliver'
    | 'withdrawn'
    | 'delivered-during-stop'
    | 'flag-issue'
    | 'move';
type TicketForm = {
    revision: number;
    reason?: string;
    staff_id?: string;
    table_id?: string;
    approval_id?: string;
    outcome?: 'WITHDRAWN' | 'ALREADY_DELIVERED';
};
const props = defineProps<{
    board: 'kds' | 'delivery' | 'pos';
    outletId: number;
    actorId: number;
    manager: boolean;
    tickets: Ticket[];
    tables: { public_id: string; table_number: string }[];
    replacements: { id: number; publicId: string; name: string }[];
}>();
const { mode: liveMode, lastSync } = useLiveScreen(
    () => [{ name: `outlet.${props.outletId}.${props.board}`, private: true }],
    ['tickets', 'replacements', 'tables'],
);
const actions: Record<BoardAction, string> = {
    claim: 'Ambil tiket',
    ready: 'Tandai siap',
    takeover: 'Alihkan tugas',
    handoff: 'Serah terima',
    'return-ready': 'Kembalikan ke Siap',
    deliver: 'Sudah diantar',
    withdrawn: 'Item ditarik',
    'delivered-during-stop': 'Sudah diserahkan',
    'flag-issue': 'Tandai masalah',
    move: 'Pindah meja',
};
const panels = {
    kds: [
        { state: 'QUEUED', name: 'Baru' },
        { state: 'BREWING', name: 'Sedang diracik' },
        { state: 'READY', name: 'Siap' },
    ],
    delivery: [
        { state: 'WAITING_PICKUP', name: 'Siap diantar' },
        { state: 'DELIVERING', name: 'Sedang diantar' },
    ],
    pos: [
        { state: 'ISSUE', name: 'Perlu ditangani' },
        { state: 'ACTIVE', name: 'Tiket aktif lainnya' },
    ],
};
const titles = {
    kds: 'Layar barista',
    delivery: 'Pengantaran',
    pos: 'Produksi dan tujuan meja',
};
const now = ref(Date.now());
const online = ref(true);
const audioEnabled = ref(false);
const newTickets = ref(new Set<string>());
const alert = ref('');
const dialog = ref<HTMLDialogElement>();
const edit = ref<{ ticket: Ticket; action: BoardAction; item?: Item }>();
const reason = ref('');
const destination = ref('');
const form = useHttp<TicketForm>({ revision: 1 });
const replacementNeeded = computed(
    () => edit.value?.action === 'handoff' || edit.value?.action === 'takeover',
);
const waiting = computed(
    () =>
        new Set(
            props.tickets
                .filter((ticket) => ticket.production === 'QUEUED')
                .map((ticket) => ticket.id),
        ),
);
let timeHandle: number | undefined;
let audio: AudioContext | undefined;
let seen = new Set<string>();
const observed = new Set<string>();
const observation = useHttp<{ tickets: { id: string; duplicate: boolean }[] }>({
    tickets: [],
});

async function observeRenderedTickets() {
    if (
        props.board !== 'kds' ||
        document.visibilityState !== 'visible' ||
        observation.processing
    )
        return;
    await nextTick();
    await new Promise<void>((resolve) =>
        requestAnimationFrame(() => requestAnimationFrame(() => resolve())),
    );
    const counts = new Map<string, number>();
    for (const entry of document.querySelectorAll<HTMLElement>(
        '[data-kds-ticket]',
    )) {
        const id = entry.dataset.kdsTicket;
        if (id) counts.set(id, (counts.get(id) ?? 0) + 1);
    }
    const tickets = [...counts]
        .filter(([id, count]) => !observed.has(id) || count > 1)
        .slice(0, 100)
        .map(([id, count]) => ({ id, duplicate: count > 1 }));
    if (!tickets.length) return;
    observation.tickets = tickets;
    try {
        await observation.post(observe.url(), {
            headers: { Accept: 'application/json' },
            onSuccess: () => tickets.forEach(({ id }) => observed.add(id)),
        });
    } catch {
        // A later refresh can report the same tickets safely.
    }
}

function updateNetwork() {
    online.value = navigator.onLine;
}

onMounted(() => {
    timeHandle = window.setInterval(() => {
        now.value = Date.now();
    }, 10_000);
    updateNetwork();
    window.addEventListener('online', updateNetwork);
    window.addEventListener('offline', updateNetwork);
    document.addEventListener('visibilitychange', observeRenderedTickets);
    seen = new Set(waiting.value);
    void observeRenderedTickets();
});
onUnmounted(() => {
    window.clearInterval(timeHandle);
    window.removeEventListener('online', updateNetwork);
    window.removeEventListener('offline', updateNetwork);
    document.removeEventListener('visibilitychange', observeRenderedTickets);
    void audio?.close();
});
watch(
    () => props.tickets,
    () => void observeRenderedTickets(),
);

async function toggleAudio() {
    if (audioEnabled.value) {
        audioEnabled.value = false;
        return;
    }
    try {
        audio ??= new AudioContext();
        await audio.resume();
        audioEnabled.value = true;
    } catch {
        alert.value = 'Perangkat tidak dapat mengaktifkan bunyi.';
    }
}

watch(waiting, (ids) => {
    if (props.board !== 'kds') return;
    const arrivals = [...ids].filter((id) => !seen.has(id));
    newTickets.value = new Set(
        [...newTickets.value, ...arrivals].filter((id) => ids.has(id)),
    );
    seen = ids;
    if (arrivals.length && audioEnabled.value && audio?.state === 'running') {
        const tone = audio.createOscillator();
        const volume = audio.createGain();
        volume.gain.value = 0.1;
        tone.frequency.value = 620;
        tone.connect(volume).connect(audio.destination);
        tone.start();
        tone.stop(audio.currentTime + 0.14);
        tone.onended = () => {
            tone.disconnect();
            volume.disconnect();
        };
    }
});

function grouped(state: string) {
    return props.tickets.filter((ticket) => {
        if (props.board === 'kds') return ticket.production === state;
        if (props.board === 'delivery') return ticket.delivery === state;
        return ticket.hasIssue === (state === 'ISSUE');
    });
}

function open(ticket: Ticket, action: BoardAction, item?: Item) {
    edit.value = { ticket, action, item };
    reason.value = '';
    destination.value = '';
    dialog.value?.showModal();
}

async function execute(ticket: Ticket, action: BoardAction, item?: Item) {
    alert.value = '';
    const resolvesWithdrawal =
        action === 'withdrawn' || action === 'delivered-during-stop';
    let url: string;
    if (action === 'move') {
        url = move.url(ticket.id);
    } else if (action === 'flag-issue' && item) {
        url = flagIssue.url({ ticket: ticket.id, ticketItem: item.id });
    } else if (props.board === 'kds') {
        url = kitchenAction.url({ ticket: ticket.id, action });
    } else if (resolvesWithdrawal) {
        url = resolveWithdrawal.url(ticket.id);
    } else {
        url = deliveryAction.url({ ticket: ticket.id, action });
    }
    form.revision = ticket.revision;
    form.reason = reason.value.trim() || undefined;
    form.staff_id = replacementNeeded.value ? destination.value : undefined;
    form.table_id = action === 'move' ? destination.value : undefined;
    form.approval_id = resolvesWithdrawal
        ? (ticket.withdrawalApprovalId ?? undefined)
        : undefined;
    form.outcome = resolvesWithdrawal
        ? action === 'withdrawn'
            ? 'WITHDRAWN'
            : 'ALREADY_DELIVERED'
        : undefined;

    try {
        await form.post(url, {
            headers: { Accept: 'application/json' },
            onError: () => {
                alert.value = 'Lengkapi data tindakan dan coba lagi.';
            },
            onHttpException: (response) => {
                try {
                    alert.value =
                        JSON.parse(response.data).message ||
                        'Tindakan tidak dapat dilanjutkan.';
                } catch {
                    alert.value = 'Tindakan tidak dapat dilanjutkan.';
                }
                if ([403, 404, 409].includes(response.status))
                    router.reload({ only: ['tickets'] });
            },
            onNetworkError: () => {
                alert.value =
                    'Hasil tindakan belum diketahui. Muat ulang sebelum mencoba lagi.';
            },
        });
        dialog.value?.close();
        router.reload({ only: ['tickets'] });
    } catch {
        // Failure details are shown by the callbacks.
    }
}

function confirm() {
    if (edit.value)
        void execute(edit.value.ticket, edit.value.action, edit.value.item);
}
</script>

<template>
    <main class="m1-shell min-h-screen p-4 sm:p-6">
        <Head :title="titles[board]" />
        <div class="mx-auto grid max-w-7xl gap-4">
            <header class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <Link :href="workspace()" class="text-sm underline"
                        >Operasi outlet</Link
                    >
                    <h1 class="text-3xl font-semibold">{{ titles[board] }}</h1>
                </div>
                <div class="flex flex-wrap gap-2">
                    <button
                        v-if="board === 'kds'"
                        class="m1-neutral"
                        type="button"
                        :aria-pressed="audioEnabled"
                        @click="toggleAudio"
                    >
                        Bunyi {{ audioEnabled ? 'aktif' : 'nonaktif' }}
                    </button>
                    <button
                        class="m1-neutral"
                        type="button"
                        :disabled="!online"
                        @click="
                            router.reload({
                                only: ['tickets', 'replacements', 'tables'],
                            })
                        "
                    >
                        Muat ulang
                    </button>
                </div>
            </header>
            <LiveConnectionStatus :mode="liveMode" :last-sync="lastSync" />
            <p
                v-if="!online"
                role="status"
                class="rounded bg-amber-100 p-3 text-amber-950"
            >
                Koneksi terputus. Tindakan tiket dijeda.
            </p>
            <p
                v-if="alert"
                role="status"
                class="rounded bg-red-100 p-3 text-red-900"
            >
                {{ alert }}
            </p>
            <div
                class="grid gap-4 md:grid-cols-[repeat(auto-fit,minmax(15rem,1fr))]"
            >
                <section
                    v-for="panel in panels[board]"
                    :key="panel.state"
                    class="grid content-start gap-3"
                >
                    <h2 class="text-lg font-semibold">{{ panel.name }}</h2>
                    <p
                        v-if="!grouped(panel.state).length"
                        class="text-sm text-slate-600"
                    >
                        Tidak ada tiket.
                    </p>
                    <article
                        v-for="ticket in grouped(panel.state)"
                        :key="ticket.id"
                        :data-kds-ticket="
                            board === 'kds' ? ticket.id : undefined
                        "
                        class="m1-card grid gap-3"
                    >
                        <div>
                            <h3 class="text-xl font-semibold">
                                {{ ticket.shortCode }} · Meja
                                {{ ticket.tableNumber }}
                            </h3>
                            <p class="text-sm text-slate-600">
                                {{
                                    Math.max(
                                        0,
                                        Math.floor(
                                            (now -
                                                Date.parse(ticket.queuedAt)) /
                                                60000,
                                        ),
                                    )
                                }}
                                menit sejak masuk
                            </p>
                            <p
                                v-if="newTickets.has(ticket.id)"
                                class="font-medium text-teal-800"
                            >
                                Tiket baru
                            </p>
                            <p v-if="ticket.barista" class="text-sm">
                                Barista: {{ ticket.barista }}
                            </p>
                            <p v-if="ticket.runner" class="text-sm">
                                Pengantar: {{ ticket.runner }}
                            </p>
                            <p
                                v-if="ticket.withdrawalPending"
                                class="font-medium text-red-800"
                            >
                                Hentikan penyerahan. Menunggu hasil penarikan.
                            </p>
                            <ul v-if="ticket.withdrawalPending" class="text-sm">
                                <li
                                    v-for="item in ticket.withdrawalItems"
                                    :key="item.item_id"
                                >
                                    {{ item.quantity }} × {{ item.name }}
                                </li>
                            </ul>
                        </div>
                        <p
                            v-if="ticket.type === 'REMAKE'"
                            class="text-sm font-medium"
                        >
                            Racik ulang
                        </p>
                        <ul class="grid gap-2">
                            <li
                                v-for="item in ticket.items"
                                :key="item.id"
                                class="border-b border-slate-200 pb-2"
                            >
                                <p class="font-medium">
                                    {{ item.quantity }} × {{ item.name }}
                                </p>
                                <p v-if="item.options.length" class="text-sm">
                                    {{ item.options.join(', ') }}
                                </p>
                                <p
                                    v-if="item.notes"
                                    class="text-sm break-words"
                                >
                                    {{ item.notes }}
                                </p>
                                <p
                                    v-if="item.issue"
                                    class="text-sm text-red-800"
                                >
                                    Masalah: {{ item.issue }}
                                </p>
                                <p
                                    v-if="item.status === 'CANCELLED'"
                                    class="text-sm text-red-800"
                                >
                                    Dibatalkan
                                </p>
                                <button
                                    v-if="
                                        board === 'kds' &&
                                        ticket.production === 'BREWING' &&
                                        ticket.baristaId === actorId &&
                                        item.status === 'OK'
                                    "
                                    class="mt-1 min-h-10 rounded px-2 text-sm underline"
                                    type="button"
                                    :disabled="
                                        !online ||
                                        form.processing ||
                                        ticket.withdrawalPending
                                    "
                                    @click="open(ticket, 'flag-issue', item)"
                                >
                                    Tandai masalah
                                </button>
                            </li>
                        </ul>
                        <div
                            v-if="
                                board === 'delivery' &&
                                ticket.withdrawalPending &&
                                ticket.runnerId === actorId
                            "
                            class="flex flex-wrap gap-2"
                        >
                            <button
                                type="button"
                                class="m1-primary"
                                :disabled="!online || form.processing"
                                @click="open(ticket, 'withdrawn')"
                            >
                                Item ditarik
                            </button>
                            <button
                                type="button"
                                class="m1-neutral"
                                :disabled="!online || form.processing"
                                @click="open(ticket, 'delivered-during-stop')"
                            >
                                Sudah diserahkan
                            </button>
                        </div>
                        <button
                            v-if="
                                board === 'delivery' &&
                                ticket.withdrawalPending &&
                                manager
                            "
                            type="button"
                            class="m1-neutral w-fit"
                            :disabled="!online || form.processing"
                            @click="open(ticket, 'takeover')"
                        >
                            Alihkan pengantar
                        </button>
                        <fieldset
                            :disabled="
                                !online ||
                                form.processing ||
                                ticket.withdrawalPending
                            "
                            class="flex flex-wrap gap-2 disabled:opacity-60"
                        >
                            <button
                                v-if="
                                    (board === 'kds' &&
                                        ticket.production === 'QUEUED') ||
                                    (board === 'delivery' &&
                                        ticket.delivery === 'WAITING_PICKUP')
                                "
                                type="button"
                                class="m1-primary"
                                @click="execute(ticket, 'claim')"
                            >
                                Ambil tiket
                            </button>
                            <button
                                v-if="
                                    board === 'kds' &&
                                    ticket.production === 'BREWING' &&
                                    ticket.baristaId === actorId
                                "
                                type="button"
                                class="m1-primary disabled:opacity-50"
                                :disabled="ticket.hasIssue"
                                @click="execute(ticket, 'ready')"
                            >
                                Tandai siap
                            </button>
                            <template
                                v-if="
                                    board === 'delivery' &&
                                    ticket.delivery === 'DELIVERING' &&
                                    ticket.runnerId === actorId
                                "
                            >
                                <button
                                    type="button"
                                    class="m1-primary"
                                    @click="execute(ticket, 'deliver')"
                                >
                                    Sudah diantar
                                </button>
                                <button
                                    type="button"
                                    class="m1-neutral"
                                    @click="open(ticket, 'handoff')"
                                >
                                    Serah terima
                                </button>
                                <button
                                    type="button"
                                    class="m1-neutral"
                                    @click="open(ticket, 'return-ready')"
                                >
                                    Kembalikan ke Siap
                                </button>
                            </template>
                            <button
                                v-if="
                                    manager &&
                                    ((board === 'kds' &&
                                        ticket.production === 'BREWING') ||
                                        (board === 'delivery' &&
                                            ticket.delivery === 'DELIVERING'))
                                "
                                type="button"
                                class="m1-neutral"
                                @click="open(ticket, 'takeover')"
                            >
                                Alihkan tugas
                            </button>
                            <button
                                v-if="board === 'pos'"
                                type="button"
                                class="m1-neutral"
                                @click="open(ticket, 'move')"
                            >
                                Pindah meja
                            </button>
                        </fieldset>
                    </article>
                </section>
            </div>
            <dialog
                ref="dialog"
                aria-labelledby="ticket-action-label"
                class="m-auto w-[min(28rem,calc(100%-2rem))] rounded-xl bg-white p-5 text-slate-950 backdrop:bg-slate-950/60"
            >
                <form v-if="edit" class="grid gap-3" @submit.prevent="confirm">
                    <h2 id="ticket-action-label" class="text-lg font-semibold">
                        {{ actions[edit.action] }} · {{ edit.ticket.shortCode }}
                    </h2>
                    <label v-if="replacementNeeded" class="m1-field"
                        >Staf pengganti
                        <select v-model="destination" required>
                            <option value="">Pilih staf</option>
                            <option
                                v-for="person in replacements.filter(
                                    (staff) =>
                                        staff.id !==
                                        (board === 'kds'
                                            ? edit?.ticket.baristaId
                                            : edit?.ticket.runnerId),
                                )"
                                :key="person.publicId"
                                :value="person.publicId"
                            >
                                {{ person.name }}
                            </option>
                        </select>
                    </label>
                    <label v-if="edit.action === 'move'" class="m1-field"
                        >Meja tujuan
                        <select v-model="destination" required>
                            <option value="">Pilih meja</option>
                            <option
                                v-for="table in tables.filter(
                                    (entry) =>
                                        entry.table_number !==
                                        edit?.ticket.tableNumber,
                                )"
                                :key="table.public_id"
                                :value="table.public_id"
                            >
                                {{ table.table_number }}
                            </option>
                        </select>
                    </label>
                    <label class="m1-field"
                        >Alasan<textarea
                            v-model.trim="reason"
                            maxlength="250"
                            required
                        />
                    </label>
                    <p v-if="alert" role="status" class="text-sm text-red-800">
                        {{ alert }}
                    </p>
                    <div class="flex justify-end gap-2">
                        <button
                            class="m1-neutral"
                            type="button"
                            @click="dialog?.close()"
                        >
                            Batal
                        </button>
                        <button
                            class="m1-primary"
                            type="submit"
                            :disabled="!online || form.processing"
                        >
                            Simpan
                        </button>
                    </div>
                </form>
            </dialog>
        </div>
    </main>
</template>
