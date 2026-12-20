import { expect, test } from '@playwright/test';
import { login, logout } from './helpers';

/**
 * Alur utama: pelapor membuat tiket -> teknisi membalas (status otomatis
 * "Dikerjakan") lalu menyelesaikan -> pelapor menilai dan menutup tiket.
 */
test('siklus hidup tiket dari dibuat sampai ditutup dan dinilai', async ({ page }) => {
    const title = `Proyektor ruang rapat tidak menyala ${Date.now()}`;

    // 1. Pelapor membuat tiket
    await login(page, 'user@helpdesk.test');
    await page.getByRole('link', { name: 'Buat Tiket' }).first().click();
    await page.getByLabel('Judul').fill(title);
    await page.getByLabel('Kategori').selectOption({ label: 'Hardware & Laptop' });
    await page.getByLabel('Prioritas').selectOption({ label: 'Tinggi' });
    await page.getByLabel('Deskripsi').fill('Proyektor di ruang rapat Merapi tidak menyala, lampu indikator mati.');
    await page.getByRole('button', { name: 'Kirim Tiket' }).click();
    await expect(page.getByRole('heading', { name: title })).toBeVisible();
    await expect(page.getByText('Baru', { exact: true })).toBeVisible();
    const url = page.url();
    await logout(page);

    // 2. Teknisi yang ditugaskan membalas, lalu menyelesaikan
    await login(page, 'admin@helpdesk.test');
    await page.goto(url);
    await page.getByPlaceholder('Tulis balasan...').fill('Kami cek ke ruang rapat sekarang.');
    await page.getByRole('button', { name: 'Kirim balasan' }).click();
    await expect(page.getByText('Dikerjakan', { exact: true }).first()).toBeVisible();
    await page.getByRole('button', { name: 'Tandai selesai' }).click();
    await expect(page.getByText('Selesai', { exact: true }).first()).toBeVisible();
    await logout(page);

    // 3. Pelapor memberi nilai dan menutup tiket
    await login(page, 'user@helpdesk.test');
    await page.goto(url);
    await expect(page.getByText('Kami cek ke ruang rapat sekarang.')).toBeVisible();
    await page.getByRole('radio', { name: '5 bintang' }).click();
    await page.getByRole('button', { name: 'Kirim penilaian' }).click();
    await expect(page.getByRole('status')).toContainText('Terima kasih');
    await page.getByRole('button', { name: 'Konfirmasi selesai & tutup' }).click();
    await expect(page.getByText('Ditutup', { exact: true }).first()).toBeVisible();
    await expect(page.getByText(/tidak bisa dibalas/)).toBeVisible();
});

test('catatan internal tidak terlihat oleh pelapor', async ({ page }) => {
    await login(page, 'agent@helpdesk.test');
    await page.getByRole('link', { name: 'Lihat semua' }).click();
    await page.locator('table a').first().click();
    const url = page.url();
    const requester = await page.locator('article').first().locator('p.font-medium').first().innerText();
    const note = `Catatan rahasia ${Date.now()}`;
    await page.getByLabel('Catatan internal').check();
    await page.getByPlaceholder('Catatan hanya untuk tim IT...').fill(note);
    await page.getByRole('button', { name: 'Simpan catatan' }).click();
    await expect(page.getByText(note)).toBeVisible();
    await logout(page);

    const emails: Record<string, string> = {
        'Andi Wijaya': 'user@helpdesk.test',
        'Citra Lestari': 'citra@helpdesk.test',
        'Eko Prasetyo': 'eko@helpdesk.test',
        'Fitri Handayani': 'fitri@helpdesk.test',
        'Gilang Ramadhan': 'gilang@helpdesk.test',
        'Hana Puspita': 'hana@helpdesk.test',
        'Irfan Hakim': 'irfan@helpdesk.test',
        'Joko Susilo': 'joko@helpdesk.test',
    };
    await login(page, emails[requester.trim()]);
    await page.goto(url);
    await expect(page.getByRole('heading', { level: 1 })).toBeVisible();
    await expect(page.getByText(note)).toHaveCount(0);
});
