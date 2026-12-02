<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import { store } from '@/actions/App/Http/Controllers/DetailUpahController';
import { formatDate } from '@/lib/utils';
import { computed, ref } from 'vue';

interface Pekerja {
    id: number;
    nama: string;
}

interface PeriodePanen {
    id: number;
    nama: string | null;
    tanggal_mulai: string;
}

const props = defineProps<{
    pekerjas: Pekerja[];
    periodePanens: PeriodePanen[];
}>();

const form = useForm({
    periode_panen_id: '',
    metode_pembayaran: 'kg' as 'kg' | 'jam',
    pekerja_ids: [] as number[],
    jumlah_kg: '',
    tarif_per_kg: '',
    jumlah_jam: '',
    tarif_per_jam: '',
});

const search = ref('');
const isWorkerMenuOpen = ref(false);
const filteredWorkers = computed(() =>
    props.pekerjas.filter((worker) =>
        worker.nama
            .toLocaleLowerCase('id-ID')
            .includes(search.value.toLocaleLowerCase('id-ID')),
    ),
);
const selectedWorkers = computed(() =>
    props.pekerjas.filter((worker) => form.pekerja_ids.includes(worker.id)),
);
const selectedWorkerNames = computed(() =>
    selectedWorkers.value.map((worker) => worker.nama).join(', '),
);
const totalUpah = computed(() => {
    const jumlah =
        Number(
            form.metode_pembayaran === 'kg' ? form.jumlah_kg : form.jumlah_jam,
        ) || 0;
    const tarif =
        Number(
            form.metode_pembayaran === 'kg'
                ? form.tarif_per_kg
                : form.tarif_per_jam,
        ) || 0;

    return jumlah * tarif * form.pekerja_ids.length;
});
const formatRupiah = (value: number) =>
    new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        maximumFractionDigits: 0,
    }).format(value);

function toggleWorker(workerId: number): void {
    form.pekerja_ids = form.pekerja_ids.includes(workerId)
        ? form.pekerja_ids.filter((id) => id !== workerId)
        : [...form.pekerja_ids, workerId];
}

function selectAllWorkers(): void {
    form.pekerja_ids = props.pekerjas.map((worker) => worker.id);
}

function clearWorkers(): void {
    form.pekerja_ids = [];
}

function submit(): void {
    form.transform((data) => ({
        ...data,
        jumlah_kg: data.metode_pembayaran === 'kg' ? data.jumlah_kg : null,
        tarif_per_kg:
            data.metode_pembayaran === 'kg' ? data.tarif_per_kg : null,
        jumlah_jam: data.metode_pembayaran === 'jam' ? data.jumlah_jam : null,
        tarif_per_jam:
            data.metode_pembayaran === 'jam' ? data.tarif_per_jam : null,
    })).post(store.url());
}
</script>

<template>
    <Head title="Tambah Detail Upah" />
    <main
        class="min-h-screen bg-gradient-to-br from-stone-50 via-emerald-50/40 to-stone-100 px-4 py-6 sm:px-6 lg:px-8"
    >
        <div class="mx-auto max-w-2xl">
            <header
                class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between"
            >
                <div>
                    <p
                        class="text-xs font-bold tracking-[0.2em] text-emerald-800/60 uppercase"
                    >
                        Pengelolaan biaya panen
                    </p>
                    <h1
                        class="mt-1 text-2xl font-bold tracking-tight text-stone-900 sm:text-3xl"
                    >
                        Tambah Detail Upah
                    </h1>
                </div>
                <Link
                    href="/detail-upah"
                    class="inline-flex min-h-10 items-center justify-center rounded-xl border border-stone-200 bg-white px-4 py-2 text-sm font-semibold text-stone-700 shadow-sm transition hover:bg-stone-50"
                    >← Kembali</Link
                >
            </header>

            <form
                @submit.prevent="submit"
                class="space-y-6 rounded-2xl border border-stone-200/80 bg-white p-5 shadow-lg shadow-stone-900/5 sm:p-7"
            >
                <section class="space-y-4">
                    <h2 class="text-sm font-bold text-stone-900">
                        Informasi pembayaran
                    </h2>
                    <div>
                        <label
                            for="periode"
                            class="block text-sm font-medium text-stone-700"
                            >Periode Panen</label
                        >
                        <select
                            id="periode"
                            v-model="form.periode_panen_id"
                            required
                            class="mt-1 w-full rounded-xl border border-stone-300 bg-white px-3 py-2.5 shadow-sm focus:border-emerald-600 focus:ring-2 focus:ring-emerald-100 focus:outline-none"
                        >
                            <option value="">Pilih periode panen</option>
                            <option
                                v-for="periode in periodePanens"
                                :key="periode.id"
                                :value="periode.id"
                            >
                                {{
                                    periode.nama ??
                                    formatDate(periode.tanggal_mulai)
                                }}
                            </option>
                        </select>
                        <p
                            v-if="form.errors.periode_panen_id"
                            class="mt-1 text-sm text-red-600"
                        >
                            {{ form.errors.periode_panen_id }}
                        </p>
                    </div>

                    <fieldset>
                        <legend
                            class="block text-sm font-medium text-stone-700"
                        >
                            Metode Pembayaran
                        </legend>
                        <div class="mt-2 grid grid-cols-2 gap-3">
                            <label
                                v-for="method in [
                                    {
                                        value: 'kg',
                                        title: 'Per Kilogram',
                                        hint: 'Berdasarkan hasil panen',
                                    },
                                    {
                                        value: 'jam',
                                        title: 'Per Jam',
                                        hint: 'Berdasarkan waktu kerja',
                                    },
                                ]"
                                :key="method.value"
                                class="flex cursor-pointer gap-3 rounded-xl border p-4 transition"
                                :class="
                                    form.metode_pembayaran === method.value
                                        ? 'border-emerald-700 bg-emerald-50 ring-1 ring-emerald-700'
                                        : 'border-stone-200 hover:border-emerald-300'
                                "
                            >
                                <input
                                    v-model="form.metode_pembayaran"
                                    type="radio"
                                    :value="method.value"
                                    class="mt-1 accent-emerald-700"
                                />
                                <span
                                    ><span
                                        class="block text-sm font-bold text-stone-900"
                                        >{{ method.title }}</span
                                    ><span
                                        class="mt-1 block text-xs text-stone-500"
                                        >{{ method.hint }}</span
                                    ></span
                                >
                            </label>
                        </div>
                        <p
                            v-if="form.errors.metode_pembayaran"
                            class="mt-1 text-sm text-red-600"
                        >
                            {{ form.errors.metode_pembayaran }}
                        </p>
                    </fieldset>
                </section>

                <section>
                    <div class="flex items-center justify-between gap-3">
                        <label class="block text-sm font-medium text-stone-700"
                            >Pilih Pekerja</label
                        >
                        <div class="flex gap-3 text-xs font-semibold">
                            <button
                                type="button"
                                class="text-emerald-800 hover:text-emerald-950"
                                @click="selectAllWorkers"
                            >
                                Pilih semua
                            </button>
                            <button
                                type="button"
                                class="text-stone-500 hover:text-stone-800"
                                @click="clearWorkers"
                            >
                                Kosongkan
                            </button>
                        </div>
                    </div>
                    <div class="relative mt-1">
                        <button
                            type="button"
                            class="flex min-h-12 w-full items-center justify-between gap-3 rounded-xl border border-stone-300 bg-white px-3 py-2.5 text-left shadow-sm focus:border-emerald-600 focus:ring-2 focus:ring-emerald-100"
                            :aria-expanded="isWorkerMenuOpen"
                            @click="isWorkerMenuOpen = !isWorkerMenuOpen"
                        >
                            <span
                                class="truncate text-sm"
                                :class="
                                    selectedWorkers.length
                                        ? 'text-stone-800'
                                        : 'text-stone-400'
                                "
                                >{{
                                    selectedWorkers.length
                                        ? `${selectedWorkers.length} pekerja dipilih`
                                        : 'Cari dan pilih pekerja'
                                }}</span
                            >
                            <span class="text-stone-400">⌄</span>
                        </button>
                        <div
                            v-if="isWorkerMenuOpen"
                            class="absolute z-10 mt-2 w-full overflow-hidden rounded-xl border border-stone-200 bg-white shadow-xl"
                        >
                            <input
                                v-model="search"
                                type="search"
                                placeholder="Cari nama pekerja..."
                                class="w-full border-0 border-b border-stone-100 px-3 py-3 text-sm focus:ring-0"
                                aria-label="Cari nama pekerja"
                            />
                            <div class="max-h-56 overflow-y-auto p-2">
                                <label
                                    v-for="worker in filteredWorkers"
                                    :key="worker.id"
                                    class="flex cursor-pointer items-center gap-3 rounded-lg px-3 py-2.5 text-sm text-stone-700 hover:bg-emerald-50"
                                >
                                    <input
                                        type="checkbox"
                                        :checked="
                                            form.pekerja_ids.includes(worker.id)
                                        "
                                        class="rounded border-stone-300 text-emerald-700 focus:ring-emerald-600"
                                        @change="toggleWorker(worker.id)"
                                    />
                                    {{ worker.nama }}
                                </label>
                                <p
                                    v-if="filteredWorkers.length === 0"
                                    class="px-3 py-5 text-center text-sm text-stone-500"
                                >
                                    Nama pekerja tidak ditemukan.
                                </p>
                            </div>
                            <div
                                class="border-t border-stone-100 px-3 py-2 text-right"
                            >
                                <button
                                    type="button"
                                    class="text-sm font-semibold text-emerald-800"
                                    @click="isWorkerMenuOpen = false"
                                >
                                    Selesai
                                </button>
                            </div>
                        </div>
                    </div>
                    <p
                        v-if="selectedWorkers.length"
                        class="mt-2 rounded-lg bg-stone-50 px-3 py-2 text-sm text-stone-600"
                    >
                        {{ selectedWorkerNames }}
                    </p>
                    <p
                        v-if="form.errors.pekerja_ids"
                        class="mt-1 text-sm text-red-600"
                    >
                        {{ form.errors.pekerja_ids }}
                    </p>
                    <p
                        v-if="form.errors['pekerja_ids.0']"
                        class="mt-1 text-sm text-red-600"
                    >
                        {{ form.errors['pekerja_ids.0'] }}
                    </p>
                </section>

                <section class="space-y-4">
                    <h2 class="text-sm font-bold text-stone-900">
                        Rincian
                        {{
                            form.metode_pembayaran === 'kg'
                                ? 'per kilogram'
                                : 'per jam'
                        }}
                    </h2>
                    <div
                        v-if="form.metode_pembayaran === 'kg'"
                        class="grid gap-4 sm:grid-cols-2"
                    >
                        <div>
                            <label
                                for="jumlah-kg"
                                class="block text-sm font-medium text-stone-700"
                                >Jumlah Hasil Panen (kg)</label
                            >
                            <input
                                id="jumlah-kg"
                                v-model="form.jumlah_kg"
                                type="number"
                                min="0"
                                step="0.01"
                                required
                                class="mt-1 w-full rounded-xl border border-stone-300 px-3 py-2.5 shadow-sm focus:border-emerald-600 focus:ring-2 focus:ring-emerald-100 focus:outline-none"
                                placeholder="Contoh: 2000"
                            />
                            <p
                                v-if="form.errors.jumlah_kg"
                                class="mt-1 text-sm text-red-600"
                            >
                                {{ form.errors.jumlah_kg }}
                            </p>
                        </div>
                        <div>
                            <label
                                for="tarif-kg"
                                class="block text-sm font-medium text-stone-700"
                                >Tarif per kg (Rp)</label
                            >
                            <input
                                id="tarif-kg"
                                v-model="form.tarif_per_kg"
                                type="number"
                                min="0"
                                step="0.01"
                                required
                                class="mt-1 w-full rounded-xl border border-stone-300 px-3 py-2.5 shadow-sm focus:border-emerald-600 focus:ring-2 focus:ring-emerald-100 focus:outline-none"
                                placeholder="Contoh: 300"
                            />
                            <p
                                v-if="form.errors.tarif_per_kg"
                                class="mt-1 text-sm text-red-600"
                            >
                                {{ form.errors.tarif_per_kg }}
                            </p>
                        </div>
                    </div>
                    <div v-else class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label
                                for="jumlah-jam"
                                class="block text-sm font-medium text-stone-700"
                                >Jumlah Jam Kerja</label
                            >
                            <input
                                id="jumlah-jam"
                                v-model="form.jumlah_jam"
                                type="number"
                                min="0"
                                step="0.01"
                                required
                                class="mt-1 w-full rounded-xl border border-stone-300 px-3 py-2.5 shadow-sm focus:border-emerald-600 focus:ring-2 focus:ring-emerald-100 focus:outline-none"
                                placeholder="Contoh: 3"
                            />
                            <p
                                v-if="form.errors.jumlah_jam"
                                class="mt-1 text-sm text-red-600"
                            >
                                {{ form.errors.jumlah_jam }}
                            </p>
                        </div>
                        <div>
                            <label
                                for="tarif-jam"
                                class="block text-sm font-medium text-stone-700"
                                >Tarif per jam (Rp)</label
                            >
                            <input
                                id="tarif-jam"
                                v-model="form.tarif_per_jam"
                                type="number"
                                min="0"
                                step="0.01"
                                required
                                class="mt-1 w-full rounded-xl border border-stone-300 px-3 py-2.5 shadow-sm focus:border-emerald-600 focus:ring-2 focus:ring-emerald-100 focus:outline-none"
                                placeholder="Contoh: 25000"
                            />
                            <p
                                v-if="form.errors.tarif_per_jam"
                                class="mt-1 text-sm text-red-600"
                            >
                                {{ form.errors.tarif_per_jam }}
                            </p>
                        </div>
                    </div>
                </section>

                <section
                    class="rounded-2xl border border-emerald-100 bg-emerald-50 p-4 sm:p-5"
                >
                    <p
                        class="text-xs font-bold tracking-wide text-emerald-900/60 uppercase"
                    >
                        Ringkasan perhitungan
                    </p>
                    <div
                        class="mt-2 flex flex-wrap items-end justify-between gap-2"
                    >
                        <span class="text-sm text-emerald-950"
                            >{{
                                form.metode_pembayaran === 'kg'
                                    ? 'Jumlah × tarif per kg'
                                    : 'Jam kerja × tarif per jam'
                            }}<span v-if="selectedWorkers.length > 1">
                                × {{ selectedWorkers.length }} pekerja</span
                            ></span
                        >
                        <strong
                            class="text-2xl font-bold tracking-tight text-emerald-950"
                            >{{ formatRupiah(totalUpah) }}</strong
                        >
                    </div>
                    <p class="mt-1 text-xs text-emerald-900/60">
                        Total estimasi untuk seluruh pekerja terpilih.
                    </p>
                </section>

                <button
                    type="submit"
                    :disabled="form.processing || pekerjas.length === 0"
                    class="inline-flex min-h-12 w-full items-center justify-center rounded-xl bg-emerald-800 px-5 py-3 text-sm font-bold text-white shadow-md transition hover:bg-emerald-900 disabled:cursor-not-allowed disabled:opacity-50"
                >
                    {{
                        form.processing ? 'Menyimpan...' : 'Simpan Detail Upah'
                    }}
                </button>
            </form>
        </div>
    </main>
</template>
