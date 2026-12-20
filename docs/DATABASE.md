# Database

MySQL 8.0, engine InnoDB, charset `utf8mb4`. Skema dibuat lewat migrasi Laravel di `database/migrations`.

## ERD

```mermaid
erDiagram
    users ||--o{ tickets : "melapor (requester_id)"
    users ||--o{ tickets : "menangani (assignee_id)"
    users ||--o{ ticket_comments : menulis
    users ||--o{ ticket_attachments : mengunggah
    users ||--o{ ticket_activities : melakukan
    users ||--o{ articles : menulis
    users ||--o{ categories : "teknisi default"
    users ||--o{ notifications : menerima
    categories ||--o{ tickets : mengelompokkan
    categories ||--o{ articles : mengelompokkan
    tickets ||--o{ ticket_comments : memiliki
    tickets ||--o{ ticket_attachments : memiliki
    tickets ||--o{ ticket_activities : "riwayat"
    ticket_comments ||--o{ ticket_attachments : melampirkan

    users {
        bigint id PK
        string name
        string email UK
        string password
        string role "requester | agent | admin"
        string department
        string phone
        boolean is_active
    }
    categories {
        bigint id PK
        string name UK
        string description
        bigint default_agent_id FK
        boolean is_active
    }
    sla_policies {
        bigint id PK
        string priority UK
        int response_minutes
        int resolution_minutes
    }
    tickets {
        bigint id PK
        string code UK "TKT-2026-00042"
        string title
        text description
        bigint category_id FK
        string priority
        string status
        bigint requester_id FK
        bigint assignee_id FK
        datetime first_response_due_at
        datetime resolution_due_at
        datetime first_responded_at
        datetime sla_paused_at
        int sla_paused_minutes
        datetime resolved_at
        datetime closed_at
        tinyint satisfaction_rating
        string satisfaction_comment
    }
    ticket_comments {
        bigint id PK
        bigint ticket_id FK
        bigint user_id FK
        text body
        boolean is_internal
    }
    ticket_attachments {
        bigint id PK
        bigint ticket_id FK
        bigint comment_id FK
        bigint user_id FK
        string original_name
        string path
        string mime_type
        int size
    }
    ticket_activities {
        bigint id PK
        bigint ticket_id FK
        bigint user_id FK
        string type
        json properties
        timestamp created_at
    }
    articles {
        bigint id PK
        string title
        string slug UK
        bigint category_id FK
        bigint author_id FK
        text body "Markdown"
        boolean is_published
        int views
    }
    notifications {
        uuid id PK
        string type
        string notifiable_type
        bigint notifiable_id
        json data
        timestamp read_at
    }
```

`sla_policies` berdiri sendiri dan dihubungkan ke tiket lewat nilai `priority`.

## Kamus data

### `users`

| Kolom        | Tipe                | Keterangan                                                                        |
| ------------ | ------------------- | --------------------------------------------------------------------------------- |
| `id`         | BIGINT PK           |                                                                                   |
| `name`       | VARCHAR(255)        | Nama lengkap                                                                      |
| `email`      | VARCHAR(255) UNIQUE | Dipakai untuk login                                                               |
| `password`   | VARCHAR(255)        | Hash bcrypt (cast `hashed`)                                                       |
| `role`       | VARCHAR(20), indeks | `requester` (Pelapor), `agent` (Teknisi), `admin` (Admin IT). Cast ke enum `Role` |
| `department` | VARCHAR(80) NULL    | Divisi pelapor                                                                    |
| `phone`      | VARCHAR(30) NULL    |                                                                                   |
| `is_active`  | BOOLEAN             | Akun nonaktif tidak bisa login dan tidak menerima tiket                           |

### `categories`

| Kolom              | Tipe                                  | Keterangan                                        |
| ------------------ | ------------------------------------- | ------------------------------------------------- |
| `name`             | VARCHAR(80) UNIQUE                    | Contoh: Jaringan & Internet                       |
| `description`      | VARCHAR(255) NULL                     |                                                   |
| `default_agent_id` | FK `users` NULL, `ON DELETE SET NULL` | Teknisi yang otomatis menerima tiket kategori ini |
| `is_active`        | BOOLEAN                               | Kategori nonaktif tidak muncul di form tiket baru |

### `sla_policies`

| Kolom                | Tipe               | Keterangan                              |
| -------------------- | ------------------ | --------------------------------------- |
| `priority`           | VARCHAR(10) UNIQUE | `low`, `medium`, `high`, `urgent`       |
| `response_minutes`   | INT UNSIGNED       | Target respons pertama, menit jam kerja |
| `resolution_minutes` | INT UNSIGNED       | Target penyelesaian, menit jam kerja    |

### `tickets`

| Kolom                       | Tipe                        | Keterangan                                       |
| --------------------------- | --------------------------- | ------------------------------------------------ |
| `code`                      | VARCHAR(20) UNIQUE          | `TKT-{tahun}-{id 5 digit}`, diisi setelah insert |
| `title`                     | VARCHAR(150)                |                                                  |
| `description`               | TEXT                        |                                                  |
| `category_id`               | FK `categories`, `RESTRICT` | Kategori tidak bisa dihapus bila dipakai         |
| `priority`                  | VARCHAR(10), indeks         | Enum `TicketPriority`                            |
| `status`                    | VARCHAR(20), indeks         | Enum `TicketStatus`                              |
| `requester_id`              | FK `users`, `RESTRICT`      | Pelapor                                          |
| `assignee_id`               | FK `users` NULL, `SET NULL` | Teknisi penanggung jawab                         |
| `first_response_due_at`     | DATETIME                    | Tenggat respons pertama                          |
| `resolution_due_at`         | DATETIME                    | Tenggat penyelesaian, bergeser bila SLA dijeda   |
| `first_responded_at`        | DATETIME NULL               | Waktu balasan publik pertama dari staf           |
| `sla_paused_at`             | DATETIME NULL               | Terisi selama status Menunggu Pelapor            |
| `sla_paused_minutes`        | INT UNSIGNED                | Total menit jam kerja yang dijeda                |
| `resolved_at` / `closed_at` | DATETIME NULL               | Waktu selesai dan ditutup                        |
| `satisfaction_rating`       | TINYINT NULL                | 1–5                                              |
| `satisfaction_comment`      | VARCHAR(500) NULL           |                                                  |

Indeks gabungan `(assignee_id, status)` dan `(requester_id, status)` mendukung query antrean teknisi dan "tiket saya".

### `ticket_comments`

| Kolom         | Tipe           | Keterangan                                          |
| ------------- | -------------- | --------------------------------------------------- |
| `ticket_id`   | FK, `CASCADE`  |                                                     |
| `user_id`     | FK, `RESTRICT` | Penulis                                             |
| `body`        | TEXT           |                                                     |
| `is_internal` | BOOLEAN        | `true` = catatan internal, tidak dikirim ke pelapor |

### `ticket_attachments`

| Kolom               | Tipe               | Keterangan                                     |
| ------------------- | ------------------ | ---------------------------------------------- |
| `ticket_id`         | FK, `CASCADE`      |                                                |
| `comment_id`        | FK NULL, `CASCADE` | NULL = lampiran saat tiket dibuat              |
| `original_name`     | VARCHAR(200)       | Nama asli untuk ditampilkan                    |
| `path`              | VARCHAR(255)       | Lokasi di disk privat, disembunyikan dari JSON |
| `mime_type`, `size` |                    | Hasil deteksi server, bukan dari klien         |

### `ticket_activities`

Log append-only (tanpa `updated_at`). `type` contohnya `created`, `assigned`, `status_changed`, `priority_changed`, `commented`, `rated`. Detail perubahan disimpan di `properties` (JSON), misalnya `{"from":"open","to":"in_progress"}`.

### `articles`

| Kolom          | Tipe                      | Keterangan                                 |
| -------------- | ------------------------- | ------------------------------------------ |
| `slug`         | VARCHAR(170) UNIQUE       | Dibuat otomatis dari judul, dipakai di URL |
| `body`         | TEXT                      | Markdown                                   |
| `is_published` | BOOLEAN                   | Draf hanya terlihat oleh staf              |
| `views`        | INT UNSIGNED              | Bertambah saat dibuka                      |
| Indeks         | FULLTEXT(`title`, `body`) | Untuk pencarian dan saran artikel          |

### Tabel bawaan Laravel

`notifications` (notifikasi database), `sessions`, `cache`, `jobs`, `password_reset_tokens`.

## Data contoh (seeder)

`php artisan migrate:fresh --seed` membuat:

- 4 staf (1 admin, 3 teknisi) dan 8 pelapor dari berbagai divisi;
- 6 kategori, dua di antaranya punya teknisi default;
- 4 kebijakan SLA;
- 8 artikel basis pengetahuan dalam Markdown;
- sekitar 60 tiket selama 30 hari terakhir dengan deskripsi realistis. Tiket dibuat lewat `TicketService` (bukan insert langsung) sehingga SLA, penugasan, riwayat, dan notifikasi terbentuk seperti pemakaian nyata.
