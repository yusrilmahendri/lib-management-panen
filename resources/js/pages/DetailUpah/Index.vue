<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { edit, destroy, create } from '@/routes/detail-upah';
import { formatDate, rupiah, kg, type Pilihan } from '@/lib/utils';
import { computed, ref } from 'vue';

interface DetailUpah {
    bobot: string | null;
    kelompok: {
        id: number;
        tugas: string | null;
        panen_id: number | null;
        panen: { nomor: string | null } | null;
        tanggal: string;
        bloks: Pilihan[];
        berat: string;
    } | null;
    id: number;
    metode_pembayaran: 'kg' | 'jam' | 'harian';
    hari_kerja: number;
    tarif_harian: string;
    jumlah_kg: string | null;
    tarif_per_kg: string | null;
    jumlah_jam: string | null;
    tarif_per_jam: string | null;
    total_upah: string;
    share_url: string;
    pekerja: { id: number; nama: string } | null;
    periode_panen: {
        id: number;
        nama: string | null;
        tanggal_mulai: string;
    } | null;
}

const search = ref('');
const page = defineProps<{
    detailUpahs: DetailUpah[];
    flash: { success?: string };
}>();
function confirmDelete() {
    return window.confirm('Hapus semua upah pekerja di kelompok ini?');
}
const period = ref(0);
const day = ref('');
const block = ref(0);
const group = ref(0);
const worker = ref(0);
const workers = computed(() =>
    Array.from(
        new Map(
            page.detailUpahs.map((d) => [d.pekerja?.id, d.pekerja]),
        ).values(),
    ).filter((p) => p !== null),
);
const periods = computed(() =>
    Array.from(
        new Map(
            page.detailUpahs.map((d) => [d.periode_panen?.id, d.periode_panen]),
        ).values(),
    ).filter((p) => p !== null),
);
const groups = computed(() =>
    Array.from(
        new Map(
            page.detailUpahs
                .filter((d) => d.kelompok)
                .map((d) => [d.kelompok!.id, d.kelompok!]),
        ).values(),
    ),
);
const blocks = computed(() =>
    Array.from(
        new Map(
            groups.value.flatMap((g) => g.bloks).map((b) => [b.id, b]),
        ).values(),
    ),
);
const filteredDetailUpahs = computed(() =>
    page.detailUpahs.filter(
        (d) =>
            (!worker.value || d.pekerja?.id === worker.value) &&
            (!period.value || d.periode_panen?.id === period.value) &&
            (!day.value || d.kelompok?.tanggal === day.value) &&
            (!block.value ||
                d.kelompok?.bloks.some((b) => b.id === block.value)) &&
            (!group.value || d.kelompok?.id === group.value) &&
            matchesSearch(
                search.value,
                d.pekerja?.nama,
                d.kelompok?.tugas,
                d.kelompok?.bloks.map((b) => b.nama).join(' '),
                d.kelompok?.tanggal,
                d.periode_panen?.nama,
                formatDate(d.periode_panen?.tanggal_mulai),
                metodeLabel(d.metode_pembayaran),
                detailLabel(d),
                d.total_upah,
            ),
    ),
);

const recap = computed(() => {
    const rows = new Map<
        number,
        { name: string; hours: number; amount: number }
    >();
    for (const d of filteredDetailUpahs.value) {
        if (!d.pekerja) continue;
        const row = rows.get(d.pekerja.id) ?? {
            name: d.pekerja.nama,
            hours: 0,
            amount: 0,
        };
        row.hours += Number(d.jumlah_jam);
        row.amount += Number(d.total_upah);
        rows.set(d.pekerja.id, row);
    }
    return Array.from(rows.values());
});
function metodeLabel(metode: DetailUpah['metode_pembayaran']): string {
    return { kg: 'Per kilogram', jam: 'Per jam', harian: 'Harian' }[metode];
}

function detailLabel(detail: DetailUpah): string {
    if (detail.metode_pembayaran === 'kg') {
        if (detail.kelompok)
            return (
                kg(detail.kelompok.berat) +
                ' bersama × ' +
                rupiah(detail.tarif_per_kg ?? 0) +
                '/kg · Bobot ' +
                Number(detail.bobot)
            );
        return `${detail.jumlah_kg ?? 0} kg × ${formatRupiah(detail.tarif_per_kg ?? '0')}/kg`;
    }

    if (detail.metode_pembayaran === 'jam') {
        return `${detail.jumlah_jam ?? 0} jam × ${formatRupiah(detail.tarif_per_jam ?? '0')}/jam`;
    }

    return `${detail.hari_kerja} hari × ${formatRupiah(detail.tarif_harian)}/hari`;
}

function matchesSearch(
    query: string,
    ...values: (string | number | null | undefined)[]
) {
    const normalizedQuery = query.trim().toLocaleLowerCase('id-ID');

    return (
        normalizedQuery === '' ||
        values.some((value) =>
            String(value ?? '')
                .toLocaleLowerCase('id-ID')
                .includes(normalizedQuery),
        )
    );
}

function formatRupiah(value: string) {
    return new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        minimumFractionDigits: 0,
    }).format(parseFloat(value));
}

const shareFeedback = ref('');

async function shareResult(detailUpah: DetailUpah) {
    const shareUrl = detailUpah.share_url;
    const shareTitle = `Hasil panen dan gaji ${detailUpah.pekerja?.nama ?? 'pekerja'}`;

    try {
        if (navigator.share) {
            await navigator.share({
                title: shareTitle,
                text: 'Ringkasan tonase panen dan gaji Anda:',
                url: shareUrl,
            });

            shareFeedback.value = 'Ringkasan berhasil dibagikan.';
        } else {
            await navigator.clipboard.writeText(shareUrl);
            shareFeedback.value = 'Link ringkasan berhasil disalin.';
        }
    } catch (error) {
        if (error instanceof DOMException && error.name === 'AbortError') {
            return;
        }

        shareFeedback.value = 'Link tidak dapat dibagikan. Coba salin ulang.';
    }

    window.setTimeout(() => {
        shareFeedback.value = '';
    }, 3500);
}
</script>

<template>
    <main class="min-h-screen bg-[#f4f7f1] px-4 py-6 sm:px-6 sm:py-10">
        <Head title="Detail Upah" />

        <div class="mx-auto max-w-6xl">
            <Link
                href="/"
                class="mb-5 inline-flex items-center gap-2 text-sm font-semibold text-emerald-800 transition hover:text-emerald-950"
                ><span aria-hidden="true">←</span> Dashboard</Link
            >
            <header
                class="relative mb-8 overflow-hidden rounded-[2rem] bg-[#123d2a] px-6 py-7 text-white shadow-xl shadow-emerald-950/10 sm:px-10 sm:py-9"
            >
                <div
                    class="absolute -top-24 -right-10 h-72 w-72 rounded-full bg-lime-300/10 blur-3xl"
                ></div>
                <div
                    class="relative flex flex-col gap-6 sm:flex-row sm:items-end sm:justify-between"
                >
                    <div>
                        <p
                            class="mb-3 text-xs font-bold tracking-[0.24em] text-lime-300 uppercase"
                        >
                            Direktori kebun
                        </p>
                        <h1
                            class="text-3xl font-bold tracking-tight sm:text-4xl"
                        >
                            Detail Upah
                        </h1>
                        <p class="mt-2 text-sm text-emerald-100/75">
                            Kelola dan temukan data dengan mudah.
                        </p>
                    </div>
                    <div class="flex items-center gap-3">
                        <div
                            class="rounded-2xl border border-white/15 bg-white/10 px-4 py-2.5 backdrop-blur"
                        >
                            <span class="block text-xl font-bold">{{
                                page.detailUpahs.length
                            }}</span
                            ><span class="text-xs text-emerald-100/75"
                                >data</span
                            >
                        </div>
                        <Link
                            :href="create()"
                            class="inline-flex min-h-12 items-center justify-center gap-2 rounded-2xl bg-lime-300 px-5 py-3 text-sm font-bold text-emerald-950 shadow-lg shadow-black/10 transition hover:bg-lime-200"
                            ><span
                                class="text-lg leading-none"
                                aria-hidden="true"
                                >+</span
                            >
                            Tambah upah</Link
                        >
                    </div>
                </div>
            </header>
            <div
                v-if="shareFeedback"
                role="status"
                class="mb-4 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-900"
            >
                {{ shareFeedback }}
            </div>
            <section class="mb-6 rounded-3xl bg-white p-5 shadow-sm">
                <h2 class="text-xl font-bold text-emerald-950">Rekap upah</h2>
                <div
                    class="my-4 grid gap-3 text-sm sm:grid-cols-2 lg:grid-cols-5 [&_input]:w-full [&_input]:rounded-xl [&_input]:border [&_input]:p-2 [&_select]:w-full [&_select]:rounded-xl [&_select]:border [&_select]:p-2"
                >
                    <label
                        >Periode<select v-model="period">
                            <option :value="0">Semua periode</option>
                            <option
                                v-for="p in periods"
                                :key="p.id"
                                :value="p.id"
                            >
                                {{ p.nama ?? formatDate(p.tanggal_mulai) }}
                            </option>
                        </select></label
                    >
                    <label
                        >Tanggal kerja<input v-model="day" type="date"
                    /></label>
                    <label
                        >Kelompok<select v-model="group">
                            <option :value="0">Semua kelompok</option>
                            <option
                                v-for="g in groups"
                                :key="g.id"
                                :value="g.id"
                            >
                                #{{ g.id }} {{ g.tugas }} ·
                                {{ formatDate(g.tanggal) }}
                            </option>
                        </select></label
                    >
                    <label
                        >Blok<select v-model="block">
                            <option :value="0">Semua blok</option>
                            <option
                                v-for="b in blocks"
                                :key="b.id"
                                :value="b.id"
                            >
                                {{ b.nama }}
                            </option>
                        </select></label
                    ><label
                        >Pekerja<select v-model="worker">
                            <option :value="0">Semua pekerja</option>
                            <option
                                v-for="w in workers"
                                :key="w.id"
                                :value="w.id"
                            >
                                {{ w.nama }}
                            </option>
                        </select></label
                    >
                </div>
                <p v-if="block" class="text-sm text-amber-800">
                    Menampilkan upah penuh kelompok yang melibatkan blok ini.
                    Jangan jumlahkan antarblok.
                </p>
                <div
                    v-for="(row, i) in recap"
                    :key="i"
                    class="grid grid-cols-3 gap-2 border-b border-stone-100 py-2 text-sm"
                >
                    <strong>{{ row.name }}</strong
                    ><span>{{ row.hours.toLocaleString('id-ID') }} jam</span
                    ><span class="text-right">{{ rupiah(row.amount) }}</span>
                </div>
                <p class="mt-3 text-right font-bold text-emerald-900">
                    Total ·
                    {{
                        recap
                            .reduce((sum, r) => sum + r.hours, 0)
                            .toLocaleString('id-ID')
                    }}
                    jam ·
                    {{ rupiah(recap.reduce((sum, r) => sum + r.amount, 0)) }}
                </p>
            </section>
            <section aria-label="Daftar Detail Upah">
                <div
                    class="mb-4 flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between"
                >
                    <div>
                        <p
                            class="text-xs font-bold tracking-[0.18em] text-emerald-800/60 uppercase"
                        >
                            Data kebun
                        </p>
                        <h2 class="mt-1 text-xl font-bold text-stone-900">
                            Daftar detail upah
                        </h2>
                    </div>
                    <span
                        class="w-fit rounded-full bg-white px-3 py-1.5 text-xs font-semibold text-stone-500 shadow-sm ring-1 ring-stone-200"
                        >{{ filteredDetailUpahs.length }} dari
                        {{ page.detailUpahs.length }} data</span
                    >
                </div>
                <label
                    class="mb-4 flex min-h-12 items-center gap-3 rounded-2xl border border-stone-200 bg-white px-4 shadow-sm transition focus-within:border-emerald-400 focus-within:ring-4 focus-within:ring-emerald-900/5"
                >
                    <svg
                        class="h-5 w-5 shrink-0 text-stone-400"
                        viewBox="0 0 24 24"
                        fill="none"
                        aria-hidden="true"
                    >
                        <circle
                            cx="11"
                            cy="11"
                            r="7"
                            stroke="currentColor"
                            stroke-width="1.8"
                        />
                        <path
                            d="m16 16 4 4"
                            stroke="currentColor"
                            stroke-width="1.8"
                            stroke-linecap="round"
                        />
                    </svg>
                    <input
                        v-model="search"
                        type="search"
                        placeholder="Cari data..."
                        class="min-w-0 flex-1 border-0 bg-transparent py-3 text-sm text-stone-800 outline-none placeholder:text-stone-400 focus:ring-0"
                        aria-label="Cari data"
                    />
                    <button
                        v-if="search"
                        type="button"
                        class="rounded-lg px-2 py-1 text-xs font-semibold text-emerald-800 hover:bg-emerald-50"
                        @click="search = ''"
                    >
                        Bersihkan
                    </button>
                </label>
                <div
                    v-if="filteredDetailUpahs.length"
                    class="overflow-hidden rounded-2xl border border-stone-200/80 bg-white shadow-lg shadow-stone-900/5"
                >
                    <div
                        v-if="page.flash?.success"
                        role="status"
                        class="mb-4 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-900"
                    >
                        {{ page.flash.success }}
                    </div>
                    <div
                        class="flex items-center justify-between border-b border-stone-100 px-5 py-4"
                    >
                        <p class="font-semibold text-stone-800">Daftar data</p>
                        <span class="text-xs font-medium text-stone-400"
                            >{{ filteredDetailUpahs.length }} baris</span
                        >
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full min-w-[980px] text-sm">
                            <thead class="bg-[#f5f8f3]">
                                <tr>
                                    <th
                                        scope="col"
                                        class="px-5 py-4 text-left text-xs font-bold tracking-wider whitespace-nowrap text-stone-500 uppercase"
                                    >
                                        #
                                    </th>
                                    <th
                                        scope="col"
                                        class="px-5 py-4 text-left text-xs font-bold tracking-wider whitespace-nowrap text-stone-500 uppercase"
                                    >
                                        Pekerja
                                    </th>
                                    <th
                                        scope="col"
                                        class="px-5 py-4 text-left text-xs font-bold tracking-wider whitespace-nowrap text-stone-500 uppercase"
                                    >
                                        Periode
                                    </th>
                                    <th
                                        scope="col"
                                        class="px-5 py-4 text-left text-xs font-bold tracking-wider whitespace-nowrap text-stone-500 uppercase"
                                    >
                                        Metode
                                    </th>
                                    <th
                                        scope="col"
                                        class="px-5 py-4 text-left text-xs font-bold tracking-wider whitespace-nowrap text-stone-500 uppercase"
                                    >
                                        Rincian
                                    </th>
                                    <th
                                        scope="col"
                                        class="px-5 py-4 text-left text-xs font-bold tracking-wider whitespace-nowrap text-stone-500 uppercase"
                                    >
                                        Total Upah
                                    </th>
                                    <th
                                        scope="col"
                                        class="px-5 py-4 text-left text-xs font-bold tracking-wider whitespace-nowrap text-stone-500 uppercase"
                                    >
                                        Aksi
                                    </th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-stone-100">
                                <tr
                                    v-for="(d, i) in filteredDetailUpahs"
                                    :key="d.id"
                                    class="transition-colors odd:bg-white even:bg-stone-50/50 hover:bg-emerald-50/60"
                                >
                                    <td class="px-5 py-4 whitespace-nowrap">
                                        <span class="text-stone-400">{{
                                            String(i + 1).padStart(2, '0')
                                        }}</span>
                                    </td>
                                    <td class="px-5 py-4 whitespace-nowrap">
                                        <span
                                            class="font-semibold text-stone-900"
                                            >{{
                                                d.pekerja?.nama ??
                                                'Pekerja tidak tersedia'
                                            }}</span
                                        >
                                    </td>
                                    <td class="px-5 py-4 whitespace-nowrap">
                                        <span class="text-stone-600">{{
                                            d.periode_panen?.nama ??
                                            formatDate(
                                                d.periode_panen?.tanggal_mulai,
                                            ) ??
                                            '—'
                                        }}</span>
                                        <div v-if="d.kelompok">
                                            {{ formatDate(d.kelompok.tanggal) }}
                                            · Kelompok #{{ d.kelompok.id }}
                                            {{ d.kelompok.tugas }}
                                            <p>
                                                {{
                                                    d.kelompok.bloks
                                                        .map((b) => b.nama)
                                                        .join(', ')
                                                }}
                                                <span
                                                    v-if="d.kelompok.panen_id"
                                                >
                                                    · Nota
                                                    {{
                                                        d.kelompok.panen
                                                            ?.nomor ??
                                                        d.kelompok.panen_id
                                                    }}</span
                                                >
                                            </p>
                                        </div>
                                    </td>
                                    <td class="px-5 py-4 whitespace-nowrap">
                                        <span class="text-stone-600">{{
                                            metodeLabel(d.metode_pembayaran)
                                        }}</span>
                                    </td>
                                    <td class="px-5 py-4 whitespace-nowrap">
                                        <span class="text-stone-600">{{
                                            detailLabel(d)
                                        }}</span>
                                    </td>
                                    <td class="px-5 py-4 whitespace-nowrap">
                                        <span
                                            class="font-bold text-indigo-700"
                                            >{{
                                                formatRupiah(d.total_upah)
                                            }}</span
                                        >
                                    </td>
                                    <td class="px-5 py-4 whitespace-nowrap">
                                        <div class="flex items-center gap-2">
                                            <Link
                                                :href="edit(d.id)"
                                                class="inline-flex min-h-9 items-center rounded-lg bg-emerald-50 px-3 py-2 text-xs font-bold text-emerald-800 transition hover:bg-emerald-100"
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
                                                        d="m16.862 4.487 2.651 2.651M7.5 20.25l4.575-.915L20.25 11.16a2.121 2.121 0 0 0-3-3L9.075 16.335 7.5 20.25Z"
                                                    /></svg
                                                ><span>{{
                                                    d.kelompok
                                                        ? 'Edit kelompok'
                                                        : 'Edit'
                                                }}</span></Link
                                            ><button
                                                type="button"
                                                class="inline-flex min-h-9 items-center rounded-lg bg-sky-50 px-3 py-2 text-xs font-bold text-sky-800 transition hover:bg-sky-100"
                                                @click="shareResult(d)"
                                            >
                                                Bagikan</button
                                            ><Link
                                                :href="destroy.url(d.id)"
                                                :on-before="
                                                    () =>
                                                        !d.kelompok ||
                                                        confirmDelete()
                                                "
                                                method="delete"
                                                as="button"
                                                class="inline-flex min-h-9 items-center rounded-lg px-3 py-2 text-xs font-bold text-rose-600 transition hover:bg-rose-50"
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
                                                ><span>{{
                                                    d.kelompok
                                                        ? 'Hapus kelompok'
                                                        : 'Hapus'
                                                }}</span></Link
                                            >
                                        </div>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <p
                        class="border-t border-stone-100 px-5 py-3 text-xs text-stone-400"
                    >
                        Geser tabel ke samping untuk melihat seluruh kolom.
                    </p>
                </div>
                <div
                    v-else-if="page.detailUpahs.length"
                    class="rounded-2xl border border-stone-200 bg-white px-6 py-12 text-center shadow-sm"
                >
                    <span
                        class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-emerald-50 text-2xl"
                        aria-hidden="true"
                        >⌕</span
                    >
                    <h2 class="mt-4 font-bold text-stone-900">
                        Data tidak ditemukan
                    </h2>
                    <p class="mt-1 text-sm text-stone-500">
                        Coba kata kunci lain atau bersihkan pencarian.
                    </p>
                    <button
                        type="button"
                        class="mt-4 text-sm font-semibold text-emerald-800 hover:text-emerald-950"
                        @click="search = ''"
                    >
                        Bersihkan pencarian
                    </button>
                </div>
                <div
                    v-else
                    class="rounded-2xl border border-dashed border-emerald-900/20 bg-white px-6 py-14 text-center shadow-sm"
                >
                    <span
                        class="mx-auto flex h-16 w-16 items-center justify-center rounded-3xl bg-emerald-50 text-3xl"
                        aria-hidden="true"
                        >🌱</span
                    >
                    <h2 class="mt-5 text-lg font-bold text-stone-900">
                        Belum ada detail upah.
                    </h2>
                    <p
                        class="mx-auto mt-2 max-w-sm text-sm leading-6 text-stone-500"
                    >
                        Tambahkan data untuk mulai mengelola aktivitas kebun.
                    </p>
                    <Link
                        :href="create()"
                        class="mt-5 inline-flex min-h-11 items-center justify-center rounded-xl bg-emerald-800 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-emerald-900"
                        >Tambah upah
                        <span class="ml-2" aria-hidden="true">→</span></Link
                    >
                </div>
            </section>
        </div>
    </main>
</template>
