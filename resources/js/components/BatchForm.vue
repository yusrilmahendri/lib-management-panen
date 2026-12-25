<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
defineProps<{
    title: string;
    back: string;
    errors: Record<string, string>;
    processing: boolean;
}>();
const emit = defineEmits<{ save: [] }>();
</script>
<template>
    <main
        class="min-h-screen bg-[#f4f7f1] px-4 py-6 text-sm text-stone-800 sm:px-6"
    >
        <Head :title="title" />
        <div class="mx-auto max-w-3xl">
            <header
                class="mb-6 flex flex-wrap items-center justify-between gap-4 rounded-[1.75rem] bg-[#123d2a] p-6 text-white shadow-xl shadow-emerald-950/10"
            >
                <h1 class="text-2xl font-bold tracking-tight sm:text-3xl">
                    {{ title }}
                </h1>
                <Link
                    :href="back"
                    class="rounded-xl bg-white px-4 py-2 font-medium text-stone-700"
                    >← Kembali</Link
                >
            </header>
            <form class="batch space-y-5" @submit.prevent="emit('save')">
                <slot />
                <ul
                    v-if="Object.keys(errors).length"
                    role="alert"
                    class="rounded-xl bg-rose-50 p-4 text-rose-800"
                >
                    <li v-for="(message, key) in errors" :key="key">
                        {{ key }} — {{ message }}
                    </li>
                </ul>
                <button
                    type="submit"
                    :disabled="processing"
                    class="min-h-12 w-full rounded-xl bg-emerald-800 px-5 py-3 font-bold text-white shadow-md hover:bg-emerald-900 disabled:opacity-50"
                >
                    {{ processing ? 'Menyimpan…' : 'Simpan' }}
                </button>
            </form>
        </div>
    </main>
</template>
<style>
@reference "../../css/app.css";
.batch section {
    @apply grid min-w-0 gap-5 rounded-3xl border border-stone-200 bg-white p-5 shadow-lg shadow-stone-900/5 sm:grid-cols-2 sm:p-7;
}
.batch label {
    @apply min-w-0 font-semibold;
}
.batch :is(select, textarea, input:not([type='checkbox'])) {
    @apply mt-1 block w-full rounded-xl border border-stone-300 bg-white px-3 py-2.5 font-normal shadow-sm focus:border-emerald-700 focus:ring-4 focus:ring-emerald-100 focus:outline-none;
}
.batch button[type='button'] {
    @apply cursor-pointer rounded-lg bg-emerald-50 px-3 py-2 font-bold text-emerald-800 hover:bg-emerald-100;
}
.batch button.danger {
    @apply bg-rose-50 text-rose-700;
}
.batch h2 {
    @apply text-lg font-bold text-emerald-950;
}
.batch output {
    @apply block rounded-xl bg-emerald-50 p-4 leading-7 text-emerald-950 sm:col-span-2;
}
</style>
