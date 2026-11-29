<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';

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
                class="space-y-5 rounded-2xl border border-stone-200/80 bg-white p-5 shadow-lg shadow-stone-900/5 sm:p-7"
            >
                <div>
                    <label class="block text-sm font-medium text-gray-700"
                        >Blok Kebun</label
                    >
                    <select
                        v-model="form.blok_kebun_id"
                        class="mt-1 w-full rounded-xl border border-stone-300 bg-white px-3 py-2.5 shadow-sm transition focus:border-emerald-500 focus:ring-2 focus:ring-orange-500 focus:outline-none"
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
                    <label class="block text-sm font-medium text-gray-700"
                        >Periode Panen</label
                    >
                    <select
                        v-model="form.periode_panen_id"
                        class="mt-1 w-full rounded-xl border border-stone-300 bg-white px-3 py-2.5 shadow-sm transition focus:border-emerald-500 focus:ring-2 focus:ring-orange-500 focus:outline-none"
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
                <div>
                    <label class="block text-sm font-medium text-gray-700"
                        >Berat (kg)</label
                    >
                    <input
                        v-model="form.berat"
                        type="number"
                        step="0.01"
                        min="0"
                        class="mt-1 w-full rounded-xl border border-stone-300 bg-white px-3 py-2.5 shadow-sm transition focus:border-emerald-500 focus:ring-2 focus:ring-orange-500 focus:outline-none"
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
                    class="w-full rounded bg-orange-600 py-2 text-white hover:bg-orange-700 disabled:opacity-50"
                >
                    Simpan
                </button>
            </form>
        </div>
    </div>
</template>
