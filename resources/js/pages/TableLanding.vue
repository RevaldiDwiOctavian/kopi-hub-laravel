<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
defineProps<{ tableNumber: string }>();
</script>

<template>
    <main class="m1-shell grid min-h-screen place-items-center px-6">
        <Head :title="'Meja ' + tableNumber" />
        <section class="m1-card w-full max-w-sm text-center">
            <p class="m1-brand">KopiHub</p>
            <h1 class="mt-4 text-3xl font-semibold">Meja {{ tableNumber }}</h1>
            <p class="mt-3 text-slate-600">
                Pemesanan melalui HP belum tersedia. Silakan hubungi staf
                outlet.
            </p>
        </section>
    </main>
</template>
