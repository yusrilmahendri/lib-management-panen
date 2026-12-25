import { clsx } from 'clsx';
import type { ClassValue } from 'clsx';
import { twMerge } from 'tailwind-merge';

export function cn(...inputs: ClassValue[]) {
    return twMerge(clsx(inputs));
}

export function formatDate(value: string | null | undefined): string {
    if (!value) {
        return '—';
    }

    const dateParts = value.slice(0, 10).split('-');

    if (dateParts.length !== 3 || dateParts[0].length !== 4) {
        return value;
    }

    const [year, month, day] = dateParts;

    return `${day}/${month}/${year}`;
}

export function rupiah(value: number | string) {
    return Number(value).toLocaleString('id-ID', {
        style: 'currency',
        currency: 'IDR',
        minimumFractionDigits: 0,
        maximumFractionDigits: 2,
    });
}

export function kg(value: number | string) {
    return (
        Number(value).toLocaleString('id-ID', { maximumFractionDigits: 2 }) +
        ' kg'
    );
}

export type Pilihan = { id: number; nama: string };
export type Periode = {
    id: number;
    nama: string | null;
    tanggal_mulai: string;
};

export type Nota = {
    id: number;
    periode_panen_id: number;
    tanggal: string | null;
    nomor: string | null;
    berat: string;
    harga: string | null;
    aktual: string | null;
    catatan: string | null;
    rekap: boolean;
    foto: string | null;
    bloks: (Pilihan & { pivot: { berat: string | null } })[];
};
