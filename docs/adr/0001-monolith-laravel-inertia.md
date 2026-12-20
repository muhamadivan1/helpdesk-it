# ADR-0001: Monolith Laravel + Inertia, bukan REST API + SPA terpisah

- Status: Diterima
- Tanggal: 2026-12-20

## Konteks

Aplikasi dipakai internal oleh satu perusahaan, dikembangkan oleh satu orang, dan hanya punya satu klien (web). Tim butuh tampilan interaktif seperti SPA (filter tanpa reload, partial reload saran artikel, toast) tetapi tidak butuh API publik.

Pilihan yang dipertimbangkan:

1. **Laravel API + SPA Vue terpisah** (dua repo atau dua deploy, autentikasi token/Sanctum SPA, CORS).
2. **Laravel + Blade + Alpine/Livewire** (server-rendered).
3. **Laravel + Inertia + Vue 3** (satu aplikasi, halaman Vue, routing di server).

## Keputusan

Memakai opsi 3: **Laravel 13 + Inertia v3 + Vue 3 TypeScript**.

## Alasan

- Routing, validasi, dan otorisasi tetap di satu tempat (server). Tidak ada duplikasi aturan di klien.
- Autentikasi memakai sesi dan CSRF bawaan Laravel. Tidak perlu mengelola token di browser.
- Tetap mendapat ekosistem Vue (komponen, TypeScript, Vitest) untuk UI yang kaya.
- Satu deploy dan satu pipeline CI.
- Laravel + Vue + Inertia adalah stack yang umum di lowongan kerja PHP di Indonesia, sehingga relevan untuk portofolio.

## Konsekuensi

- Bila nanti dibutuhkan aplikasi mobile, perlu menambah API (misalnya Laravel Sanctum + rute `api.php`). Service layer sudah terpisah dari controller sehingga bisa dipakai ulang.
- Komponen Vue bergantung pada bentuk props dari controller. Tipe props dijaga dengan TypeScript (`resources/js/types`) dan tes Feature yang memeriksa props (`assertInertia`).
