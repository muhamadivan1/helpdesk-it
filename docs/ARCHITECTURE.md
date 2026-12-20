# Arsitektur

## 1. Gambaran besar

Helpdesk IT adalah **monolith modern**: satu aplikasi Laravel yang melayani halaman Vue lewat **Inertia.js**. Tidak ada REST API terpisah dan tidak ada SPA yang berdiri sendiri. Controller Laravel mengembalikan `Inertia::render('Tickets/Show', $props)`, lalu Inertia di browser menampilkan komponen Vue yang sesuai dengan props tersebut. Navigasi berikutnya berjalan lewat XHR, jadi terasa seperti SPA, tetapi routing, otorisasi, dan validasi tetap di server.

Alasan memilih pola ini ada di [ADR-0001](adr/0001-monolith-laravel-inertia.md).

```mermaid
flowchart TB
    subgraph Client["Browser"]
        V[Halaman Vue 3 + TypeScript]
        I[Inertia client]
        Z[Ziggy route helper]
    end
    subgraph Server["Laravel 13 (PHP 8.3)"]
        MW[Middleware<br/>auth, role, HandleInertiaRequests]
        FR[Form Request<br/>validasi + pesan Bahasa Indonesia]
        CT[Controller tipis]
        PO[TicketPolicy]
        SV[Service layer]
        BH[BusinessHours]
        EL[Eloquent model]
        NT[Notification database]
        CMD[Command tickets:auto-close]
    end
    DB[(MySQL 8)]
    FS[(Disk privat<br/>storage/app/private)]

    V --> I -->|XHR + header X-Inertia| MW --> CT
    CT --> FR
    CT --> PO
    CT --> SV
    SV --> BH
    SV --> EL --> DB
    SV --> NT --> DB
    SV --> FS
    CMD --> SV
    CT -->|JSON halaman: component + props| I
    Z -.->|nama rute| V
```

## 2. Lapisan dan tanggung jawab

| Lapisan      | Lokasi                                       | Tanggung jawab                                                                 | Contoh                                                                           |
| ------------ | -------------------------------------------- | ------------------------------------------------------------------------------ | -------------------------------------------------------------------------------- |
| Routing      | `routes/web.php`                             | Memetakan URL ke controller, mengelompokkan middleware per peran               | `Route::middleware('role:admin')`                                                |
| Middleware   | `app/Http/Middleware`                        | Autentikasi, cek peran, berbagi props global (user, jumlah notifikasi, flash)  | `EnsureRole`, `HandleInertiaRequests`                                            |
| Form Request | `app/Http/Requests`                          | Validasi input dan normalisasi                                                 | `StoreTicketRequest` membatasi tipe dan ukuran lampiran                          |
| Controller   | `app/Http/Controllers`                       | Tipis: ambil input tervalidasi, panggil Policy dan Service, kembalikan halaman | `TicketActionController@status`                                                  |
| Policy       | `app/Policies/TicketPolicy.php`              | Satu tempat untuk aturan "siapa boleh apa"                                     | Pelapor hanya boleh membatalkan tiket miliknya yang masih Baru                   |
| Service      | `app/Services`                               | Logika bisnis dan transaksi database                                           | `TicketService::changeStatus` menjeda SLA, mencatat riwayat, mengirim notifikasi |
| Domain murni | `app/Support/BusinessHours.php`, `app/Enums` | Aturan tanpa ketergantungan framework, mudah diuji unit                        | Penambahan menit jam kerja, state machine status                                 |
| Model        | `app/Models`                                 | Relasi, cast enum, scope query                                                 | `Ticket::visibleTo($user)`, `Article::search($q)`                                |
| Resource     | `app/Http/Resources/TicketResource.php`      | Bentuk data yang dikirim ke Vue (termasuk status SLA siap pakai)               | `sla.resolution.status = 'at_risk'`                                              |
| Halaman Vue  | `resources/js/pages`                         | Tampilan dan interaksi                                                         | `Tickets/Show.vue`                                                               |

Prinsip yang dipegang: **controller tidak berisi aturan bisnis**. Aturan bisnis ada di Service dan Policy sehingga command penjadwal, seeder, dan tes memakai jalur yang sama dengan pengguna.

## 3. Komponen domain inti

### 3.1 State machine status

`App\Enums\TicketStatus` menyimpan daftar transisi yang sah. Service menolak transisi lain dengan `ValidationException`, sementara Policy menambah aturan peran (misalnya pembatalan hanya oleh pelapor).

```mermaid
stateDiagram-v2
    [*] --> open: tiket dibuat
    open --> in_progress
    open --> waiting_user
    open --> resolved
    open --> cancelled: pelapor batalkan
    in_progress --> waiting_user: minta info (SLA dijeda)
    waiting_user --> in_progress: pelapor membalas (SLA lanjut)
    in_progress --> resolved
    waiting_user --> resolved
    resolved --> closed: pelapor konfirmasi / otomatis 3 hari
    resolved --> in_progress: dibuka ulang
    closed --> [*]
    cancelled --> [*]
```

### 3.2 SLA jam kerja

- `BusinessHours::addMinutes($start, $minutes)` menambah menit hanya di dalam jam kerja dan melompati akhir pekan serta hari libur.
- `SlaService::dueDates()` memakai target dari tabel `sla_policies` (dengan cadangan dari `config/helpdesk.php`).
- `SlaService::pause()` menyimpan `sla_paused_at`. `resume()` menghitung durasi jeda dalam jam kerja, menambahkannya ke `sla_paused_minutes`, lalu menggeser `resolution_due_at`.
- `SlaService::state()` mengembalikan `met`, `breached`, `at_risk`, `on_track`, atau `paused` untuk ditampilkan sebagai badge.

Detail keputusan: [ADR-0002](adr/0002-sla-dalam-jam-kerja.md).

### 3.3 Penugasan otomatis

`AssignmentService::pickAgent()` memilih teknisi dengan urutan:

1. teknisi default kategori bila diatur dan masih aktif;
2. teknisi aktif dengan tiket aktif paling sedikit;
3. bila sama, yang paling lama tidak menerima tiket (round-robin);
4. bila masih sama, id terkecil (deterministik untuk tes).

### 3.4 Basis pengetahuan dan saran artikel

Artikel disimpan sebagai Markdown, HTML mentah dibuang sebelum dirender. Pencarian memakai `MATCH ... AGAINST` mode boolean pada indeks FULLTEXT `title, body`, dengan cadangan `LIKE` bila kata kunci terlalu pendek. Halaman Buat Tiket memanggil partial reload Inertia (`only: ['suggestions']`) setiap judul berubah. Lihat [ADR-0003](adr/0003-pencarian-fulltext-mysql.md).

## 4. Alur request: membalas tiket

```mermaid
sequenceDiagram
    autonumber
    actor T as Teknisi
    participant V as Tickets/Show.vue
    participant C as TicketActionController
    participant P as TicketPolicy
    participant S as TicketService
    participant D as MySQL
    T->>V: tulis balasan, klik Kirim
    V->>C: POST /tickets/{id}/comments (multipart)
    C->>C: StoreCommentRequest memvalidasi
    C->>P: authorize('comment', ticket)
    P-->>C: diizinkan
    C->>S: addComment(ticket, user, body, internal, files)
    S->>D: BEGIN, insert comment + attachments
    alt balasan publik pertama dari staf
        S->>D: set first_responded_at, status open→in_progress
    end
    S->>D: insert activity, COMMIT
    S-->>C: komentar tersimpan
    S->>D: notifikasi untuk pelapor
    C-->>V: redirect back + flash "Balasan terkirim"
    V-->>T: halaman diperbarui tanpa reload penuh
```

## 5. Struktur folder

```text
app/
├── Console/Commands/      AutoCloseResolvedTickets, ExportDemoSnapshot
├── Enums/                 Role, TicketStatus, TicketPriority
├── Http/
│   ├── Controllers/       Auth, Ticket, TicketAction, Article, Report, Admin/*
│   ├── Middleware/        EnsureRole, HandleInertiaRequests
│   ├── Requests/          StoreTicketRequest, StoreCommentRequest, ...
│   └── Resources/         TicketResource
├── Models/                User, Ticket, TicketComment, TicketAttachment, TicketActivity, Category, SlaPolicy, Article
├── Notifications/         TicketNotification
├── Policies/              TicketPolicy
├── Services/              TicketService, SlaService, AssignmentService
└── Support/               BusinessHours
config/helpdesk.php        Jam kerja, SLA bawaan, batas lampiran, ambang "berisiko"
database/                  Migrasi, factory, seeder data realistis
resources/js/
├── pages/                 Halaman Inertia
├── components/            Badge, Card, Modal, TicketTable, ...
├── layouts/AppLayout.vue  Sidebar, notifikasi, toast
├── lib/format.ts          Format tanggal dan durasi Indonesia
└── demo/                  Server tiruan di browser untuk mode demo
routes/web.php, console.php
tests/                     Pest (Unit, Feature, Integration)
e2e/                       Playwright
docker/                    Konfigurasi Nginx, Supervisor, entrypoint
```

## 6. Mode demo (tanpa server)

Untuk portofolio, aplikasi juga bisa dibangun menjadi **satu file HTML** (`npm run build:demo`) yang memakai halaman Vue yang sama persis. Bedanya hanya pada "server": `resources/js/demo/server.ts` meniru controller Laravel dan dipasang sebagai HTTP client Inertia, sedangkan data awalnya diekspor dari database asli (`php artisan demo:export`). Lihat [ADR-0004](adr/0004-mode-demo-tanpa-server.md).

## 7. Deployment

```mermaid
flowchart LR
    U[Pengguna] -->|HTTP :8080| N
    subgraph app["Kontainer app"]
        N[Nginx] -->|FastCGI| F[PHP-FPM<br/>Laravel]
        SC[schedule:work] --> F
        SUP[Supervisor] -.mengelola.-> N & F & SC
    end
    F --> M[(Kontainer mysql:8.0<br/>volume mysql)]
    F --> ST[(volume storage)]
```

Detail ada di [DEPLOYMENT.md](DEPLOYMENT.md).
