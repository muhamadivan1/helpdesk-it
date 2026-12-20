# Helpdesk IT

Aplikasi **tiket dukungan IT internal** untuk perusahaan: karyawan melaporkan kendala, tiket otomatis dibagikan ke teknisi, tenggat **SLA dihitung dalam jam kerja**, dan manajemen bisa memantau kinerja layanan lewat dashboard dan laporan.

Dibangun dengan **Laravel 13 + Inertia.js v3 + Vue 3 (TypeScript) + MySQL 8 + Tailwind CSS v4**, dites dengan **Pest, Vitest, dan Playwright**, dan siap jalan di **Docker** serta **GitHub Actions**.

> _English summary:_ An internal IT helpdesk built with Laravel 13, Inertia v3, Vue 3 + TypeScript and MySQL 8. It features role-based access (requester, agent, admin), a ticket state machine, business-hours SLA tracking with pause/resume, workload-based auto-assignment with round-robin tie-breaking, an internal-notes channel, private attachments, a full-text knowledge base that suggests articles while users type, CSAT ratings, notifications, reports with CSV export, and a scheduled auto-close job. 59 Pest tests run against real MySQL, plus Vitest and Playwright suites.

![Dashboard admin](docs/screenshots/02-dashboard-admin.png)

## Coba demonya

- **Demo online (tanpa server):** setelah GitHub Pages diaktifkan, demo ada di `https://muhamadivan1.github.io/helpdesk-it/`. Demo memakai halaman Vue yang sama dengan aplikasi asli, tetapi "server"-nya dijalankan di browser dengan data contoh dari database asli. Lihat [ADR-0004](docs/adr/0004-mode-demo-tanpa-server.md).
- **Jalankan lengkap secara lokal:** lihat [Menjalankan secara lokal](#menjalankan-secara-lokal) atau `docker compose up`.

Akun contoh (password semua `Password123`):

| Peran    | Email                 | Nama                   |
| -------- | --------------------- | ---------------------- |
| Admin IT | `admin@helpdesk.test` | Rizky Pratama          |
| Teknisi  | `agent@helpdesk.test` | Dimas Saputra          |
| Pelapor  | `user@helpdesk.test`  | Andi Wijaya (Keuangan) |

## Masalah yang diselesaikan

Di banyak kantor, laporan kendala IT masih lewat chat pribadi atau telepon. Akibatnya laporan tercecer, tidak jelas siapa yang menangani, dan tidak ada data berapa lama masalah selesai. Aplikasi ini memberi satu pintu masuk yang tercatat, pembagian kerja yang adil, dan ukuran kinerja yang bisa dipertanggungjawabkan (kepatuhan SLA dan kepuasan pelapor).

## Fitur utama

| Fitur                         | Penjelasan singkat                                                                                                                                          |
| ----------------------------- | ----------------------------------------------------------------------------------------------------------------------------------------------------------- |
| Tiga peran                    | **Pelapor** (karyawan), **Teknisi**, **Admin IT**. Hak akses dijaga oleh Policy dan middleware, bukan hanya disembunyikan di tampilan                       |
| Siklus hidup tiket            | `Baru → Dikerjakan → Menunggu pelapor → Selesai → Ditutup` (plus `Dibatalkan`). Transisi tidak valid ditolak oleh enum `TicketStatus`                       |
| SLA jam kerja                 | Tenggat respons dan penyelesaian dihitung dalam jam kerja (Sen–Jum 08.00–17.00 WIB). Saat menunggu jawaban pelapor, SLA **dijeda** dan tenggat diperpanjang |
| Penugasan otomatis            | Teknisi default kategori → teknisi dengan beban paling sedikit → bergiliran (round-robin) bila beban sama                                                   |
| Percakapan & catatan internal | Balasan publik dan catatan khusus staf. Balasan pertama staf tercatat sebagai respons pertama                                                               |
| Lampiran privat               | Maks. 3 file × 5 MB, tipe dibatasi, disimpan di luar folder publik dan diunduh lewat pengecekan izin                                                        |
| Basis pengetahuan             | Artikel Markdown dengan pencarian full-text MySQL. Saat pelapor mengetik judul tiket, artikel yang relevan disarankan                                       |
| Kepuasan pelapor              | Rating 1–5 dan komentar saat menutup tiket                                                                                                                  |
| Notifikasi                    | Lonceng notifikasi untuk tiket baru, balasan, dan perubahan status                                                                                          |
| Dashboard & laporan           | Statistik per peran, grafik tiket masuk vs selesai, kepatuhan SLA, beban teknisi, ekspor CSV                                                                |
| Penjadwal                     | `tickets:auto-close` menutup tiket "Selesai" yang tidak dikonfirmasi setelah 3 hari                                                                         |

Tangkapan layar lain ada di [`docs/screenshots`](docs/screenshots).

## Tech stack

| Lapisan       | Teknologi                                                                                 |
| ------------- | ----------------------------------------------------------------------------------------- |
| Backend       | PHP 8.3, Laravel 13, Inertia Laravel v3, Ziggy                                            |
| Frontend      | Vue 3.5 + TypeScript, Inertia Vue v3, Tailwind CSS v4, Chart.js, Lucide icons, Vite 8     |
| Database      | MySQL 8 (indeks FULLTEXT untuk basis pengetahuan)                                         |
| Testing       | Pest 4 (unit, feature, integration), Vitest + Vue Test Utils, Playwright (E2E)            |
| Kualitas kode | Laravel Pint, ESLint, Prettier, vue-tsc                                                   |
| DevOps        | Docker (Nginx + PHP-FPM + Supervisor), Docker Compose, GitHub Actions (CI + GitHub Pages) |

## Arsitektur singkat

```mermaid
flowchart LR
    B[Browser<br/>Vue 3 + Inertia] -- "request XHR Inertia" --> R[Routes + Middleware<br/>auth, role]
    R --> C[Controller tipis<br/>+ Form Request]
    C --> P[Policy]
    C --> S[Service<br/>TicketService, SlaService,<br/>AssignmentService]
    S --> M[(Eloquent Model<br/>MySQL 8)]
    S --> N[Notifikasi database]
    C -- "Inertia::render(props)" --> B
    J[Scheduler<br/>tickets:auto-close] --> S
```

Logika bisnis ada di **Service**, bukan di controller, sehingga bisa dites dan dipakai ulang (misalnya oleh command penjadwal). Penjelasan lengkap ada di [ARCHITECTURE.md](docs/ARCHITECTURE.md).

## Menjalankan secara lokal

Prasyarat: PHP 8.3 (ekstensi `pdo_mysql`, `intl`), Composer 2, Node.js 22, MySQL 8.

```bash
git clone https://github.com/muhamadivan1/helpdesk-it.git
cd helpdesk-it
composer install
npm ci
cp .env.example .env
php artisan key:generate

# buat database dulu, contoh:
# CREATE DATABASE helpdesk; CREATE USER 'helpdesk'@'localhost' IDENTIFIED BY 'secret';
# GRANT ALL ON helpdesk.* TO 'helpdesk'@'localhost';
php artisan migrate --seed

npm run build        # atau `npm run dev` saat mengembangkan
php artisan serve    # buka http://127.0.0.1:8000
```

Dengan Docker (belum diuji di lingkungan pembuat, lihat [DEPLOYMENT.md](docs/DEPLOYMENT.md)):

```bash
export APP_KEY="base64:$(openssl rand -base64 32)"
docker compose up -d --build                        # buka http://localhost:8080
docker compose exec app php artisan db:seed --force # opsional: data contoh
```

## Testing

```bash
vendor/bin/pest                 # 59 tes: unit, feature, integration (butuh DB helpdesk_test)
npm test                        # 14 tes Vitest
npx playwright test             # 6 skenario E2E di browser
vendor/bin/pint --test && npm run lint && npm run format:check && npm run typecheck
```

Strategi dan hasil lengkap ada di [TESTING.md](docs/TESTING.md).

## Dokumentasi

| Dokumen                                      | Isi                                                                                        |
| -------------------------------------------- | ------------------------------------------------------------------------------------------ |
| [PRD](docs/PRD.md)                           | Latar belakang, persona, kebutuhan fungsional dan non-fungsional, kriteria penerimaan      |
| [Arsitektur](docs/ARCHITECTURE.md)           | Lapisan aplikasi, alur request, struktur folder, keputusan desain                          |
| [ADR](docs/adr)                              | Catatan keputusan arsitektur (monolith Inertia, SLA jam kerja, full-text MySQL, mode demo) |
| [Database](docs/DATABASE.md)                 | ERD dan kamus data                                                                         |
| [Rute & endpoint](docs/API.md)               | Semua rute, method, peran yang boleh mengakses                                             |
| [UML](docs/UML.md)                           | Use case, class, sequence, state, activity, deployment                                     |
| [BPMN](docs/BPMN.md)                         | Proses bisnis as-is dan to-be, file `.bpmn` di [docs/bpmn](docs/bpmn)                      |
| [Testing](docs/TESTING.md)                   | Piramida tes, daftar skenario, cara menjalankan                                            |
| [Keamanan](docs/SECURITY.md)                 | Kontrol keamanan yang diterapkan dan batasannya                                            |
| [Deployment](docs/DEPLOYMENT.md)             | Docker, server biasa, penjadwal, GitHub Pages                                              |
| [Panduan pengguna](docs/USER_GUIDE.md)       | Cara pakai per peran                                                                       |
| [Panduan wawancara](docs/INTERVIEW_GUIDE.md) | Cara menjelaskan proyek ini saat interview                                                 |
| [Panduan GitHub](PANDUAN_GITHUB.md)          | Urutan commit dari `git init` sampai push                                                  |

## Struktur folder (ringkas)

```text
app/
├── Enums/            # Role, TicketStatus (state machine), TicketPriority
├── Http/             # Controller tipis, Form Request, Middleware, Resource
├── Models/           # Eloquent model + scope (visibleTo, active, search)
├── Policies/         # TicketPolicy: siapa boleh melihat/mengubah apa
├── Services/         # TicketService, SlaService, AssignmentService
└── Support/          # BusinessHours: kalkulator jam kerja murni
resources/js/
├── pages/            # Halaman Inertia (Vue SFC)
├── components/       # Komponen UI yang dipakai ulang
├── layouts/          # AppLayout (sidebar, notifikasi)
└── demo/             # Mode demo tanpa server (untuk GitHub Pages)
tests/                # Pest: Unit, Feature, Integration
e2e/                  # Playwright
docs/                 # Semua dokumentasi
```

## Lisensi

[MIT](LICENSE) © 2026 Muhamad Ivan Fadilah
