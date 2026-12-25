<script setup lang="ts">
import { Form, Head } from '@inertiajs/vue3';
import { login } from '@/routes/staff';
</script>

<template>
    <main class="m1-shell grid min-h-screen place-items-center px-6">
        <Head title="Masuk staf" />
        <section class="m1-card w-full max-w-sm">
            <p class="m1-brand">KopiHub</p>
            <h1 class="mt-4 text-2xl font-semibold">Masuk staf</h1>
            <Form
                :action="login()"
                reset-on-success
                class="mt-6 space-y-4"
                v-slot="{ errors, processing }"
            >
                <label class="m1-field"
                    >Email
                    <input
                        name="email"
                        type="email"
                        autocomplete="username"
                        required
                /></label>
                <label class="m1-field"
                    >Kata sandi
                    <input
                        name="password"
                        type="password"
                        autocomplete="current-password"
                        required
                /></label>
                <p
                    v-if="errors.email ?? errors.password"
                    role="alert"
                    class="m1-error"
                >
                    {{ errors.email ?? errors.password }}
                </p>
                <button class="m1-primary w-full" :disabled="processing">
                    Masuk
                </button>
            </Form>
        </section>
    </main>
</template>
