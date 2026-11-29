<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';

interface Summary {
    totalBlokKebun: number;
    totalPekerja: number;
    totalPeriodePanen: number;
    totalPanenKg: number;
    totalDetailUpah: number;
    totalBiayaOperasional: number;
    totalUpah: number;
}

const props = defineProps<{ summary: Summary }>();

function formatRupiah(value: number) {
    return new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        minimumFractionDigits: 0,
    }).format(value);
}

function formatKg(value: number) {
    return new Intl.NumberFormat('id-ID').format(value) + ' kg';
}

const quickLinks = [
    {
        href: '/blok-kebun',
        icon: '🌿',
        title: 'Blok Kebun',
        description: 'Kelola area kebun',
        tone: 'bg-emerald-50 text-emerald-700',
    },
    {
        href: '/pekerja',
        icon: '👷',
        title: 'Pekerja',
        description: 'Data tenaga kerja',
        tone: 'bg-sky-50 text-sky-700',
    },
    {
        href: '/periode-panen',
        icon: '🗓️',
        title: 'Periode Panen',
        description: 'Atur jadwal panen',
        tone: 'bg-amber-50 text-amber-700',
    },
    {
        href: '/panen',
        icon: '🌴',
        title: 'Data Panen',
        description: 'Catat hasil panen',
        tone: 'bg-orange-50 text-orange-700',
    },
    {
        href: '/detail-upah',
        icon: '💰',
        title: 'Detail Upah',
        description: 'Upah pekerja harian',
        tone: 'bg-indigo-50 text-indigo-700',
    },
    {
        href: '/biaya-operasional',
        icon: '⛽',
        title: 'Biaya Operasional',
        description: 'Catat biaya kebun',
        tone: 'bg-rose-50 text-rose-700',
    },
];
</script>

<template>
    <Head title="Dashboard" />
    <main
        class="min-h-screen bg-gradient-to-br from-stone-50 via-emerald-50/40 to-stone-100 px-4 py-6 sm:px-6 lg:px-8"
    >
        <div class="mx-auto max-w-7xl space-y-8">
            <header
                class="relative overflow-hidden rounded-3xl bg-emerald-950 px-6 py-8 text-white shadow-xl shadow-emerald-950/15 sm:px-10 sm:py-10"
            >
                <div
                    class="absolute -top-20 -right-12 h-64 w-64 rounded-full bg-emerald-500/20 blur-3xl"
                ></div>
                <div
                    class="relative flex flex-col gap-5 sm:flex-row sm:items-end sm:justify-between"
                >
                    <div>
                        <p
                            class="mb-2 text-sm font-semibold tracking-[0.2em] text-emerald-300 uppercase"
                        >
                            Management Panen
                        </p>
                        <h1
                            class="text-3xl font-bold tracking-tight sm:text-4xl"
                        >
                            Ringkasan Management Panen
                        </h1>
                        <p
                            class="mt-2 max-w-xl text-sm leading-6 text-emerald-100/80 sm:text-base"
                        >
                            Pantau operasional, hasil panen, dan biaya kebun
                            dalam satu tempat.
                        </p>
                    </div>
                    <Link
                        href="/perhitungan-upah"
                        class="inline-flex min-h-11 items-center justify-center rounded-xl bg-white px-5 py-2.5 text-sm font-semibold text-emerald-950 shadow-sm transition hover:bg-emerald-50"
                        >Lihat perhitungan upah
                        <span class="ml-2" aria-hidden="true">→</span></Link
                    >
                </div>
            </header>

            <section
                aria-label="Ringkasan kebun"
                class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4"
            >
                <article
                    class="rounded-2xl border border-stone-200/80 bg-white p-5 shadow-lg shadow-stone-900/5"
                >
                    <p class="text-sm font-medium text-stone-500">Blok Kebun</p>
                    <p
                        class="mt-3 text-3xl font-bold tracking-tight text-emerald-700"
                    >
                        {{ props.summary.totalBlokKebun }}
                    </p>
                    <p class="mt-1 text-xs text-stone-400">area terdaftar</p>
                </article>
                <article
                    class="rounded-2xl border border-stone-200/80 bg-white p-5 shadow-lg shadow-stone-900/5"
                >
                    <p class="text-sm font-medium text-stone-500">Pekerja</p>
                    <p
                        class="mt-3 text-3xl font-bold tracking-tight text-sky-700"
                    >
                        {{ props.summary.totalPekerja }}
                    </p>
                    <p class="mt-1 text-xs text-stone-400">pekerja terdaftar</p>
                </article>
                <article
                    class="rounded-2xl border border-stone-200/80 bg-white p-5 shadow-lg shadow-stone-900/5"
                >
                    <p class="text-sm font-medium text-stone-500">
                        Periode Panen
                    </p>
                    <p
                        class="mt-3 text-3xl font-bold tracking-tight text-amber-600"
                    >
                        {{ props.summary.totalPeriodePanen }}
                    </p>
                    <p class="mt-1 text-xs text-stone-400">periode tercatat</p>
                </article>
                <article
                    class="rounded-2xl border border-stone-200/80 bg-white p-5 shadow-lg shadow-stone-900/5"
                >
                    <p class="text-sm font-medium text-stone-500">
                        Total Berat Panen
                    </p>
                    <p
                        class="mt-3 text-2xl font-bold tracking-tight text-orange-600 sm:text-3xl"
                    >
                        {{ formatKg(props.summary.totalPanenKg) }}
                    </p>
                    <p class="mt-1 text-xs text-stone-400">
                        hasil panen terdata
                    </p>
                </article>
            </section>

            <section>
                <div class="mb-4">
                    <p
                        class="text-sm font-semibold tracking-wider text-emerald-700 uppercase"
                    >
                        Keuangan
                    </p>
                    <h2
                        class="mt-1 text-xl font-bold tracking-tight text-stone-900"
                    >
                        Ringkasan biaya
                    </h2>
                </div>
                <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                    <article
                        class="rounded-2xl border border-stone-200/80 bg-white p-5 shadow-lg shadow-stone-900/5"
                    >
                        <p class="text-sm font-medium text-stone-500">
                            Total Upah Tercatat
                        </p>
                        <p
                            class="mt-3 text-xl font-bold break-words text-indigo-700 sm:text-2xl"
                        >
                            {{ formatRupiah(props.summary.totalDetailUpah) }}
                        </p>
                    </article>
                    <article
                        class="rounded-2xl border border-stone-200/80 bg-white p-5 shadow-lg shadow-stone-900/5"
                    >
                        <p class="text-sm font-medium text-stone-500">
                            Biaya Operasional
                        </p>
                        <p
                            class="mt-3 text-xl font-bold break-words text-rose-700 sm:text-2xl"
                        >
                            {{
                                formatRupiah(
                                    props.summary.totalBiayaOperasional,
                                )
                            }}
                        </p>
                    </article>
                    <article
                        class="rounded-2xl border border-emerald-200 bg-emerald-900 p-5 text-white shadow-lg shadow-emerald-950/10"
                    >
                        <p class="text-sm font-medium text-emerald-100">
                            Total Upah Aktual
                        </p>
                        <p
                            class="mt-3 text-xl font-bold break-words sm:text-2xl"
                        >
                            {{ formatRupiah(props.summary.totalUpah) }}
                        </p>
                    </article>
                </div>
            </section>

            <section>
                <div class="mb-4">
                    <p
                        class="text-sm font-semibold tracking-wider text-emerald-700 uppercase"
                    >
                        Menu utama
                    </p>
                    <h2
                        class="mt-1 text-xl font-bold tracking-tight text-stone-900"
                    >
                        Kelola data kebun
                    </h2>
                </div>
                <div
                    class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3"
                >
                    <Link
                        v-for="item in quickLinks"
                        :key="item.href"
                        :href="item.href"
                        class="group flex items-center gap-4 rounded-2xl border border-stone-200/80 bg-white p-4 shadow-sm transition hover:-translate-y-0.5 hover:border-emerald-200 hover:shadow-lg"
                    >
                        <span
                            :class="item.tone"
                            class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl text-xl"
                            >{{ item.icon }}</span
                        >
                        <span class="min-w-0"
                            ><span
                                class="block font-semibold text-stone-800 group-hover:text-emerald-800"
                                >{{ item.title }}</span
                            ><span class="mt-1 block text-sm text-stone-500">{{
                                item.description
                            }}</span></span
                        >
                        <span
                            class="ml-auto text-stone-300 transition group-hover:translate-x-1 group-hover:text-emerald-600"
                            aria-hidden="true"
                            >→</span
                        >
                    </Link>
                </div>
            </section>
        </div>
    </main>
</template>
