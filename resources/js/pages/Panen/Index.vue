<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { create, edit, destroy, show } from '@/routes/panen';
import { formatDate, type Nota, kg, rupiah } from '@/lib/utils';
import { computed, ref } from 'vue';

interface Panen extends Nota {
    sistem: number | null;
    selisih: number | null;
    alokasi: Record<number, { pendapatan: number | null }>;
    periode_panen: {
        id: number;
        nama: string | null;
        tanggal_mulai: string;
    } | null;
}

const props = defineProps<{ panens: Panen[] }>();
const search = ref('');
const filteredPanens = computed(() =>
    props.panens.filter((p) =>
        matchesSearch(
            search.value,
            p.bloks.map((b) => b.nama).join(' '),
            p.nomor,
            p.tanggal,
            p.catatan,
            p.periode_panen?.nama,
            formatDate(p.periode_panen?.tanggal_mulai),
            p.berat,
        ),
    ),
);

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
</script>

<template>
    <main class="min-h-screen bg-[#f4f7f1] px-4 py-6 sm:px-6 sm:py-10">
        <Head title="Data Panen" />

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
                            Data Panen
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
                                panens.length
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
                            Catat panen</Link
                        >
                    </div>
                </div>
            </header>
            <p
                v-if="$page.props.errors?.hapus"
                role="alert"
                class="mb-4 rounded-xl bg-rose-50 p-4 text-rose-700"
            >
                {{ $page.props.errors.hapus }}
            </p>
            <section aria-label="Daftar Data Panen">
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
                            Daftar data panen
                        </h2>
                    </div>
                    <span
                        class="w-fit rounded-full bg-white px-3 py-1.5 text-xs font-semibold text-stone-500 shadow-sm ring-1 ring-stone-200"
                        >{{ filteredPanens.length }} dari
                        {{ panens.length }} data</span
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
                    v-if="filteredPanens.length"
                    class="overflow-hidden rounded-2xl border border-stone-200/80 bg-white shadow-lg shadow-stone-900/5"
                >
                    <div
                        class="flex items-center justify-between border-b border-stone-100 px-5 py-4"
                    >
                        <p class="font-semibold text-stone-800">
                            Nota penjualan
                        </p>
                        <span class="text-xs font-medium text-stone-400"
                            >{{ filteredPanens.length }} baris</span
                        >
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full min-w-[700px] text-sm">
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
                                        Blok · Berat · Pendapatan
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
                                        Berat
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
                                    v-for="(p, i) in filteredPanens"
                                    :key="p.id"
                                    class="transition-colors odd:bg-white even:bg-stone-50/50 hover:bg-emerald-50/60"
                                >
                                    <td class="px-5 py-4 whitespace-nowrap">
                                        <span class="text-stone-400">{{
                                            String(i + 1).padStart(2, '0')
                                        }}</span>
                                    </td>
                                    <td class="px-5 py-4 whitespace-nowrap">
                                        <strong
                                            >{{ p.nomor ?? '#' + p.id }} ·
                                            {{ formatDate(p.tanggal) }}</strong
                                        >
                                        <p
                                            v-if="p.rekap"
                                            class="text-amber-700"
                                        >
                                            Rekap pembeli · dikecualikan
                                        </p>
                                        <p v-for="b in p.bloks" :key="b.id">
                                            {{ b.nama }} ·
                                            {{
                                                b.pivot.berat === null
                                                    ? 'Berat dan pendapatan belum teralokasi'
                                                    : kg(b.pivot.berat) +
                                                      ' · ' +
                                                      (p.aktual === null
                                                          ? 'Belum dikonfirmasi'
                                                          : p.alokasi[b.id]
                                                                  .pendapatan ===
                                                              null
                                                            ? 'Pendapatan belum teralokasi'
                                                            : rupiah(
                                                                  p.alokasi[
                                                                      b.id
                                                                  ]
                                                                      .pendapatan ??
                                                                      0,
                                                              ))
                                            }}
                                        </p>
                                        <a
                                            v-if="p.foto"
                                            :href="show.url(p.id)"
                                            target="_blank"
                                            class="font-semibold text-emerald-800 underline"
                                            >Foto nota</a
                                        >
                                        <p class="max-w-xs whitespace-normal">
                                            {{ p.catatan }}
                                        </p>
                                    </td>
                                    <td class="px-5 py-4 whitespace-nowrap">
                                        <span class="text-stone-600">{{
                                            p.periode_panen?.nama ??
                                            formatDate(
                                                p.periode_panen?.tanggal_mulai,
                                            ) ??
                                            '—'
                                        }}</span>
                                    </td>
                                    <td class="px-5 py-4 whitespace-nowrap">
                                        <span
                                            class="inline-flex rounded-full bg-orange-50 px-3 py-1 text-xs font-bold text-orange-800"
                                            >{{ kg(p.berat) }}</span
                                        >
                                        <template v-if="p.harga !== null"
                                            ><p>
                                                {{ rupiah(p.harga) }}/kg ·
                                                Sistem
                                                {{ rupiah(p.sistem ?? 0) }}
                                            </p>
                                            <strong>{{
                                                p.aktual === null
                                                    ? 'Belum dikonfirmasi'
                                                    : 'Aktual ' +
                                                      rupiah(p.aktual)
                                            }}</strong>
                                            <p v-if="p.aktual !== null">
                                                Selisih
                                                {{ rupiah(p.selisih ?? 0) }}
                                            </p></template
                                        >
                                    </td>
                                    <td class="px-5 py-4 whitespace-nowrap">
                                        <div class="flex items-center gap-2">
                                            <Link
                                                :href="edit(p.id)"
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
                                                ><span>Edit</span></Link
                                            ><Link
                                                :href="destroy.url(p.id)"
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
                                                ><span>Hapus</span></Link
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
                    v-else-if="panens.length"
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
                        Belum ada data panen.
                    </h2>
                    <p
                        class="mx-auto mt-2 max-w-sm text-sm leading-6 text-stone-500"
                    >
                        Tambahkan data untuk mulai mengelola aktivitas kebun.
                    </p>
                    <Link
                        :href="create()"
                        class="mt-5 inline-flex min-h-11 items-center justify-center rounded-xl bg-emerald-800 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-emerald-900"
                        >Catat panen
                        <span class="ml-2" aria-hidden="true">→</span></Link
                    >
                </div>
            </section>
        </div>
    </main>
</template>
