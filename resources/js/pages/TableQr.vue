<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { workspace } from '@/routes/staff';
defineProps<{ tableNumber: string; qrImage: string }>();

function printTable() {
    window.print();
}
</script>

<template>
    <main
        class="m1-shell grid min-h-screen place-items-center px-6 print:bg-white"
    >
        <Head :title="'Cetak QR meja ' + tableNumber" />
        <section class="m1-card text-center print:border-0 print:shadow-none">
            <p class="m1-brand">KopiHub</p>
            <h1 class="mt-4 text-3xl font-semibold">Meja {{ tableNumber }}</h1>
            <img
                :src="qrImage"
                :alt="'Kode QR meja ' + tableNumber"
                class="mx-auto mt-4 w-72 max-w-full"
            />
            <div class="mt-6 flex justify-center gap-3 print:hidden">
                <Link :href="workspace()" class="m1-neutral">Kembali</Link>
                <button type="button" class="m1-primary" @click="printTable">
                    Cetak QR
                </button>
            </div>
        </section>
    </main>
</template>
