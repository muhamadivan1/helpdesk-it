import { expect, test } from '@playwright/test';
import { login } from './helpers';

test('password salah menampilkan pesan error', async ({ page }) => {
    await page.goto('/login');
    await page.getByLabel('Email').fill('user@helpdesk.test');
    await page.getByLabel('Password').fill('salah-sekali');
    await page.getByRole('button', { name: 'Masuk', exact: true }).click();
    await expect(page.getByRole('alert')).toHaveText('Email atau password salah.');
});

test('menu Admin IT hanya muncul untuk admin', async ({ page }) => {
    await login(page, 'user@helpdesk.test');
    await expect(page.getByRole('link', { name: 'Laporan' })).toHaveCount(0);
    const res = await page.goto('/reports');
    expect(res?.status()).toBe(403);
});

test('pencarian basis pengetahuan', async ({ page }) => {
    await login(page, 'user@helpdesk.test');
    await page.getByRole('link', { name: 'Basis Pengetahuan' }).click();
    await page.getByLabel('Cari artikel').fill('VPN');
    await expect(page.getByRole('heading', { name: /VPN kantor/ })).toBeVisible();
    await expect(page.getByRole('heading', { name: /printer paper jam/i })).toHaveCount(0);
});

test('admin melihat laporan dan tautan ekspor CSV', async ({ page }) => {
    await login(page, 'admin@helpdesk.test');
    await page.getByRole('link', { name: 'Laporan' }).click();
    await expect(page.getByRole('heading', { name: 'Laporan Layanan' })).toBeVisible();
    const [download] = await Promise.all([page.waitForEvent('download'), page.getByRole('link', { name: 'Ekspor CSV' }).click()]);
    expect(download.suggestedFilename()).toMatch(/^laporan-tiket-.*\.csv$/);
});
