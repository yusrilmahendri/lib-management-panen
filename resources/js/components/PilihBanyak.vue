<script setup lang="ts">
import { computed, ref } from 'vue';
import type { Pilihan } from '@/lib/utils';

const props = defineProps<{ label: string; items: Pilihan[] }>();
const ids = defineModel<number[]>({ required: true });
const search = ref('');
const filtered = computed(() =>
    props.items.filter((item) =>
        item.nama.toLowerCase().includes(search.value.trim().toLowerCase()),
    ),
);
</script>

<template>
    <fieldset
        class="min-w-0 rounded-2xl border border-stone-200 p-4 sm:col-span-2"
    >
        <legend class="px-2 font-bold">
            {{ label }} · {{ ids.length }} dipilih
        </legend>
        <div class="flex flex-wrap items-center gap-3">
            <input
                v-model="search"
                type="search"
                :placeholder="'Cari ' + label.toLowerCase()"
                :aria-label="'Cari ' + label"
                class="min-w-32 flex-1"
                @keydown.enter.prevent
            />
            <button type="button" @click="ids = items.map((item) => item.id)">
                Pilih semua
            </button>
            <button type="button" @click="ids = []">Kosongkan</button>
        </div>
        <div class="mt-3 flex max-h-44 flex-wrap gap-2 overflow-y-auto">
            <label
                v-for="item in filtered"
                :key="item.id"
                class="flex cursor-pointer items-center gap-2 rounded-xl border border-stone-200 px-3 py-2 has-checked:border-emerald-700 has-checked:bg-emerald-50"
            >
                <input
                    v-model="ids"
                    type="checkbox"
                    :value="item.id"
                    class="size-4 accent-emerald-800"
                />{{ item.nama }}
            </label>
            <span v-if="!filtered.length">Tidak ada pilihan yang cocok.</span>
        </div>
    </fieldset>
</template>
