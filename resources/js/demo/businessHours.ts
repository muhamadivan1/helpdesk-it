/**
 * Port TypeScript dari app/Support/BusinessHours.php untuk mode demo.
 * Logika identik: jam kerja 08:00-17:00 WIB, Senin-Jumat.
 * Semua perhitungan memakai "waktu dinding" WIB (UTC+7, tanpa DST).
 */
const WIB = 7 * 60 * 60 * 1000;
const DAY = 24 * 60 * 60 * 1000;

export class BusinessHours {
    constructor(
        private start = 8 * 60,
        private end = 17 * 60,
        private workdays = [1, 2, 3, 4, 5],
        private holidays: string[] = [],
    ) {}

    get minutesPerDay() {
        return this.end - this.start;
    }

    /** Awal hari (00:00 WIB) dalam ms epoch. */
    private dayStart(t: number) {
        return Math.floor((t + WIB) / DAY) * DAY - WIB;
    }

    isWorkingDay(t: number) {
        const d = new Date(t + WIB);
        const iso = d.getUTCDay() === 0 ? 7 : d.getUTCDay();
        return this.workdays.includes(iso) && !this.holidays.includes(d.toISOString().slice(0, 10));
    }

    nextWorkingMoment(t: number): number {
        for (let i = 0; i < 370; i++) {
            const ds = this.dayStart(t);
            const open = ds + this.start * 60000;
            const close = ds + this.end * 60000;
            if (this.isWorkingDay(t)) {
                if (t < open) return open;
                if (t < close) return t;
            }
            t = ds + DAY;
        }
        throw new Error('Tidak ada hari kerja');
    }

    addMinutes(from: number, minutes: number): number {
        let cursor = this.nextWorkingMoment(from);
        let remaining = Math.max(0, minutes);
        for (;;) {
            const dayEnd = this.dayStart(cursor) + this.end * 60000;
            const available = Math.floor((dayEnd - cursor) / 60000);
            if (remaining <= available) return cursor + remaining * 60000;
            remaining -= available;
            cursor = this.nextWorkingMoment(dayEnd + DAY - this.end * 60000);
        }
    }

    minutesBetween(from: number, to: number): number {
        if (to <= from) return 0;
        let total = 0;
        for (let day = this.dayStart(from); day <= to; day += DAY) {
            if (!this.isWorkingDay(day)) continue;
            const s = Math.max(from, day + this.start * 60000);
            const e = Math.min(to, day + this.end * 60000);
            if (e > s) total += Math.floor((e - s) / 60000);
        }
        return total;
    }
}

export const hours = new BusinessHours();
