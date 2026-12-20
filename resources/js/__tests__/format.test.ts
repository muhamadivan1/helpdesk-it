import { formatMinutes, formatSize, initials, timeAgo } from '@/lib/format';
import { describe, expect, it } from 'vitest';

describe('format', () => {
    it('mengubah menit jam kerja menjadi teks singkat', () => {
        expect(formatMinutes(45)).toBe('45m');
        expect(formatMinutes(120)).toBe('2j');
        expect(formatMinutes(135)).toBe('2j 15m');
        expect(formatMinutes(null)).toBe('-');
    });

    it('menampilkan ukuran file yang mudah dibaca', () => {
        expect(formatSize(512)).toBe('512 B');
        expect(formatSize(2048)).toBe('2 KB');
        expect(formatSize(3 * 1024 * 1024)).toBe('3.0 MB');
    });

    it('membuat inisial dari dua kata pertama', () => {
        expect(initials('Andi Wijaya Kusuma')).toBe('AW');
    });

    it('menampilkan waktu relatif dalam Bahasa Indonesia', () => {
        const now = new Date('2026-12-14T10:00:00+07:00');
        expect(timeAgo('2026-12-14T09:55:00+07:00', now)).toBe('5 menit yang lalu');
        expect(timeAgo('2026-12-13T10:00:00+07:00', now)).toBe('kemarin');
    });
});
