# ADR-0004: Mode demo tanpa server untuk portofolio

- Status: Diterima
- Tanggal: 2026-12-20

## Konteks

Perekrut ingin mencoba aplikasi dalam hitungan detik, tanpa memasang PHP dan MySQL. Hosting Laravel gratis yang stabil sulit didapat, sedangkan GitHub Pages hanya melayani file statis.

## Keputusan

Membangun **mode demo** yang menjalankan halaman Vue yang sama persis, tetapi mengganti server Laravel dengan server tiruan di browser:

- `resources/js/demo/server.ts` meniru setiap controller (rute, otorisasi, validasi, flash, partial reload) dan mengembalikan objek halaman Inertia.
- `resources/js/demo/domain.ts` dan `businessHours.ts` adalah port TypeScript dari Service dan `BusinessHours` PHP (SLA, penugasan, transisi status).
- `install.ts` memasang server tiruan sebagai HTTP client Inertia (`createInertiaApp({ http })`, tersedia sejak Inertia v3) dan mengatur Ziggy agar URL berbentuk `index.html?p=/tickets/5`.
- Data awal diekspor dari database hasil seeder dengan `php artisan demo:export` ke `resources/js/demo/snapshot.json`. Waktu digeser maju per kelipatan 7 hari agar data selalu terlihat baru tanpa merusak pola hari kerja.
- Perubahan pengunjung disimpan di `localStorage` dan bisa di-reset dari bilah demo.
- `vite-plugin-singlefile` menghasilkan satu file `demo/dist/index.html` yang diterbitkan ke GitHub Pages oleh workflow `demo-pages.yml`.

## Alternatif yang ditolak

- **Video atau GIF saja**: tidak bisa dicoba.
- **Hosting Laravel gratis**: sering tidur atau berbatas, dan butuh database publik.
- **Mock data statis per halaman**: tidak bisa membuat, membalas, atau mengubah status tiket.

## Konsekuensi

- Ada dua implementasi aturan bisnis (PHP dan TypeScript). Risiko perbedaan dikurangi dengan tes Vitest yang memakai kasus yang sama dengan tes unit PHP, dan dengan membuat snapshot dari database asli.
- Kode demo terisolasi di `resources/js/demo` dan tidak ikut ke build produksi (`vite.config.ts` hanya memakai `app.ts`).
- Lampiran di demo hanya menyimpan nama file, tidak isinya.
