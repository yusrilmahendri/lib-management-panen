<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';

interface Pekerja {
    id: number;
    nama: string;
}

const props = defineProps<{ pekerja: Pekerja }>();

const form = useForm({ nama: props.pekerja.nama });

function submit() {
    form.put(`/pekerja/${props.pekerja.id}`);
}
</script>

<template>
    <Head title="Edit Pekerja" />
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
                    Edit Pekerja
                </h1>
                <Link
                    href="/pekerja"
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
                        >Nama Pekerja</label
                    >
                    <input
                        v-model="form.nama"
                        type="text"
                        class="mt-1 w-full rounded-xl border border-stone-300 bg-white px-3 py-2.5 shadow-sm transition focus:border-emerald-500 focus:ring-2 focus:ring-blue-500 focus:outline-none"
                        required
                    />
                    <p
                        v-if="form.errors.nama"
                        class="mt-1 text-sm text-red-500"
                    >
                        {{ form.errors.nama }}
                    </p>
                </div>
                <button
                    type="submit"
                    :disabled="form.processing"
                    class="w-full rounded bg-blue-600 py-2 text-white hover:bg-blue-700 disabled:opacity-50"
                >
                    Simpan Perubahan
                </button>
            </form>
        </div>
    </div>
</template>
