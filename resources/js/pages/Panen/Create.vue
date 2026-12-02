<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import { formatDate } from '@/lib/utils';

interface BlokKebun {
    id: number;
    nama: string;
}
interface PeriodePanen {
    id: number;
    nama: string | null;
    tanggal_mulai: string;
}

defineProps<{ blokKebuns: BlokKebun[]; periodePanens: PeriodePanen[] }>();

const form = useForm({
    blok_kebun_id: '',
    periode_panen_id: '',
    berat: '',
});

function submit() {
    form.post('/panen');
}
</script>

<template>
    <Head title="Tambah Data Panen" />
    <div class="min-h-screen bg-[#f4f7f1] px-4 py-6 sm:px-6 lg:px-8">
        <div class="mx-auto max-w-2xl">
            <div
                class="mb-6 flex flex-col gap-4 rounded-[1.75rem] bg-[#123d2a] px-6 py-6 text-white shadow-xl shadow-emerald-950/10 sm:flex-row sm:items-center sm:justify-between sm:px-8"
            >
                <h1
                    class="text-2xl font-bold tracking-tight text-white sm:text-3xl"
                >
                    Tambah Data Panen
                </h1>
                <Link
                    href="/panen"
                    class="inline-flex min-h-10 items-center justify-center rounded-xl border border-stone-200 bg-white px-4 py-2 text-sm font-medium text-stone-700 shadow-sm transition hover:bg-stone-50"
                    >← Kembali</Link
                >
            </div>
            <form
                @submit.prevent="submit"
                class="space-y-6 rounded-3xl border border-stone-200/80 bg-white p-5 shadow-xl shadow-stone-900/5 sm:p-8"
            >
                <div>
                    <label class="block text-sm font-semibold text-stone-700"
                        >Blok Kebun</label
                    >
                    <select
                        v-model="form.blok_kebun_id"
                        class="mt-1 w-full rounded-xl border border-stone-300 bg-white px-3 py-2.5 shadow-sm transition focus:border-emerald-700 focus:ring-4 focus:ring-emerald-100 focus:outline-none"
                        required
                    >
                        <option value="">-- Pilih Blok --</option>
                        <option
                            v-for="blok in blokKebuns"
                            :key="blok.id"
                            :value="blok.id"
                        >
                            {{ blok.nama }}
                        </option>
                    </select>
                    <p
                        v-if="form.errors.blok_kebun_id"
                        class="mt-1 text-sm text-red-500"
                    >
                        {{ form.errors.blok_kebun_id }}
                    </p>
                </div>
                <div>
                    <label class="block text-sm font-semibold text-stone-700"
                        >Periode Panen</label
                    >
                    <select
                        v-model="form.periode_panen_id"
                        class="mt-1 w-full rounded-xl border border-stone-300 bg-white px-3 py-2.5 shadow-sm transition focus:border-emerald-700 focus:ring-4 focus:ring-emerald-100 focus:outline-none"
                        required
                    >
                        <option value="">-- Pilih Periode --</option>
                        <option
                            v-for="p in periodePanens"
                            :key="p.id"
                            :value="p.id"
                        >
                            {{ p.nama ?? formatDate(p.tanggal_mulai) }}
                        </option>
                    </select>
                    <p
                        v-if="form.errors.periode_panen_id"
                        class="mt-1 text-sm text-red-500"
                    >
                        {{ form.errors.periode_panen_id }}
                    </p>
                </div>
                <div>
                    <label class="block text-sm font-semibold text-stone-700"
                        >Berat (kg)</label
                    >
                    <input
                        v-model="form.berat"
                        type="number"
                        step="0.01"
                        min="0"
                        class="mt-1 w-full rounded-xl border border-stone-300 bg-white px-3 py-2.5 shadow-sm transition focus:border-emerald-700 focus:ring-4 focus:ring-emerald-100 focus:outline-none"
                        required
                    />
                    <p
                        v-if="form.errors.berat"
                        class="mt-1 text-sm text-red-500"
                    >
                        {{ form.errors.berat }}
                    </p>
                </div>
                <button
                    type="submit"
                    :disabled="form.processing"
                    class="min-h-12 w-full rounded-xl bg-emerald-800 px-5 py-3 text-sm font-bold text-white shadow-md transition hover:bg-emerald-900 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-700 disabled:cursor-not-allowed disabled:opacity-50"
                >
                    Simpan
                </button>
            </form>
        </div>
    </div>
</template>
