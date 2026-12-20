/** Utilitas format tanggal & angka (zona waktu WIB, bahasa Indonesia). */
const TZ = 'Asia/Jakarta';

const dateTime = new Intl.DateTimeFormat('id-ID', { dateStyle: 'medium', timeStyle: 'short', timeZone: TZ });
const dateOnly = new Intl.DateTimeFormat('id-ID', { day: 'numeric', month: 'short', year: 'numeric', timeZone: TZ });
const shortDay = new Intl.DateTimeFormat('id-ID', { day: 'numeric', month: 'short', timeZone: TZ });
const relative = new Intl.RelativeTimeFormat('id-ID', { numeric: 'auto' });

export const formatDateTime = (iso?: string | null) => (iso ? dateTime.format(new Date(iso)) : '-');
export const formatDate = (iso?: string | null) => (iso ? dateOnly.format(new Date(iso)) : '-');
export const formatShortDay = (isoDate: string) => shortDay.format(new Date(`${isoDate}T12:00:00+07:00`));

/** "5 menit lalu", "kemarin", "3 hari lalu" */
export function timeAgo(iso: string, now = new Date()): string {
    const diff = (new Date(iso).getTime() - now.getTime()) / 1000;
    const steps: [Intl.RelativeTimeFormatUnit, number][] = [
        ['second', 60],
        ['minute', 60],
        ['hour', 24],
        ['day', 7],
        ['week', 4.35],
        ['month', 12],
    ];
    let value = diff;
    for (const [unit, size] of steps) {
        if (Math.abs(value) < size) return relative.format(Math.round(value), unit);
        value /= size;
    }
    return relative.format(Math.round(value), 'year');
}

/** 135 -> "2j 15m" (menit jam kerja). */
export function formatMinutes(min: number | null | undefined): string {
    if (min === null || min === undefined) return '-';
    if (min < 60) return `${min}m`;
    const h = Math.floor(min / 60);
    const m = min % 60;
    return m ? `${h}j ${m}m` : `${h}j`;
}

/** Ukuran file: 2048 -> "2 KB" */
export function formatSize(bytes: number): string {
    if (bytes < 1024) return `${bytes} B`;
    if (bytes < 1024 * 1024) return `${Math.round(bytes / 1024)} KB`;
    return `${(bytes / 1024 / 1024).toFixed(1)} MB`;
}

export const initials = (name: string) =>
    name
        .split(' ')
        .slice(0, 2)
        .map((w) => w[0])
        .join('')
        .toUpperCase();
