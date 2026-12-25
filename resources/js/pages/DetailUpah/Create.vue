<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import UpahPekerja from '@/components/UpahPekerja.vue';
import {
    duplicate,
    blank,
    preview,
    payload,
    type Detail,
    type Draft,
} from '@/lib/upah';
import { computed } from 'vue';
import BatchForm from '@/components/BatchForm.vue';
import PilihBanyak from '@/components/PilihBanyak.vue';
import {
    formatDate,
    kg,
    rupiah,
    type Pilihan,
    type Periode,
} from '@/lib/utils';
import { index, store, update } from '@/routes/detail-upah';

type Nota = {
    id: number;
    periode_panen_id: number;
    tanggal: string | null;
    nomor: string | null;
    berat: string;
    bloks: Pilihan[];
};
const props = defineProps<{
    detail?: Detail | null;
    pekerjas: Pilihan[];
    periodePanens: Periode[];
    blokKebuns: Pilihan[];
    panens: Nota[];
}>();
const old = props.detail;
const legacy = old && !old.kelompok;
const quantity =
    old?.metode_pembayaran === 'kg'
        ? 'jumlah_kg'
        : old?.metode_pembayaran === 'jam'
          ? 'jumlah_jam'
          : 'hari_kerja';
const rate =
    old?.metode_pembayaran === 'kg'
        ? 'tarif_per_kg'
        : old?.metode_pembayaran === 'jam'
          ? 'tarif_per_jam'
          : 'tarif_harian';
const form = useForm({
    kelompok: [blank(props.pekerjas, old?.kelompok)],
    quantity: old?.[quantity] ?? '',
    rate: old?.[rate] ?? '',
});
function note(g: Draft) {
    return props.panens.find((n) => n.id === g.panen_id);
}
function selectNote(g: Draft) {
    g.blok = note(g)?.bloks.map((b) => b.id) ?? [];
    g.berat = '';
}
const summaries = computed(() =>
    form.kelompok.map((g) =>
        preview(g, props.pekerjas, Number(note(g)?.berat ?? g.berat)),
    ),
);
function submit() {
    form.transform((data) =>
        legacy
            ? { [quantity]: data.quantity, [rate]: data.rate }
            : { kelompok: data.kelompok.map(payload) },
    );
    if (old) form.put(update.url(old.id));
    else form.post(store.url());
}
</script>
<template>
    <BatchForm
        :title="old ? 'Edit Detail Upah' : 'Tambah Detail Upah'"
        :back="index.url()"
        :errors="form.errors"
        :processing="form.processing"
        @save="submit"
    >
        <section v-if="legacy">
            <h2 class="sm:col-span-2">
                {{ pekerjas.find((p) => p.id === old?.pekerja_id)?.nama }} ·
                data lama
            </h2>
            <label
                >Jumlah
                {{ quantity === 'hari_kerja' ? 'hari' : old?.metode_pembayaran
                }}<input
                    v-model="form.quantity"
                    type="number"
                    min="0"
                    :step="quantity === 'hari_kerja' ? 1 : 0.01"
                    required
            /></label>
            <label
                >Tarif (Rp)<input
                    v-model="form.rate"
                    type="number"
                    min="0"
                    step="0.01"
                    required
            /></label>
            <output
                >Total
                {{ rupiah(Number(form.quantity) * Number(form.rate)) }}</output
            >
        </section>
        <template v-else>
            <section v-for="(g, i) in form.kelompok" :key="g.key">
                <div class="flex flex-wrap items-center gap-2 sm:col-span-2">
                    <h2 class="mr-auto">Kelompok upah {{ i + 1 }}</h2>
                    <button
                        v-if="!old"
                        type="button"
                        @click="form.kelompok.push(duplicate(g))"
                    >
                        Duplikat Kelompok
                    </button>
                    <button
                        v-if="form.kelompok.length > 1"
                        type="button"
                        class="danger"
                        @click="form.kelompok.splice(i, 1)"
                    >
                        Hapus Kelompok
                    </button>
                </div>
                <label
                    >Periode panen<select
                        v-model="g.periode_panen_id"
                        required
                        @change="
                            g.panen_id = '';
                            selectNote(g);
                        "
                    >
                        <option value="">Pilih periode</option>
                        <option
                            v-for="p in periodePanens"
                            :key="p.id"
                            :value="p.id"
                        >
                            {{ p.nama ?? formatDate(p.tanggal_mulai) }}
                        </option>
                    </select></label
                >
                <label
                    >Tanggal kerja<input
                        v-model="g.tanggal"
                        type="date"
                        required
                /></label>
                <label
                    >Pekerjaan (opsional)<input
                        v-model="g.tugas"
                        maxlength="100"
                        placeholder="Misalnya muat buah"
                /></label>
                <label
                    >Referensi nota<select
                        v-model="g.panen_id"
                        @change="selectNote(g)"
                    >
                        <option value="">Tanpa nota</option>
                        <option
                            v-for="n in panens.filter(
                                (n) =>
                                    n.periode_panen_id === g.periode_panen_id,
                            )"
                            :key="n.id"
                            :value="n.id"
                        >
                            {{ n.nomor ?? '#' + n.id }} ·
                            {{ formatDate(n.tanggal) }} · {{ kg(n.berat) }}
                        </option>
                    </select></label
                >
                <output v-if="g.panen_id"
                    >Blok nota ·
                    {{
                        note(g)
                            ?.bloks.map((b) => b.nama)
                            .join(', ')
                    }}
                    · {{ kg(summaries[i].weight) }}</output
                >
                <PilihBanyak
                    v-else
                    v-model="g.blok"
                    label="Blok kebun"
                    :items="blokKebuns"
                />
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
                <label v-else-if="!g.panen_id"
                    >Berat panen (kg)<input
                        v-model="g.berat"
                        type="number"
                        min="0.01"
                        step="0.01"
                        required
                /></label>
                <PilihBanyak
                    v-model="g.ids"
                    label="Pekerja"
                    :items="pekerjas"
                />
                <div class="divide-y divide-stone-200 sm:col-span-2">
                    <p class="pb-2 text-stone-600">
                        {{
                            g.metode === 'kg'
                                ? 'Bobot 1 untuk kerja penuh, 0,5 untuk setengah.'
                                : 'Kosongkan jam atau tarif individu untuk memakai nilai default.'
                        }}
                    </p>
                    <div
                        v-for="w in summaries[i].workers"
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
                        <strong class="text-emerald-800">{{
                            rupiah(w.amount)
                        }}</strong>
                    </div>
                </div>
                <output
                    >{{ g.ids.length }} pekerja · Total kelompok
                    <strong>{{ rupiah(summaries[i].total) }}</strong></output
                >
            </section>
            <button
                v-if="!old"
                type="button"
                @click="form.kelompok.push(blank(pekerjas))"
            >
                + Tambah Kelompok Upah
            </button>
            <output
                >Total seluruh upah
                <strong>{{
                    rupiah(summaries.reduce((sum, s) => sum + s.total, 0))
                }}</strong></output
            >
        </template>
    </BatchForm>
</template>
