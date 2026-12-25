<script setup lang="ts">
import PilihBanyak from './PilihBanyak.vue';
import { rupiah, type Pilihan } from '@/lib/utils';
import type { Draft, preview } from '@/lib/upah';
defineProps<{
    pekerjas: Pilihan[];
    summary: ReturnType<typeof preview>;
    linked?: boolean;
}>();
const g = defineModel<Draft>({ required: true });
</script>
<template>
    <div class="grid min-w-0 gap-4 sm:col-span-2 sm:grid-cols-2">
        <label
            >Metode pembayaran<select v-model="g.metode">
                <option value="kg">Per kilogram</option>
                <option value="jam">Per jam</option>
            </select></label
        >
        <label
            >Tarif {{ g.metode === 'jam' ? 'default ' : '' }}(Rp/{{
                g.metode
            }})<input
                v-model="g.tarif"
                type="number"
                min="0"
                step="0.01"
                required
        /></label>
        <label v-if="g.metode === 'jam'"
            >Jam kerja default<input
                v-model="g.jam"
                type="number"
                min="0.01"
                step="0.01"
                max="24"
                required
        /></label>
        <label v-else-if="!linked && !g.panen_id"
            >Berat panen (kg)<input
                v-model="g.berat"
                type="number"
                min="0.01"
                step="0.01"
                required
        /></label>
        <PilihBanyak v-model="g.ids" label="Pekerja" :items="pekerjas" />
        <div class="divide-y divide-stone-200 sm:col-span-2">
            <p class="pb-2 text-stone-600">
                {{
                    g.metode === 'kg'
                        ? 'Bobot 1 untuk kerja penuh, 0,5 untuk setengah.'
                        : 'Kosongkan jam atau tarif individu untuk memakai nilai default.'
                }}
            </p>
            <div
                v-for="w in summary.workers"
                :key="w.id"
                class="grid grid-cols-2 items-center gap-3 py-3 sm:grid-cols-4"
            >
                <strong>{{ w.name }}</strong>
                <label v-if="g.metode === 'kg'" class="sm:col-span-2"
                    >Bobot<input
                        v-model="g.overrides[w.id].bobot"
                        type="number"
                        step="0.01"
                        min="0.01"
                        required
                /></label>
                <template v-else
                    ><label
                        >Jam<input
                            v-model="g.overrides[w.id].jam"
                            type="number"
                            step="0.01"
                            min="0.01"
                            max="24"
                            :placeholder="String(g.jam)"
                    /></label>
                    <label
                        >Tarif (Rp)<input
                            v-model="g.overrides[w.id].tarif"
                            type="number"
                            step="0.01"
                            min="0"
                            :placeholder="String(g.tarif)" /></label
                ></template>
                <strong class="text-emerald-800">{{ rupiah(w.amount) }}</strong>
            </div>
        </div>
        <output
            >{{ g.ids.length }} pekerja · Total kelompok
            <strong>{{ rupiah(summary.total) }}</strong></output
        >
    </div>
</template>
