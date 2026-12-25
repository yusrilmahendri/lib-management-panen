import type { Pilihan } from './utils';
import { toRaw } from 'vue';
type Worker = {
    pekerja_id: number;
    bobot: string | null;
    jumlah_jam: string | null;
    tarif_per_jam: string | null;
};
type Group = {
    periode_panen_id: number;
    tanggal: string;
    tugas: string | null;
    panen_id: number | null;
    metode: 'kg' | 'jam';
    berat: string | null;
    tarif: string;
    jam: string | null;
    bloks: Pilihan[];
    details: Worker[];
};
export type Detail = Worker & {
    id: number;
    kelompok: Group | null;
    metode_pembayaran: string;
    hari_kerja: number;
    tarif_harian: string;
    jumlah_kg: string | null;
    tarif_per_kg: string | null;
};
let nextId = 0;
export function blank(pekerjas: Pilihan[], group?: Group | null) {
    const overrides: Record<
        number,
        { bobot: string; jam: string; tarif: string }
    > = {};
    for (const worker of pekerjas) {
        const d = group?.details.find((x) => x.pekerja_id === worker.id);
        overrides[worker.id] = {
            bobot: d?.bobot ?? '1',
            jam:
                d && Number(d.jumlah_jam) !== Number(group?.jam)
                    ? (d.jumlah_jam ?? '')
                    : '',
            tarif:
                d && Number(d.tarif_per_jam) !== Number(group?.tarif)
                    ? (d.tarif_per_jam ?? '')
                    : '',
        };
    }
    return {
        key: nextId++,
        periode_panen_id: group?.periode_panen_id ?? '',
        tanggal: group?.tanggal ?? '',
        tugas: group?.tugas ?? '',
        metode: group?.metode ?? 'kg',
        panen_id: group?.panen_id ?? '',
        blok: group?.bloks.map((b) => b.id) ?? [],
        ids: group?.details.map((d) => d.pekerja_id) ?? [],
        tarif: group?.tarif ?? '',
        jam: group?.jam ?? '',
        berat: group?.berat ?? '',
        overrides,
    };
}
export type Draft = ReturnType<typeof blank>;
function cents(value: number) {
    return Math.round(value * 100);
}
export function preview(g: Draft, pekerjas: Pilihan[], weight: number) {
    const pool = Math.round((cents(weight) * cents(Number(g.tarif))) / 100);
    const units = g.ids.reduce(
        (sum, id) => sum + cents(Number(g.overrides[id].bobot || 1)),
        0,
    );
    let before = 0;
    const workers = g.ids.map((id) => {
        const item = g.overrides[id];
        const share = cents(Number(item.bobot || 1));
        const hours = Number(item.jam === '' ? g.jam : item.jam);
        const tariff = Number(item.tarif === '' ? g.tarif : item.tarif);
        const amount =
            g.metode === 'kg'
                ? (Math.round((pool * (before + share)) / units) -
                      Math.round((pool * before) / units)) /
                  100
                : Math.round((cents(hours) * cents(tariff)) / 100) / 100;
        before += share;
        return { id, name: pekerjas.find((p) => p.id === id)?.nama, amount };
    });
    return {
        workers,
        weight,
        total:
            g.metode === 'kg'
                ? pool / 100
                : workers.reduce((sum, w) => sum + w.amount, 0),
    };
}

export function duplicate(g: Draft) {
    return { ...structuredClone(toRaw(g)), key: nextId++ };
}
export function payload(g: Draft) {
    return {
        periode_panen_id: g.periode_panen_id,
        tanggal: g.tanggal,
        tugas: g.tugas,
        metode: g.metode,
        panen_id: g.panen_id,
        blok: g.blok,
        tarif: g.tarif,
        jam: g.metode === 'jam' ? g.jam : null,
        berat: g.metode === 'kg' && !g.panen_id ? g.berat : null,
        anggota: g.ids.map((id) =>
            g.metode === 'kg'
                ? { id, bobot: g.overrides[id].bobot }
                : {
                      id,
                      jam: g.overrides[id].jam,
                      tarif: g.overrides[id].tarif,
                  },
        ),
    };
}
