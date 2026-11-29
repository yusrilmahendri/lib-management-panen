<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';

interface PeriodePanen {
    id: number;
    nama: string | null;
    tanggal_mulai: string;
    tanggal_selesai: string | null;
    metode_pembayaran: 'kg' | 'harian';
    tarif_kg: string | null;
    tarif_harian: string | null;
}

const props = defineProps<{ periodePanen: PeriodePanen }>();

const form = useForm({
    nama: props.periodePanen.nama ?? '',
    tanggal_mulai: props.periodePanen.tanggal_mulai,
    tanggal_selesai: props.periodePanen.tanggal_selesai ?? '',
    metode_pembayaran: props.periodePanen.metode_pembayaran,
    tarif_kg: props.periodePanen.tarif_kg ?? '',
    tarif_harian: props.periodePanen.tarif_harian ?? '',
});

function submit() {
    form.put(`/periode-panen/${props.periodePanen.id}`);
}
</script>

<template>
    <Head title="Edit Periode Panen" />
    <div class="min-h-screen bg-[#f4f7f1] px-4 py-6 sm:px-6 lg:px-8">
        <div class="mx-auto max-w-2xl">
            <div
                class="mb-6 flex flex-col gap-4 rounded-[1.75rem] bg-[#123d2a] px-6 py-6 text-white shadow-xl shadow-emerald-950/10 sm:flex-row sm:items-center sm:justify-between sm:px-8"
            >
                <h1
                    class="text-2xl font-bold tracking-tight text-white sm:text-3xl"
                >
                    Edit Periode Panen
                </h1>
                <Link
                    href="/periode-panen"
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
                        >Nama Periode</label
                    >
                    <input
                        v-model="form.nama"
                        type="text"
                        class="mt-1 w-full rounded-xl border border-stone-300 bg-white px-3 py-2.5 shadow-sm transition focus:border-emerald-700 focus:ring-4 focus:ring-emerald-100 focus:outline-none"
                    />
                </div>
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label
                            class="block text-sm font-semibold text-stone-700"
                            >Tanggal Mulai</label
                        >
                        <input
                            v-model="form.tanggal_mulai"
                            type="date"
                            class="mt-1 w-full rounded-xl border border-stone-300 bg-white px-3 py-2.5 shadow-sm transition focus:border-emerald-700 focus:ring-4 focus:ring-emerald-100 focus:outline-none"
                            required
                        />
                    </div>
                    <div>
                        <label
                            class="block text-sm font-semibold text-stone-700"
                            >Tanggal Selesai</label
                        >
                        <input
                            v-model="form.tanggal_selesai"
                            type="date"
                            class="mt-1 w-full rounded-xl border border-stone-300 bg-white px-3 py-2.5 shadow-sm transition focus:border-emerald-700 focus:ring-4 focus:ring-emerald-100 focus:outline-none"
                        />
                    </div>
                </div>
                <div>
                    <label class="block text-sm font-semibold text-stone-700"
                        >Metode Pembayaran Aktual</label
                    >
                    <select
                        v-model="form.metode_pembayaran"
                        class="mt-1 w-full rounded-xl border border-stone-300 bg-white px-3 py-2.5 shadow-sm transition focus:border-emerald-700 focus:ring-4 focus:ring-emerald-100 focus:outline-none"
                    >
                        <option value="kg">Per Kilogram</option>
                        <option value="harian">Harian</option>
                    </select>
                </div>
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label
                            class="block text-sm font-semibold text-stone-700"
                            >Tarif per Kg (Rp)</label
                        >
                        <input
                            v-model="form.tarif_kg"
                            type="number"
                            step="0.01"
                            class="mt-1 w-full rounded-xl border border-stone-300 bg-white px-3 py-2.5 shadow-sm transition focus:border-emerald-700 focus:ring-4 focus:ring-emerald-100 focus:outline-none"
                        />
                    </div>
                    <div>
                        <label
                            class="block text-sm font-semibold text-stone-700"
                            >Tarif Harian (Rp)</label
                        >
                        <input
                            v-model="form.tarif_harian"
                            type="number"
                            step="0.01"
                            class="mt-1 w-full rounded-xl border border-stone-300 bg-white px-3 py-2.5 shadow-sm transition focus:border-emerald-700 focus:ring-4 focus:ring-emerald-100 focus:outline-none"
                        />
                    </div>
                </div>
                <button
                    type="submit"
                    :disabled="form.processing"
                    class="min-h-12 w-full rounded-xl bg-emerald-800 px-5 py-3 text-sm font-bold text-white shadow-md transition hover:bg-emerald-900 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-700 disabled:cursor-not-allowed disabled:opacity-50"
                >
                    Simpan Perubahan
                </button>
            </form>
        </div>
    </div>
</template>
