# Deployment

> **Status pengujian:** konfigurasi Docker sudah divalidasi dengan `docker compose config`, tetapi **image belum pernah di-build dan dijalankan** di lingkungan pembuat (tidak ada Docker daemon). Jalur yang sudah teruji penuh adalah instalasi manual (bagian 3), yang juga dipakai oleh CI dan tes E2E.

## 1. Gambaran

| Komponen              | Keterangan                                                                                                     |
| --------------------- | -------------------------------------------------------------------------------------------------------------- |
| Image `app`           | Multi-stage: `composer:2` (vendor) → `node:22-alpine` (build Vite) → `php:8.3-fpm-alpine` + Nginx + Supervisor |
| Proses di dalam `app` | `php-fpm`, `nginx`, dan `php artisan schedule:work` (penjadwal), dikelola Supervisor                           |
| Entrypoint            | `config:cache`, `route:cache`, `view:cache`, lalu `migrate --force` setiap kontainer start                     |
| Database              | `mysql:8.0` dengan volume `mysql`                                                                              |
| Penyimpanan           | Volume `storage` untuk `storage/app` (lampiran privat)                                                         |

## 2. Docker Compose

```bash
git clone https://github.com/muhamadivan1/helpdesk-it.git && cd helpdesk-it
export APP_KEY="base64:$(openssl rand -base64 32)"
docker compose up -d --build
docker compose exec app php artisan db:seed --force   # opsional: data contoh
```

Buka `http://localhost:8080` dan masuk dengan `admin@helpdesk.test` / `Password123`.

Untuk produksi:

1. Hapus argumen `COMPOSER_FLAGS: ''` di `docker-compose.yml` agar image memakai `--no-dev`.
2. Ganti semua password di `docker-compose.yml` (lebih baik lewat file `.env` di samping compose atau secret manager).
3. Pasang reverse proxy dengan TLS (Nginx, Caddy, Traefik, atau load balancer cloud) di depan port 8080, lalu set `APP_URL=https://...` dan `SESSION_SECURE_COOKIE=true`.
4. Jangan jalankan seeder di produksi. Buat akun admin pertama lewat `php artisan tinker`:

```php
App\Models\User::create(['name' => 'Admin IT', 'email' => 'it@kantor.co.id', 'role' => 'admin', 'password' => 'GantiPasswordKuat1']);
```

## 3. Server biasa (tanpa Docker)

Prasyarat: PHP 8.3 + ekstensi `pdo_mysql`, `intl`, `mbstring`, `zip`, Composer 2, Node 22 (hanya untuk build), MySQL 8, Nginx atau Apache.

```bash
composer install --no-dev --optimize-autoloader
npm ci && npm run build
cp .env.example .env && php artisan key:generate
# isi DB_*, APP_URL, APP_ENV=production, APP_DEBUG=false di .env
php artisan migrate --force
php artisan config:cache && php artisan route:cache && php artisan view:cache
```

Arahkan document root web server ke folder `public/`. Pastikan `storage/` dan `bootstrap/cache/` bisa ditulis oleh user web server.

### Penjadwal

Tambahkan satu baris cron agar `tickets:auto-close` berjalan setiap hari pukul 01.00:

```cron
* * * * * cd /var/www/helpdesk-it && php artisan schedule:run >> /dev/null 2>&1
```

## 4. Variabel lingkungan penting

| Variabel                           | Default           | Keterangan                                  |
| ---------------------------------- | ----------------- | ------------------------------------------- |
| `APP_TIMEZONE`                     | `Asia/Jakarta`    | Zona waktu perhitungan SLA                  |
| `APP_LOCALE`                       | `id`              | Bahasa pesan validasi                       |
| `HELPDESK_BUSINESS_START` / `_END` | `08:00` / `17:00` | Jam kerja untuk SLA                         |
| `HELPDESK_AUTO_CLOSE_DAYS`         | `3`               | Hari sebelum tiket Selesai ditutup otomatis |
| `DB_*`                             |                   | Koneksi MySQL                               |
| `SESSION_DRIVER`                   | `database`        | Sesi disimpan di tabel `sessions`           |

Hari libur nasional diatur di `config/helpdesk.php` (`business_hours.holidays`).

## 5. Demo statis di GitHub Pages

Workflow `.github/workflows/demo-pages.yml` membangun mode demo (`npm run build:demo`) dan menerbitkannya ke GitHub Pages setiap push ke `main`.

Aktifkan sekali: repositori GitHub → **Settings → Pages → Build and deployment → Source: GitHub Actions**. Setelah workflow selesai, demo tersedia di `https://muhamadivan1.github.io/helpdesk-it/`.

Bila data contoh atau rute berubah, perbarui data demo lalu commit:

```bash
php artisan migrate:fresh --seed
npm run demo:snapshot                                  # php artisan demo:export
php artisan ziggy:generate resources/js/demo/ziggy.js  # bila rute berubah
npm run build:demo                                     # cek hasil di demo/dist/index.html
```

## 6. CI

`.github/workflows/ci.yml` berjalan di setiap push dan pull request:

1. **quality**: Pint, ESLint, Prettier, `vue-tsc`, build mode demo.
2. **tests**: service MySQL 8, build Vite, Pest, Vitest, Playwright (laporan HTML diunggah sebagai artifact bila gagal).
