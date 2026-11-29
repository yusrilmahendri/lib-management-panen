<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';

interface BlokKebun {
    id: number;
    nama: string;
    lokasi: string | null;
}

const props = defineProps<{ blokKebun: BlokKebun }>();

const form = useForm({
    nama: props.blokKebun.nama,
    lokasi: props.blokKebun.lokasi ?? '',
});

function submit() {
    form.put(`/blok-kebun/${props.blokKebun.id}`);
}
</script>

<template>
    <Head title="Edit Blok Kebun" />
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
                    Edit Blok Kebun
                </h1>
                <Link
                    href="/blok-kebun"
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
                        >Nama Blok</label
                    >
                    <input
                        v-model="form.nama"
                        type="text"
                        class="mt-1 w-full rounded-xl border border-stone-300 bg-white px-3 py-2.5 shadow-sm transition focus:border-emerald-500 focus:ring-2 focus:ring-green-500 focus:outline-none"
                        required
                    />
                    <p
                        v-if="form.errors.nama"
                        class="mt-1 text-sm text-red-500"
                    >
                        {{ form.errors.nama }}
                    </p>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700"
                        >Lokasi
                        <span class="text-gray-400">(opsional)</span></label
                    >
                    <input
                        v-model="form.lokasi"
                        type="text"
                        class="mt-1 w-full rounded-xl border border-stone-300 bg-white px-3 py-2.5 shadow-sm transition focus:border-emerald-500 focus:ring-2 focus:ring-green-500 focus:outline-none"
                    />
                </div>
                <button
                    type="submit"
                    :disabled="form.processing"
                    class="w-full rounded bg-green-600 py-2 text-white hover:bg-green-700 disabled:opacity-50"
                >
                    Simpan Perubahan
                </button>
            </form>
        </div>
    </div>
</template>
