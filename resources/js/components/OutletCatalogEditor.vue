<script setup lang="ts">
import { Form } from '@inertiajs/vue3';
import { store, update } from '@/routes/manager/catalog';

type Entity =
    | 'categories'
    | 'products'
    | 'modifier-groups'
    | 'modifier-options';
type Choice = { id: number; name: string };
type Record = {
    id: number;
    name: string;
    is_active?: boolean;
    sort_order?: number;
    category_id?: number;
    description?: string | null;
    base_price?: number;
    modifier_groups?: Choice[];
    is_required?: boolean;
    min_select?: number;
    max_select?: number;
    modifier_group_id?: number;
    price_delta?: number;
};

defineProps<{
    entity: Entity;
    record?: Record;
    categories: Choice[];
    groups: Choice[];
}>();
</script>

<template>
    <Form
        :action="record ? update({ entity, id: record.id }) : store({ entity })"
        :reset-on-success="!record"
        class="space-y-3"
        v-slot="{ errors, processing }"
    >
        <div class="m1-form-grid">
            <label class="m1-field"
                >Nama
                <input
                    name="name"
                    :value="record?.name"
                    maxlength="120"
                    required
            /></label>
            <label v-if="entity !== 'modifier-groups'" class="m1-field"
                >Status
                <select
                    name="is_active"
                    :value="record?.is_active === false ? '0' : '1'"
                >
                    <option value="1">Aktif</option>
                    <option value="0">Nonaktif</option>
                </select>
            </label>
            <label v-if="entity !== 'products'" class="m1-field"
                >Urutan
                <input
                    name="sort_order"
                    type="number"
                    min="0"
                    step="1"
                    :value="record?.sort_order ?? 0"
                    required
                />
            </label>
            <template v-if="entity === 'products'">
                <label class="m1-field"
                    >Kategori
                    <select
                        name="category_id"
                        :value="record?.category_id"
                        required
                    >
                        <option value="" disabled>Pilih kategori</option>
                        <option
                            v-for="category in categories"
                            :key="category.id"
                            :value="category.id"
                        >
                            {{ category.name }}
                        </option>
                    </select>
                </label>
                <label class="m1-field"
                    >Harga dasar (Rp)
                    <input
                        name="base_price"
                        type="number"
                        min="0"
                        step="1"
                        :value="record?.base_price"
                        required
                    />
                </label>
                <label class="m1-field"
                    >Deskripsi
                    <input
                        name="description"
                        :value="record?.description ?? ''"
                        maxlength="500"
                /></label>
            </template>
            <template v-if="entity === 'modifier-groups'">
                <label class="m1-field"
                    >Jenis pilihan
                    <select
                        name="is_required"
                        :value="record?.is_required ? '1' : '0'"
                    >
                        <option value="0">Opsional</option>
                        <option value="1">Wajib</option>
                    </select>
                </label>
                <label class="m1-field"
                    >Minimum
                    <input
                        name="min_select"
                        type="number"
                        min="0"
                        max="100"
                        :value="record?.min_select ?? 0"
                        required
                    />
                </label>
                <label class="m1-field"
                    >Maksimum
                    <input
                        name="max_select"
                        type="number"
                        min="1"
                        max="100"
                        :value="record?.max_select ?? 1"
                        required
                    />
                </label>
            </template>
            <template v-if="entity === 'modifier-options'">
                <label class="m1-field"
                    >Grup pilihan
                    <select
                        name="modifier_group_id"
                        :value="record?.modifier_group_id"
                        required
                    >
                        <option value="" disabled>Pilih grup</option>
                        <option
                            v-for="group in groups"
                            :key="group.id"
                            :value="group.id"
                        >
                            {{ group.name }}
                        </option>
                    </select>
                </label>
                <label class="m1-field"
                    >Selisih harga (Rp)
                    <input
                        name="price_delta"
                        type="number"
                        step="1"
                        :value="record?.price_delta ?? 0"
                        required
                    />
                </label>
            </template>
        </div>
        <fieldset
            v-if="entity === 'products' && groups.length"
            class="flex flex-wrap gap-3"
        >
            <legend class="mb-2 text-sm font-medium">Grup pilihan</legend>
            <label
                v-for="group in groups"
                :key="group.id"
                class="flex items-center gap-2 rounded-md border border-slate-200 px-3 py-1.5 text-sm"
            >
                <input
                    name="modifier_group_ids[]"
                    type="checkbox"
                    :value="group.id"
                    :checked="
                        record?.modifier_groups?.some(
                            (linked) => linked.id === group.id,
                        )
                    "
                />
                {{ group.name }}
            </label>
        </fieldset>
        <p v-if="Object.keys(errors).length" class="m1-error" role="alert">
            {{ Object.values(errors).join(' ') }}
        </p>
        <button class="m1-primary" :disabled="processing">
            {{ record ? 'Simpan perubahan' : 'Tambah' }}
        </button>
    </Form>
</template>
