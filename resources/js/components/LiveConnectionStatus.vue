<script setup lang="ts">
import { computed } from 'vue';
import type { LiveMode } from '@/lib/useLiveScreen';

const props = defineProps<{ mode: LiveMode; lastSync: number | null }>();
const formatTime = new Intl.DateTimeFormat('id-ID', { timeStyle: 'medium' });
const status = computed(
    () =>
        ({
            live: 'Pembaruan langsung aktif',
            polling: 'Pembaruan langsung terputus. Memeriksa lewat server.',
            offline: 'Koneksi internet terputus.',
        })[props.mode],
);
</script>

<template>
    <div
        class="flex flex-wrap items-center gap-x-3 gap-y-1 text-sm text-slate-600"
        :data-live-mode="mode"
    >
        <p role="status" :class="{ 'text-amber-900': mode !== 'live' }">
            {{ status }}
        </p>
        <p v-if="lastSync !== null">
            Terakhir diperbarui
            <time :datetime="new Date(lastSync).toISOString()">{{
                formatTime.format(lastSync)
            }}</time>
        </p>
    </div>
</template>
