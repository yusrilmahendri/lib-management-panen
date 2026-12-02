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
