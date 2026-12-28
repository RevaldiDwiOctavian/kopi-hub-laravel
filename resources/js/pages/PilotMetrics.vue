<script setup lang="ts">
import { Head, Link, router, useHttp } from '@inertiajs/vue3';
import { ref } from 'vue';
import { pilotMetrics, recordQueue, shifts } from '@/routes/manager/reports';

defineProps<{
    hours: number;
    flows: Record<string, number>;
    queue: {
        comparison_window: string;
        period: string;
        samples: number;
        median_wait: number;
    }[];
    tickets: {
        total: number;
        unseen: number;
        duplicates: number;
        onTime: number;
        medianReady: number | null;
        medianDelivery: number | null;
    };
}>();
const period = ref('BASELINE');
const windowName = ref('');
const observedAt = ref('');
const waitSeconds = ref<number>();
const message = ref('');
let key = '';
const form = useHttp<Record<string, string | number>>({});
function changeHours(event: Event) {
    router.get(
        pilotMetrics.url({
            query: { hours: Number((event.target as HTMLSelectElement).value) },
        }),
    );
}
async function submit() {
    if (waitSeconds.value === undefined) return;
    key ||= Array.from(crypto.getRandomValues(new Uint8Array(16)), (byte) =>
        byte.toString(16).padStart(2, '0'),
    ).join('');
    form.transform(() => ({
        period: period.value,
        comparison_window: windowName.value,
        observed_at: new Date(observedAt.value).toISOString(),
        wait_seconds: waitSeconds.value ?? 0,
    }));
    try {
        await form.post(recordQueue.url(), {
            headers: { Accept: 'application/json', 'Idempotency-Key': key },
            onSuccess: () => {
                key = '';
                message.value = 'Observasi tersimpan.';
                router.reload({ only: ['queue'] });
            },
            onError: () => {
                message.value = 'Periksa waktu dan durasi observasi.';
            },
        });
    } catch {
        message.value ||= 'Observasi belum dapat dipastikan tersimpan.';
    }
}
const seconds = (value: number | null) =>
    value === null
        ? 'Belum ada sampel'
        : Number(value).toLocaleString('id-ID', { maximumFractionDigits: 1 }) +
          ' detik';
</script>

<template>
    <main class="m1-shell min-h-screen px-4 py-6">
        <Head title="Metrik pilot" />
        <div class="mx-auto grid max-w-4xl gap-4">
            <header
                class="m1-card flex flex-wrap items-end justify-between gap-3"
            >
                <div>
                    <Link :href="shifts()" class="underline"
                        >Laporan shift</Link
                    >
                    <h1 class="text-2xl font-semibold">Metrik pilot</h1>
                </div>
                <label class="m1-field"
                    >Periode laporan
                    <select :value="hours" @change="changeHours">
                        <option
                            v-for="range in [8, 24, 72, 168]"
                            :key="range"
                            :value="range"
                        >
                            {{ range }} jam terakhir
                        </option>
                    </select>
                </label>
            </header>
            <section class="m1-card grid gap-2">
                <h2 class="font-semibold">Tiket utama KDS</h2>
                <p v-if="tickets.total">
                    {{ tickets.onTime }} dari {{ tickets.total }} tampil dalam 3
                    detik ({{
                        ((100 * tickets.onTime) / tickets.total).toFixed(1)
                    }}%).
                </p>
                <p v-else>Belum ada sampel tiket.</p>
                <p>
                    {{ tickets.unseen }} tanpa bukti tampil ·
                    {{ tickets.duplicates }} tercatat tampil ganda
                </p>
                <p>
                    Median masuk ke siap {{ seconds(tickets.medianReady) }} ·
                    siap ke diantar {{ seconds(tickets.medianDelivery) }}
                </p>
                <p v-for="(total, flow) in flows" :key="flow">
                    {{ flow }} · {{ total }} pesanan
                </p>
            </section>
            <section class="m1-card grid gap-3">
                <h2 class="font-semibold">Antrean fisik</h2>
                <p
                    v-for="entry in queue"
                    :key="entry.comparison_window + entry.period"
                >
                    {{ entry.comparison_window }} ·
                    {{
                        entry.period === 'BASELINE'
                            ? 'Sebelum pilot'
                            : 'Saat pilot'
                    }}
                    · median {{ seconds(entry.median_wait) }} ({{
                        entry.samples
                    }}
                    sampel)
                </p>
                <form class="m1-form-grid" @submit.prevent="submit">
                    <label class="m1-field"
                        >Periode
                        <select v-model="period">
                            <option value="BASELINE">Sebelum pilot</option>
                            <option value="PILOT">Saat pilot</option>
                        </select>
                    </label>
                    <label class="m1-field"
                        >Kelompok pembanding<input
                            v-model.trim="windowName"
                            required
                            maxlength="80"
                            placeholder="Sabtu 15.00–17.00"
                    /></label>
                    <label class="m1-field"
                        >Waktu observasi<input
                            v-model="observedAt"
                            type="datetime-local"
                            required
                    /></label>
                    <label class="m1-field"
                        >Waktu tunggu (detik)<input
                            v-model.number="waitSeconds"
                            type="number"
                            min="0"
                            max="86400"
                            required
                    /></label>
                    <button
                        class="m1-primary w-fit"
                        :disabled="form.processing"
                    >
                        Simpan observasi
                    </button>
                </form>
                <p v-if="message" role="status">{{ message }}</p>
            </section>
        </div>
    </main>
</template>
