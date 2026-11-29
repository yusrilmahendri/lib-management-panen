<script setup lang="ts">
import { Head } from '@inertiajs/vue3';

const props = defineProps<{
    pekerja: string;
    periode: string;
    tonasePanen: number;
    gaji: number;
}>();

function formatRupiah(value: number) {
    return new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        maximumFractionDigits: 0,
    }).format(value);
}

function formatTonase(value: number) {
    return `${new Intl.NumberFormat('id-ID', { maximumFractionDigits: 2 }).format(value / 1000)} ton`;
}
</script>

<template>
    <Head title="Ringkasan Panen & Gaji">
        <meta name="robots" content="noindex, nofollow" />
        <meta name="referrer" content="no-referrer" />
    </Head>
    <main class="min-h-screen bg-[#f4f7f1] px-4 py-8 sm:px-6 sm:py-14">
        <div class="mx-auto max-w-3xl">
            <header
                class="relative overflow-hidden rounded-[2rem] bg-[#123d2a] px-6 py-8 text-white shadow-xl shadow-emerald-950/10 sm:px-10 sm:py-10"
            >
                <div
                    class="absolute -top-20 -right-12 h-64 w-64 rounded-full bg-lime-300/10 blur-3xl"
                ></div>
                <div class="relative">
                    <p
                        class="text-xs font-bold tracking-[0.22em] text-lime-300 uppercase"
                    >
                        Ringkasan pribadi
                    </p>
                    <h1
                        class="mt-3 text-3xl font-bold tracking-tight sm:text-4xl"
                    >
                        Hasil panen & gaji
                    </h1>
                    <p class="mt-2 text-emerald-100/80">
                        Untuk {{ props.pekerja }}
                        <span class="mx-1 text-emerald-100/50">·</span>
                        {{ props.periode }}
                    </p>
                </div>
            </header>

            <section
                class="mt-6 grid gap-4 sm:grid-cols-2"
                aria-label="Ringkasan hasil pekerja"
            >
                <article
                    class="rounded-3xl border border-emerald-100 bg-white p-6 shadow-lg shadow-stone-900/5 sm:p-8"
                >
                    <div
                        class="flex h-12 w-12 items-center justify-center rounded-2xl bg-emerald-50 text-2xl"
                        aria-hidden="true"
                    >
                        🌴
                    </div>
                    <p class="mt-6 text-sm font-semibold text-stone-500">
                        Total tonase panen periode ini
                    </p>
                    <p
                        class="mt-2 text-3xl font-bold tracking-tight text-emerald-800 sm:text-4xl"
                    >
                        {{ formatTonase(props.tonasePanen) }}
                    </p>
                </article>
                <article
                    class="rounded-3xl border border-lime-200 bg-lime-50 p-6 shadow-lg shadow-stone-900/5 sm:p-8"
                >
                    <div
                        class="flex h-12 w-12 items-center justify-center rounded-2xl bg-white/80 text-2xl"
                        aria-hidden="true"
                    >
                        💰
                    </div>
                    <p class="mt-6 text-sm font-semibold text-stone-600">
                        Gaji Anda
                    </p>
                    <p
                        class="mt-2 text-3xl font-bold tracking-tight break-words text-emerald-950 sm:text-4xl"
                    >
                        {{ formatRupiah(props.gaji) }}
                    </p>
                </article>
            </section>

            <p class="mt-5 text-center text-xs leading-5 text-stone-400">
                Ringkasan ini hanya memuat tonase panen periode dan gaji Anda.
            </p>
        </div>
    </main>
</template>
