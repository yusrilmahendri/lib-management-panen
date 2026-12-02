<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import { store } from '@/actions/App/Http/Controllers/PerhitunganUpahController';
import { create as createDetailUpah } from '@/routes/detail-upah';
import { formatDate } from '@/lib/utils';
import { computed } from 'vue';

interface PeriodePanenOption {
    id: number;
    nama: string | null;
    tanggal_mulai: string;
    metode_pembayaran: string;
    upah_kg: number;
    upah_harian: number;
    upah_jam: number;
    total_operasional: number;
    total_berat_kg: number;
    selisih: number;
}

const props = defineProps<{ periodePanens: PeriodePanenOption[] }>();

const form = useForm({
    periode_panen_id: '',
    metode_pembayaran: 'kg' as 'kg' | 'jam' | 'harian',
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

const selectedPaymentTotal = computed(() => {
    const periode = selectedPeriode(props.periodePanens);

    if (!periode) {
        return 0;
    }

    return form.metode_pembayaran === 'kg'
        ? periode.upah_kg
        : form.metode_pembayaran === 'jam'
          ? periode.upah_jam
          : periode.upah_harian;
});

function submit() {
    form.post(store.url());
}
</script>

<template>
    <Head title="Hitung Upah" />
    <div class="min-h-screen bg-[#f4f7f1] px-4 py-6 sm:px-6 lg:px-8">
        <div class="mx-auto max-w-2xl">
            <div
                class="mb-6 flex flex-col gap-4 rounded-[1.75rem] bg-[#123d2a] px-6 py-6 text-white shadow-xl shadow-emerald-950/10 sm:flex-row sm:items-center sm:justify-between sm:px-8"
            >
                <h1
                    class="text-2xl font-bold tracking-tight text-white sm:text-3xl"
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
                class="space-y-6 rounded-3xl border border-stone-200/80 bg-white p-5 shadow-xl shadow-stone-900/5 sm:p-8"
            >
                <div>
                    <label class="block text-sm font-semibold text-stone-700"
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
                            {{ p.nama ?? formatDate(p.tanggal_mulai) }}
                        </option>
                    </select>
                </div>

                <!-- Simulasi perbandingan -->
                <template v-if="selectedPeriode(periodePanens)">
                    <div
                        class="flex flex-col gap-3 rounded-xl border border-emerald-200 bg-emerald-50 p-4 sm:flex-row sm:items-center sm:justify-between"
                    >
                        <div>
                            <p class="font-semibold text-emerald-950">
                                Input tarif dan volume kerja di Detail Upah
                            </p>
                            <p class="mt-1 text-sm text-emerald-900/75">
                                Halaman ini hanya memilih metode untuk merekap
                                data upah yang sudah dicatat. Jika nilai masih
                                Rp 0, tambahkan detail upah terlebih dahulu.
                            </p>
                        </div>
                        <Link
                            :href="createDetailUpah.url()"
                            class="inline-flex min-h-10 shrink-0 items-center justify-center rounded-lg bg-emerald-800 px-4 py-2 text-sm font-semibold text-white transition hover:bg-emerald-900"
                            >Input Detail Upah</Link
                        >
                    </div>
                    <div
                        class="space-y-4 rounded-2xl border border-stone-200 bg-gradient-to-br from-white to-stone-50 p-4 shadow-sm sm:p-6"
                    >
                        <div>
                            <h2
                                class="text-base font-bold text-stone-900 sm:text-lg"
                            >
                                Simulasi Perbandingan
                            </h2>
                            <p class="mt-1 text-sm text-stone-500">
                                Perkiraan biaya untuk periode panen yang
                                dipilih.
                            </p>
                        </div>
                        <div
                            class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3"
                        >
                            <article
                                class="min-w-0 rounded-xl border bg-emerald-50/70 p-4 transition sm:p-5"
                                :class="
                                    form.metode_pembayaran === 'kg'
                                        ? 'border-emerald-300 ring-2 ring-emerald-100'
                                        : 'border-emerald-100'
                                "
                            >
                                <p
                                    class="text-xs font-semibold tracking-wide text-emerald-900/70 uppercase"
                                >
                                    Upah per kilogram
                                </p>
                                <p
                                    class="mt-2 text-xl font-bold tracking-tight break-words text-emerald-800 sm:text-2xl"
                                >
                                    {{
                                        formatRupiah(
                                            selectedPeriode(periodePanens)!
                                                .upah_kg,
                                        )
                                    }}
                                </p>
                                <p class="mt-1 text-xs text-stone-500">
                                    Total berat:
                                    {{
                                        selectedPeriode(
                                            periodePanens,
                                        )!.total_berat_kg.toLocaleString(
                                            'id-ID',
                                        )
                                    }}
                                    kg
                                </p>
                            </article>
                            <article
                                class="min-w-0 rounded-xl border bg-blue-50/70 p-4 transition sm:p-5"
                                :class="
                                    form.metode_pembayaran === 'harian'
                                        ? 'border-blue-300 ring-2 ring-blue-100'
                                        : 'border-blue-100'
                                "
                            >
                                <p
                                    class="text-xs font-semibold tracking-wide text-blue-900/70 uppercase"
                                >
                                    Upah harian
                                </p>
                                <p
                                    class="mt-2 text-xl font-bold tracking-tight break-words text-blue-800 sm:text-2xl"
                                >
                                    {{
                                        formatRupiah(
                                            selectedPeriode(periodePanens)!
                                                .upah_harian,
                                        )
                                    }}
                                </p>
                                <p class="mt-1 text-xs text-stone-500">
                                    Total upah pekerja harian
                                </p>
                            </article>
                            <article
                                class="min-w-0 rounded-xl border bg-amber-50/70 p-4 transition sm:p-5"
                                :class="
                                    form.metode_pembayaran === 'jam'
                                        ? 'border-amber-300 ring-2 ring-amber-100'
                                        : 'border-amber-100'
                                "
                            >
                                <p
                                    class="text-xs font-semibold tracking-wide text-amber-900/70 uppercase"
                                >
                                    Upah per jam
                                </p>
                                <p
                                    class="mt-2 text-xl font-bold tracking-tight break-words text-amber-800 sm:text-2xl"
                                >
                                    {{
                                        formatRupiah(
                                            selectedPeriode(periodePanens)!
                                                .upah_jam,
                                        )
                                    }}
                                </p>
                                <p class="mt-1 text-xs text-stone-500">
                                    Total upah berdasarkan jam kerja
                                </p>
                            </article>
                            <article
                                class="min-w-0 rounded-xl border border-yellow-200 bg-yellow-50/80 p-4 sm:p-5"
                            >
                                <p
                                    class="text-xs font-semibold tracking-wide text-yellow-900/70 uppercase"
                                >
                                    Biaya operasional
                                </p>
                                <p
                                    class="mt-2 text-xl font-bold tracking-tight break-words text-yellow-800 sm:text-2xl"
                                >
                                    {{
                                        formatRupiah(
                                            selectedPeriode(periodePanens)!
                                                .total_operasional,
                                        )
                                    }}
                                </p>
                                <p class="mt-1 text-xs text-stone-500">
                                    Total biaya operasional periode
                                </p>
                            </article>
                        </div>
                        <div
                            class="flex flex-col gap-1 rounded-xl p-4 sm:flex-row sm:items-center sm:justify-between sm:gap-4"
                            :class="
                                selectedPeriode(periodePanens)!.selisih >= 0
                                    ? 'bg-rose-50'
                                    : 'bg-emerald-50'
                            "
                        >
                            <div>
                                <p class="text-sm font-semibold text-stone-800">
                                    Selisih upah harian dan per kilogram
                                </p>
                                <p class="text-xs text-stone-500">
                                    Perbandingan ini tidak termasuk biaya
                                    operasional.
                                </p>
                            </div>
                            <p
                                class="text-lg font-bold break-words sm:text-xl"
                                :class="
                                    selectedPeriode(periodePanens)!.selisih >= 0
                                        ? 'text-rose-700'
                                        : 'text-emerald-800'
                                "
                            >
                                {{
                                    formatRupiah(
                                        selectedPeriode(periodePanens)!.selisih,
                                    )
                                }}
                                <span class="text-xs font-medium">
                                    {{
                                        selectedPeriode(periodePanens)!
                                            .selisih >= 0
                                            ? 'Harian lebih mahal'
                                            : 'Per kilogram lebih mahal'
                                    }}
                                </span>
                            </p>
                        </div>
                    </div>
                </template>

                <div>
                    <label class="block text-sm font-semibold text-stone-700"
                        >Metode Upah untuk Periode Ini</label
                    >
                    <p class="mt-1 text-sm text-stone-500">
                        Pilihan ini menentukan total upah mana yang dipakai
                        dalam rekap periode.
                    </p>
                    <select
                        v-model="form.metode_pembayaran"
                        class="mt-1 w-full rounded-xl border border-stone-300 bg-white px-3 py-2.5 shadow-sm transition focus:border-emerald-500 focus:ring-2 focus:ring-gray-400 focus:outline-none"
                        required
                    >
                        <option value="kg">Per Kilogram</option>
                        <option value="jam">Per Jam</option>
                        <option value="harian">Harian</option>
                    </select>
                </div>

                <div
                    v-if="selectedPeriode(periodePanens)"
                    class="flex items-center justify-between gap-4 rounded-xl bg-stone-50 p-4"
                >
                    <span class="text-sm font-medium text-stone-600"
                        >Total upah dengan metode terpilih</span
                    >
                    <strong class="text-xl font-bold text-emerald-900">{{
                        formatRupiah(selectedPaymentTotal)
                    }}</strong>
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
