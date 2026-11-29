<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';

interface PeriodePanenOption {
    id: number;
    nama: string | null;
    tanggal_mulai: string;
    metode_pembayaran: string;
    upah_kg: number;
    upah_harian: number;
    total_operasional: number;
    total_berat_kg: number;
    selisih: number;
}

defineProps<{ periodePanens: PeriodePanenOption[] }>();

const form = useForm({
    periode_panen_id: '',
    metode_pembayaran: 'kg' as 'kg' | 'harian',
});

function formatRupiah(value: number) {
    return new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        minimumFractionDigits: 0,
    }).format(value);
}

function selectedPeriode(list: PeriodePanenOption[]) {
    return list.find((p) => String(p.id) === String(form.periode_panen_id));
}

function submit() {
    form.post('/perhitungan-upah');
}
</script>

<template>
    <Head title="Hitung Upah" />
    <div
        class="min-h-screen bg-gradient-to-br from-stone-50 via-emerald-50/40 to-stone-100 px-4 py-6 sm:px-6 lg:px-8"
    >
        <div class="mx-auto max-w-2xl">
            <div
                class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between"
            >
                <h1
                    class="text-2xl font-bold tracking-tight text-stone-900 sm:text-3xl"
                >
                    Perhitungan Upah
                </h1>
                <div class="flex gap-2">
                    <Link
                        href="/"
                        class="inline-flex min-h-10 items-center justify-center rounded-xl border border-stone-200 bg-white px-4 py-2 text-sm font-medium text-stone-700 shadow-sm transition hover:bg-stone-50"
                        >← Dashboard</Link
                    >
                    <Link
                        href="/perhitungan-upah"
                        class="inline-flex min-h-10 items-center justify-center rounded-xl border border-stone-200 bg-white px-4 py-2 text-sm font-medium text-stone-700 shadow-sm transition hover:bg-stone-50"
                        >Riwayat</Link
                    >
                </div>
            </div>

            <form
                @submit.prevent="submit"
                class="space-y-5 rounded-2xl border border-stone-200/80 bg-white p-5 shadow-lg shadow-stone-900/5 sm:p-7"
            >
                <div>
                    <label class="block text-sm font-medium text-gray-700"
                        >Pilih Periode Panen</label
                    >
                    <select
                        v-model="form.periode_panen_id"
                        class="mt-1 w-full rounded-xl border border-stone-300 bg-white px-3 py-2.5 shadow-sm transition focus:border-emerald-500 focus:ring-2 focus:ring-gray-400 focus:outline-none"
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
                </div>

                <!-- Simulasi perbandingan -->
                <template v-if="selectedPeriode(periodePanens)">
                    <div
                        class="space-y-2 rounded-lg border border-gray-200 bg-stone-50 p-4 text-sm"
                    >
                        <p class="font-semibold text-gray-700">
                            Simulasi Perbandingan
                        </p>
                        <div class="grid grid-cols-2 gap-3">
                            <div
                                class="inline-flex min-h-10 items-center justify-center rounded-xl bg-green-50 p-3"
                            >
                                <p class="text-xs text-gray-500">
                                    Metode per Kg
                                </p>
                                <p class="text-lg font-bold text-green-700">
                                    {{
                                        formatRupiah(
                                            selectedPeriode(periodePanens)!
                                                .upah_kg,
                                        )
                                    }}
                                </p>
                                <p class="text-xs text-gray-400">
                                    Total:
                                    {{
                                        selectedPeriode(
                                            periodePanens,
                                        )!.total_berat_kg.toLocaleString(
                                            'id-ID',
                                        )
                                    }}
                                    kg
                                </p>
                            </div>
                            <div
                                class="inline-flex min-h-10 items-center justify-center rounded-xl bg-blue-50 p-3"
                            >
                                <p class="text-xs text-gray-500">
                                    Metode Harian
                                </p>
                                <p class="text-lg font-bold text-blue-700">
                                    {{
                                        formatRupiah(
                                            selectedPeriode(periodePanens)!
                                                .upah_harian,
                                        )
                                    }}
                                </p>
                            </div>
                        </div>
                        <div
                            class="inline-flex min-h-10 items-center justify-center rounded-xl bg-yellow-50 p-3"
                        >
                            <p class="text-xs text-gray-500">
                                Biaya Operasional
                            </p>
                            <p class="font-semibold text-yellow-700">
                                {{
                                    formatRupiah(
                                        selectedPeriode(periodePanens)!
                                            .total_operasional,
                                    )
                                }}
                            </p>
                        </div>
                        <div
                            class="rounded p-3"
                            :class="
                                selectedPeriode(periodePanens)!.selisih >= 0
                                    ? 'bg-red-50'
                                    : 'bg-green-50'
                            "
                        >
                            <p class="text-xs text-gray-500">
                                Selisih (Harian − Kg)
                            </p>
                            <p
                                class="font-bold"
                                :class="
                                    selectedPeriode(periodePanens)!.selisih >= 0
                                        ? 'text-red-600'
                                        : 'text-green-600'
                                "
                            >
                                {{
                                    formatRupiah(
                                        selectedPeriode(periodePanens)!.selisih,
                                    )
                                }}
                                <span class="text-xs font-normal">{{
                                    selectedPeriode(periodePanens)!.selisih >= 0
                                        ? '(Harian lebih mahal)'
                                        : '(Kg lebih mahal)'
                                }}</span>
                            </p>
                        </div>
                    </div>
                </template>

                <div>
                    <label class="block text-sm font-medium text-gray-700"
                        >Metode Pembayaran Aktual</label
                    >
                    <select
                        v-model="form.metode_pembayaran"
                        class="mt-1 w-full rounded-xl border border-stone-300 bg-white px-3 py-2.5 shadow-sm transition focus:border-emerald-500 focus:ring-2 focus:ring-gray-400 focus:outline-none"
                        required
                    >
                        <option value="kg">Per Kilogram</option>
                        <option value="harian">Harian</option>
                    </select>
                </div>

                <button
                    type="submit"
                    :disabled="form.processing"
                    class="w-full rounded bg-gray-800 py-2 text-white hover:bg-gray-900 disabled:opacity-50"
                >
                    Simpan Perhitungan
                </button>
            </form>
        </div>
    </div>
</template>
