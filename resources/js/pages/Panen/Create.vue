<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { computed } from 'vue';
import UpahPekerja from '@/components/UpahPekerja.vue';
import {
    duplicate,
    blank as newGroup,
    preview,
    payload,
    type Draft,
} from '@/lib/upah';
import BatchForm from '@/components/BatchForm.vue';
import PilihBanyak from '@/components/PilihBanyak.vue';
import {
    formatDate,
    kg,
    rupiah,
    type Pilihan,
    type Periode,
    type Nota,
} from '@/lib/utils';
import { index, store, update, show } from '@/routes/panen';

const props = defineProps<{
    panen?: Nota | null;
    pekerjas: Pilihan[];
    blokKebuns: Pilihan[];
    periodePanens: Periode[];
}>();
let nextId = 0;
function blank(source?: Nota | null) {
    return {
        key: nextId++,
        kelompok: [] as Draft[],
        tanggal: source?.tanggal ?? '',
        nomor: source?.nomor ?? '',
        rekap: source?.rekap ?? false,
        ids: source?.bloks.map((b) => b.id) ?? ([] as number[]),
        mode:
            source &&
            source.bloks.length > 1 &&
            source.bloks.every((b) => b.pivot.berat !== null)
                ? 'blok'
                : 'gabungan',
        rincian: Object.fromEntries(
            source?.bloks.map((b) => [b.id, Number(b.pivot.berat)]) ?? [],
        ) as Record<number, number>,
        berat: source?.berat ?? '',
        harga: source?.harga ?? '',
        aktual: source?.aktual ?? '',
        catatan: source?.catatan ?? '',
        foto: null as File | null,
    };
}
const form = useForm({
    periode_panen_id: props.panen?.periode_panen_id ?? '',
    nota: [blank(props.panen)],
});
function weight(n: ReturnType<typeof blank>) {
    return n.mode === 'gabungan'
        ? Number(n.berat)
        : n.ids.reduce((sum, id) => sum + Number(n.rincian[id] || 0), 0);
}
const total = computed(() =>
    form.nota
        .filter((n) => !n.rekap)
        .reduce(
            (sum, n) => ({
                berat: sum.berat + weight(n),
                aktual: sum.aktual + Number(n.aktual),
            }),
            { berat: 0, aktual: 0 },
        ),
);
const wages = computed(() =>
    form.nota.map((n) =>
        n.rekap
            ? []
            : n.kelompok.map((g) => preview(g, props.pekerjas, weight(n))),
    ),
);
function submit() {
    form.transform((data) => ({
        ...(props.panen ? { _method: 'put' } : {}),
        periode_panen_id: data.periode_panen_id,
        nota: data.nota.map((n) => ({
            kelompok: n.rekap ? [] : n.kelompok.map(payload),
            tanggal: n.tanggal,
            nomor: n.nomor,
            rekap: n.rekap,
            mode: n.mode,
            berat: n.mode === 'gabungan' ? n.berat : null,
            harga: n.harga,
            aktual: n.aktual,
            catatan: n.catatan,
            foto: n.foto,
            blok: n.ids.map((id) => ({
                id,
                berat: n.mode === 'blok' ? n.rincian[id] : null,
            })),
        })),
    })).post(props.panen ? update.url(props.panen.id) : store.url(), {
        queryStringArrayFormat: 'indices',
    });
}
</script>
<template>
    <BatchForm
        :title="panen ? 'Edit Data Panen' : 'Tambah Data Panen'"
        :back="index.url()"
        :errors="form.errors"
        :processing="form.processing"
        @save="submit"
    >
        <section>
            <label class="sm:col-span-2"
                >Periode panen
                <select v-model="form.periode_panen_id" required>
                    <option value="">Pilih periode</option>
                    <option
                        v-for="p in periodePanens"
                        :key="p.id"
                        :value="p.id"
                    >
                        {{ p.nama ?? formatDate(p.tanggal_mulai) }}
                    </option>
                </select>
            </label>
        </section>
        <section v-for="(n, i) in form.nota" :key="n.key">
            <div
                class="flex flex-wrap items-center justify-between gap-2 sm:col-span-2"
            >
                <h2>Nota penjualan {{ i + 1 }}</h2>
                <button
                    v-if="form.nota.length > 1"
                    type="button"
                    class="danger"
                    @click="form.nota.splice(i, 1)"
                >
                    Hapus nota
                </button>
            </div>
            <label
                >Tanggal panen atau penjualan<input
                    v-model="n.tanggal"
                    type="date"
                    required
            /></label>
            <label
                >Nomor nota (opsional)<input v-model="n.nomor" maxlength="100"
            /></label>
            <label class="sm:col-span-2"
                ><input v-model="n.rekap" type="checkbox" /> Rekap pembeli saja
                · tidak masuk produksi, pendapatan, atau upah</label
            >
            <PilihBanyak
                v-model="n.ids"
                label="Blok kebun"
                :items="blokKebuns"
            />
            <label
                >Metode pencatatan<select v-model="n.mode">
                    <option value="gabungan">Berat gabungan</option>
                    <option value="blok">Berat per blok</option>
                </select></label
            >
            <label v-if="n.mode === 'gabungan'"
                >Berat gabungan (kg)<input
                    v-model="n.berat"
                    type="number"
                    min="0.01"
                    step="0.01"
                    required
            /></label>
            <template v-else
                ><label v-for="id in n.ids" :key="id"
                    >{{ blokKebuns.find((b) => b.id === id)?.nama }} (kg)<input
                        v-model="n.rincian[id]"
                        type="number"
                        min="0.01"
                        step="0.01"
                        required /></label
            ></template>
            <label
                >Harga jual (Rp/kg)<input
                    v-model="n.harga"
                    type="number"
                    min="0"
                    step="0.01"
                    required
            /></label>
            <label
                >Nominal aktual (Rp)<input
                    v-model="n.aktual"
                    type="number"
                    min="0"
                    step="0.01"
                    placeholder="Kosong jika belum dikonfirmasi"
            /></label>
            <output
                >{{ kg(weight(n)) }} × {{ rupiah(n.harga) }} =
                <strong>{{ rupiah(weight(n) * Number(n.harga)) }}</strong><br />
                {{
                    n.aktual === ''
                        ? 'Belum dikonfirmasi'
                        : 'Selisih aktual − sistem ' +
                          rupiah(Number(n.aktual) - weight(n) * Number(n.harga))
                }}</output
            >
            <label
                >Catatan (opsional)<textarea
                    v-model="n.catatan"
                    maxlength="2000"
                />
            </label>
            <label
                >Foto nota (maks. 5 MB)<input
                    type="file"
                    accept="image/jpeg,image/png,image/webp"
                    @change="
                        n.foto =
                            ($event.target as HTMLInputElement).files?.[0] ??
                            null
                    "
                /><a
                    v-if="panen?.foto"
                    target="_blank"
                    :href="show.url(panen.id)"
                    class="underline"
                    >Lihat foto tersimpan</a
                ></label
            >
            <template v-if="!panen && !n.rekap">
                <div
                    v-for="(g, j) in n.kelompok"
                    :key="g.key"
                    class="grid gap-4 rounded-2xl border border-stone-200 p-4 sm:col-span-2 sm:grid-cols-2"
                >
                    <div
                        class="flex flex-wrap items-center gap-2 sm:col-span-2"
                    >
                        <strong class="mr-auto"
                            >Kelompok {{ j + 1 }} · Nota {{ i + 1 }}</strong
                        >
                        <button
                            type="button"
                            @click="n.kelompok.push(duplicate(g))"
                        >
                            Duplikat Kelompok
                        </button>
                        <button
                            type="button"
                            class="danger"
                            @click="n.kelompok.splice(j, 1)"
                        >
                            Hapus Kelompok
                        </button>
                    </div>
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
                    /></label>
                    <UpahPekerja
                        v-model="n.kelompok[j]"
                        linked
                        :pekerjas="pekerjas"
                        :summary="wages[i][j]"
                    />
                </div>
                <button
                    type="button"
                    class="sm:col-span-2"
                    @click="
                        n.kelompok.push({
                            ...newGroup(pekerjas),
                            tanggal: n.tanggal,
                        })
                    "
                >
                    + Tambah Kelompok Upah
                </button>
            </template>
        </section>
        <button v-if="!panen" type="button" @click="form.nota.push(blank())">
            + Tambah Nota
        </button>
        <output
            >Produksi <strong>{{ kg(total.berat) }}</strong> · Pendapatan
            terkonfirmasi <strong>{{ rupiah(total.aktual) }}</strong
            ><span v-if="wages.flat().length">
                · Upah
                <strong>{{
                    rupiah(wages.flat().reduce((sum, g) => sum + g.total, 0))
                }}</strong></span
            ></output
        >
    </BatchForm>
</template>
