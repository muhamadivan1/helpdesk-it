/**
 * Memastikan port TypeScript jam kerja (dipakai mode demo) memberi hasil
 * yang SAMA dengan app/Support/BusinessHours.php (lihat tests/Unit/BusinessHoursTest.php).
 */
import { BusinessHours } from '@/demo/businessHours';
import { parse, urlFor } from '@/demo/install';
import { describe, expect, it } from 'vitest';

// Waktu WIB -> epoch ms
const wib = (s: string) => new Date(`${s}+07:00`).getTime();
const bh = new BusinessHours();

describe('BusinessHours (port demo)', () => {
    it('menambah menit di dalam hari kerja yang sama', () => {
        expect(bh.addMinutes(wib('2026-12-14T09:00:00'), 120)).toBe(wib('2026-12-14T11:00:00'));
    });

    it('meluap ke hari kerja berikutnya', () => {
        expect(bh.addMinutes(wib('2026-12-14T16:00:00'), 120)).toBe(wib('2026-12-15T09:00:00'));
    });

    it('melompati akhir pekan', () => {
        expect(bh.addMinutes(wib('2026-12-18T16:30:00'), 60)).toBe(wib('2026-12-21T08:30:00'));
        expect(bh.addMinutes(wib('2026-12-19T10:00:00'), 30)).toBe(wib('2026-12-21T08:30:00'));
    });

    it('menghitung menit kerja di antara dua waktu', () => {
        expect(bh.minutesBetween(wib('2026-12-18T16:00:00'), wib('2026-12-21T09:00:00'))).toBe(120);
        expect(bh.minutesBetween(wib('2026-12-21T09:00:00'), wib('2026-12-18T16:00:00'))).toBe(0);
    });
});

describe('URL mode demo', () => {
    it('membaca path dan filter dari query "p"', () => {
        const { path, query } = parse(`${location.origin}/index.html?p=/tickets?q=vpn&status=all`);
        expect(path).toBe('/tickets');
        expect(query.get('q')).toBe('vpn');
        expect(query.get('status')).toBe('all');
    });

    it('membuat URL halaman yang bisa dibaca ulang', () => {
        expect(parse(urlFor('/tickets/5')).path).toBe('/tickets/5');
    });
});
