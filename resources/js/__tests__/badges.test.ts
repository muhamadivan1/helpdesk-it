import SlaBadge from '@/components/SlaBadge.vue';
import StatusBadge from '@/components/StatusBadge.vue';
import { mount } from '@vue/test-utils';
import { describe, expect, it } from 'vitest';

describe('SlaBadge', () => {
    it('menandai tiket yang lewat SLA dengan warna merah', () => {
        const w = mount(SlaBadge, { props: { sla: { status: 'breached', due_at: '2026-12-14T10:00:00+07:00', remaining_minutes: null } } });
        expect(w.text()).toBe('Lewat SLA');
        expect(w.classes()).toContain('text-red-700');
        expect(w.attributes('title')).toContain('jam kerja');
    });

    it('menampilkan sisa waktu saat hampir terlambat', () => {
        const w = mount(SlaBadge, { props: { sla: { status: 'at_risk', due_at: null, remaining_minutes: 25 } } });
        expect(w.text()).toBe('Sisa 25m');
        expect(w.classes()).toContain('text-amber-800');
    });

    it('menampilkan tanda strip bila tidak ada SLA', () => {
        const w = mount(SlaBadge, { props: { sla: { status: 'none', due_at: null, remaining_minutes: null } } });
        expect(w.text()).toBe('-');
    });
});

describe('StatusBadge', () => {
    it('memakai label dari server dan warna sesuai status', () => {
        const w = mount(StatusBadge, { props: { status: { value: 'waiting_user', label: 'Menunggu Pelapor' } } });
        expect(w.text()).toBe('Menunggu Pelapor');
        expect(w.classes()).toContain('bg-amber-50');
    });
});
