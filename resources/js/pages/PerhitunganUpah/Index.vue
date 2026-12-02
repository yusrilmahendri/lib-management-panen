<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { formatDate } from '@/lib/utils';

interface PerhitunganUpah {
    id: number;
    metode_pembayaran: 'kg' | 'jam' | 'harian';
    total_kg: string | null;
    total_harian: string | null;
    total_jam: string | null;
    total_operasional: string | null;
    total_biaya: string | null;
    selisih: string | null;
    periode_panen: {
        id: number;
        nama: string | null;
        tanggal_mulai: string;
    } | null;
}

defineProps<{ perhitungans: PerhitunganUpah[] }>();

function formatRupiah(value: string | null) {
    if (!value) return '-';
    return new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        minimumFractionDigits: 0,
    }).format(parseFloat(value));
}
</script>

<template>
    <Head title="Riwayat Perhitungan Upah" />
    <div
        class="min-h-screen bg-gradient-to-br from-stone-50 via-emerald-50/40 to-stone-100 px-4 py-6 sm:px-6 lg:px-8"
    >
        <div class="mx-auto max-w-6xl">
            <div
                class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between"
            >
                <h1
                    class="text-2xl font-bold tracking-tight text-stone-900 sm:text-3xl"
                >
                    Riwayat Perhitungan Upah
                </h1>
                <div class="flex gap-2">
                    <Link
                        href="/"
                        class="inline-flex min-h-10 items-center justify-center rounded-xl border border-stone-200 bg-white px-4 py-2 text-sm font-medium text-stone-700 shadow-sm transition hover:bg-stone-50"
                        >← Dashboard</Link
                    >
                    <Link
                        href="/perhitungan-upah/create"
                        class="inline-flex min-h-10 items-center justify-center rounded-xl bg-gray-800 px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-gray-900"
                        >+ Hitung Baru</Link
                    >
                </div>
            </div>
            <div class="space-y-4">
                <div
                    v-for="p in perhitungans"
                    :key="p.id"
                    class="rounded-2xl border border-stone-200/80 bg-white p-5 shadow-lg shadow-stone-900/5"
                >
                    <div class="mb-3 flex items-center justify-between">
                        <h2 class="font-semibold text-gray-800">
                            {{
                                p.periode_panen?.nama ??
                                formatDate(p.periode_panen?.tanggal_mulai) ??
                                '-'
                            }}
                        </h2>
                        <div class="flex items-center gap-3">
                            <span
                                :class="
                                    p.metode_pembayaran === 'kg'
                                        ? 'bg-green-100 text-green-700'
                                        : p.metode_pembayaran === 'jam'
                                          ? 'bg-amber-100 text-amber-800'
                                          : 'bg-blue-100 text-blue-700'
                                "
                                class="rounded-full px-3 py-0.5 text-xs font-semibold"
                            >
                                Metode:
                                {{
                                    p.metode_pembayaran === 'kg'
                                        ? 'Per Kg'
                                        : p.metode_pembayaran === 'jam'
                                          ? 'Per Jam'
                                          : 'Harian'
                                }}
                            </span>
                            <Link
                                :href="`/perhitungan-upah/${p.id}`"
                                method="delete"
                                as="button"
                                class="inline-flex items-center rounded-lg px-2 py-1 text-xs font-semibold text-rose-600 transition hover:bg-rose-50 hover:text-rose-800"
                                ><svg
                                    class="mr-1.5 h-3.5 w-3.5 shrink-0"
                                    viewBox="0 0 24 24"
                                    fill="none"
                                    stroke="currentColor"
                                    stroke-width="1.8"
                                    aria-hidden="true"
                                >
                                    <path
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        d="M6 7h12m-10 0 .6 12h6.8L16 7M9 7V4.5h6V7m-4 3v5m2-5v5"
                                    /></svg
                                ><span>Hapus</span></Link
                            >
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-3 text-sm lg:grid-cols-4">
                        <div
                            class="inline-flex min-h-10 items-center justify-center rounded-xl bg-green-50 p-3"
                        >
                            <p class="text-xs text-gray-500">Upah per Kg</p>
                            <p class="font-bold text-green-700">
                                {{ formatRupiah(p.total_kg) }}
                            </p>
                        </div>
                        <div
                            class="inline-flex min-h-10 items-center justify-center rounded-xl bg-blue-50 p-3"
                        >
                            <p class="text-xs text-gray-500">Upah Harian</p>
                            <p class="font-bold text-blue-700">
                                {{ formatRupiah(p.total_harian) }}
                            </p>
                        </div>
                        <div
                            class="inline-flex min-h-10 items-center justify-center rounded-xl bg-amber-50 p-3"
                        >
                            <p class="text-xs text-gray-500">Upah Per Jam</p>
                            <p class="font-bold text-amber-800">
                                {{ formatRupiah(p.total_jam) }}
                            </p>
                        </div>
                        <div
                            class="inline-flex min-h-10 items-center justify-center rounded-xl bg-yellow-50 p-3"
                        >
                            <p class="text-xs text-gray-500">
                                Biaya Operasional
                            </p>
                            <p class="font-bold text-yellow-700">
                                {{ formatRupiah(p.total_operasional) }}
                            </p>
                        </div>
                        <div
                            class="inline-flex min-h-10 items-center justify-center rounded-xl bg-stone-50 p-3"
                        >
                            <p class="text-xs text-gray-500">
                                Total Biaya Aktual
                            </p>
                            <p class="font-bold text-gray-800">
                                {{ formatRupiah(p.total_biaya) }}
                            </p>
                        </div>
                    </div>
                    <div
                        class="mt-3 rounded p-3 text-sm"
                        :class="
                            parseFloat(p.selisih ?? '0') >= 0
                                ? 'bg-red-50'
                                : 'bg-green-50'
                        "
                    >
                        <span class="text-gray-500"
                            >Selisih (Harian − Kg):
                        </span>
                        <span
                            class="font-bold"
                            :class="
                                parseFloat(p.selisih ?? '0') >= 0
                                    ? 'text-red-600'
                                    : 'text-green-600'
                            "
                        >
                            {{ formatRupiah(p.selisih) }}
                        </span>
                        <span class="ml-1 text-xs text-gray-400">{{
                            parseFloat(p.selisih ?? '0') >= 0
                                ? '→ Metode harian lebih mahal'
                                : '→ Metode kg lebih mahal'
                        }}</span>
                    </div>
                </div>
                <div
                    v-if="perhitungans.length === 0"
                    class="rounded-lg bg-white p-8 text-center text-gray-400 shadow"
                >
                    Belum ada perhitungan upah.
                    <Link
                        href="/perhitungan-upah/create"
                        class="text-blue-500 hover:underline"
                        >Hitung sekarang →</Link
                    >
                </div>
            </div>
        </div>
    </div>
</template>
