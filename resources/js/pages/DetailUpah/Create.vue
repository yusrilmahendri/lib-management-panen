<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import { computed } from 'vue';

interface Pekerja {
    id: number;
    nama: string;
}
interface PeriodePanen {
    id: number;
    nama: string | null;
    tanggal_mulai: string;
    tarif_harian: string | null;
}

const props = defineProps<{
    pekerjas: Pekerja[];
    periodePanens: PeriodePanen[];
}>();

const form = useForm({
    pekerja_id: '',
    periode_panen_id: '',
    hari_kerja: '',
    tarif_harian: '',
});

// Auto-fill tarif_harian when period changes
const selectedPeriod = computed(() =>
    props.periodePanens.find(
        (p) => String(p.id) === String(form.periode_panen_id),
    ),
);

function onPeriodeChange() {
    if (selectedPeriod.value?.tarif_harian) {
        form.tarif_harian = selectedPeriod.value.tarif_harian;
    }
}

const totalUpah = computed(() => {
    const hari = parseFloat(form.hari_kerja) || 0;
    const tarif = parseFloat(form.tarif_harian) || 0;
    return hari * tarif;
});

function submit() {
    form.post('/detail-upah');
}
</script>

<template>
    <Head title="Tambah Detail Upah" />
    <div
        class="min-h-screen bg-gradient-to-br from-stone-50 via-emerald-50/40 to-stone-100 px-4 py-6 sm:px-6 lg:px-8"
    >
        <div class="mx-auto max-w-xl">
            <div
                class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between"
            >
                <h1
                    class="text-2xl font-bold tracking-tight text-stone-900 sm:text-3xl"
                >
                    Tambah Detail Upah
                </h1>
                <Link
                    href="/detail-upah"
                    class="inline-flex min-h-10 items-center justify-center rounded-xl border border-stone-200 bg-white px-4 py-2 text-sm font-medium text-stone-700 shadow-sm transition hover:bg-stone-50"
                    >← Kembali</Link
                >
            </div>
            <form
                @submit.prevent="submit"
                class="space-y-5 rounded-2xl border border-stone-200/80 bg-white p-5 shadow-lg shadow-stone-900/5 sm:p-7"
            >
                <div>
                    <label class="block text-sm font-medium text-gray-700"
                        >Pekerja</label
                    >
                    <select
                        v-model="form.pekerja_id"
                        class="mt-1 w-full rounded-xl border border-stone-300 bg-white px-3 py-2.5 shadow-sm transition focus:border-emerald-500 focus:ring-2 focus:ring-indigo-500 focus:outline-none"
                        required
                    >
                        <option value="">-- Pilih Pekerja --</option>
                        <option v-for="p in pekerjas" :key="p.id" :value="p.id">
                            {{ p.nama }}
                        </option>
                    </select>
                    <p
                        v-if="form.errors.pekerja_id"
                        class="mt-1 text-sm text-red-500"
                    >
                        {{ form.errors.pekerja_id }}
                    </p>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700"
                        >Periode Panen</label
                    >
                    <select
                        v-model="form.periode_panen_id"
                        @change="onPeriodeChange"
                        class="mt-1 w-full rounded-xl border border-stone-300 bg-white px-3 py-2.5 shadow-sm transition focus:border-emerald-500 focus:ring-2 focus:ring-indigo-500 focus:outline-none"
                        required
                    >
                        <option value="">-- Pilih Periode --</option>
                        <option
                            v-for="p in periodePanens"
                            :key="p.id"
                            :value="p.id"
                        >
                            {{ p.nama ?? p.tanggal_mulai }}
                        </option>
                    </select>
                    <p
                        v-if="form.errors.periode_panen_id"
                        class="mt-1 text-sm text-red-500"
                    >
                        {{ form.errors.periode_panen_id }}
                    </p>
                </div>
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700"
                            >Hari Kerja</label
                        >
                        <input
                            v-model="form.hari_kerja"
                            type="number"
                            min="1"
                            class="mt-1 w-full rounded-xl border border-stone-300 bg-white px-3 py-2.5 shadow-sm transition focus:border-emerald-500 focus:ring-2 focus:ring-indigo-500 focus:outline-none"
                            required
                        />
                        <p
                            v-if="form.errors.hari_kerja"
                            class="mt-1 text-sm text-red-500"
                        >
                            {{ form.errors.hari_kerja }}
                        </p>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700"
                            >Tarif Harian (Rp)</label
                        >
                        <input
                            v-model="form.tarif_harian"
                            type="number"
                            step="0.01"
                            min="0"
                            class="mt-1 w-full rounded-xl border border-stone-300 bg-white px-3 py-2.5 shadow-sm transition focus:border-emerald-500 focus:ring-2 focus:ring-indigo-500 focus:outline-none"
                            required
                        />
                        <p
                            v-if="form.errors.tarif_harian"
                            class="mt-1 text-sm text-red-500"
                        >
                            {{ form.errors.tarif_harian }}
                        </p>
                    </div>
                </div>
                <div
                    class="inline-flex min-h-10 items-center justify-center rounded-xl bg-indigo-50 p-3 text-sm text-indigo-700"
                >
                    Total Upah:
                    <span class="font-bold">{{
                        new Intl.NumberFormat('id-ID', {
                            style: 'currency',
                            currency: 'IDR',
                            minimumFractionDigits: 0,
                        }).format(totalUpah)
                    }}</span>
                </div>
                <button
                    type="submit"
                    :disabled="form.processing"
                    class="w-full rounded bg-indigo-600 py-2 text-white hover:bg-indigo-700 disabled:opacity-50"
                >
                    Simpan
                </button>
            </form>
        </div>
    </div>
</template>
