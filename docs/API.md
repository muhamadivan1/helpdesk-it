# Rute dan Endpoint

Aplikasi memakai Inertia, jadi rute di bawah ini adalah **rute web** (bukan REST API JSON publik). Request GET mengembalikan halaman Inertia: HTML pada kunjungan pertama, JSON `{component, props, url, version}` pada navigasi berikutnya (header `X-Inertia: true`). Request POST/PUT/PATCH/DELETE mengembalikan redirect dan pesan flash, atau error validasi `422` yang ditampilkan di form.

Semua request yang mengubah data membutuhkan token CSRF (ditangani otomatis oleh Inertia lewat cookie `XSRF-TOKEN`). Di frontend, URL dibuat dengan helper Ziggy, misalnya `route('tickets.show', ticket.id)`, sehingga tidak ada URL yang ditulis manual.

Daftar lengkap bisa dicetak dengan `php artisan route:list --except-vendor` (37 rute).

## Legenda peran

**P** = Pelapor, **T** = Teknisi, **A** = Admin IT, **Tamu** = belum login.

## Autentikasi dan profil

| Method | URI                 | Nama rute          | Peran | Keterangan                                                                     |
| ------ | ------------------- | ------------------ | ----- | ------------------------------------------------------------------------------ |
| GET    | `/login`            | `login`            | Tamu  | Halaman login                                                                  |
| POST   | `/login`            | `login.store`      | Tamu  | Body: `email`, `password`, `remember`. Dibatasi 5 percobaan gagal per email+IP |
| POST   | `/logout`           | `logout`           | P T A | Mengakhiri sesi                                                                |
| GET    | `/profile`          | `profile.edit`     | P T A | Profil sendiri                                                                 |
| PUT    | `/profile/password` | `profile.password` | P T A | Body: `current_password`, `password`, `password_confirmation`                  |

## Dashboard dan notifikasi

| Method | URI                       | Nama rute                | Peran | Keterangan                          |
| ------ | ------------------------- | ------------------------ | ----- | ----------------------------------- |
| GET    | `/`                       | `dashboard`              | P T A | Isi menyesuaikan peran              |
| GET    | `/notifications`          | `notifications.index`    | P T A | 20 per halaman                      |
| POST   | `/notifications/read-all` | `notifications.read-all` | P T A | Tandai semua dibaca                 |
| GET    | `/notifications/{id}`     | `notifications.open`     | P T A | Tandai dibaca lalu arahkan ke tiket |

## Tiket

| Method | URI                          | Nama rute          | Peran        | Keterangan                                                                                                                                                                                                                                                 |
| ------ | ---------------------------- | ------------------ | ------------ | ---------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| GET    | `/tickets`                   | `tickets.index`    | P T A        | Query: `q` (kode atau judul), `status` (`active` default, `all`, atau nilai status), `priority`, `category`, `assignee` (`me` atau `unassigned`, staf saja). Tiket aktif diurutkan menurut prioritas lalu tenggat terdekat. Pelapor hanya melihat tiketnya |
| GET    | `/tickets/create`            | `tickets.create`   | P T A        | Prop opsional `suggestions` (maks. 5 artikel) dimuat lewat partial reload `?q=<judul>`                                                                                                                                                                     |
| POST   | `/tickets`                   | `tickets.store`    | P T A        | Multipart: `title`, `category_id`, `priority`, `description`, `attachments[]` (≤ 3 file, ≤ 5 MB)                                                                                                                                                           |
| GET    | `/tickets/{ticket}`          | `tickets.show`     | Pemilik, T A | Catatan internal hanya disertakan untuk staf                                                                                                                                                                                                               |
| POST   | `/tickets/{ticket}/comments` | `tickets.comment`  | Pemilik, T A | `body`, `is_internal` (staf saja), `attachments[]`                                                                                                                                                                                                         |
| PATCH  | `/tickets/{ticket}/status`   | `tickets.status`   | Lihat aturan | `status`. Transisi dicek enum + Policy                                                                                                                                                                                                                     |
| PATCH  | `/tickets/{ticket}/assignee` | `tickets.assign`   | T A          | `assignee_id` (staf aktif)                                                                                                                                                                                                                                 |
| PATCH  | `/tickets/{ticket}/priority` | `tickets.priority` | T A          | `priority`. Tenggat dihitung ulang                                                                                                                                                                                                                         |
| POST   | `/tickets/{ticket}/rating`   | `tickets.rate`     | Pemilik      | `rating` 1–5, `comment`. Tiket berstatus Selesai atau Ditutup dan belum pernah dinilai                                                                                                                                                                     |
| GET    | `/attachments/{attachment}`  | `attachments.show` | Pihak berhak | Unduh lampiran. Lampiran di catatan internal → 403 untuk pelapor                                                                                                                                                                                           |

Aturan perubahan status:

| Dari → Ke                         | Pelapor (pemilik) | Staf  |
| --------------------------------- | ----------------- | ----- |
| Baru → Dibatalkan                 | Ya                | Tidak |
| Selesai → Ditutup                 | Ya                | Ya    |
| Selesai → Dikerjakan (buka ulang) | Ya                | Ya    |
| Transisi lain yang sah            | Tidak             | Ya    |

## Basis pengetahuan

| Method | URI                  | Nama rute    | Peran | Keterangan                                                   |
| ------ | -------------------- | ------------ | ----- | ------------------------------------------------------------ |
| GET    | `/kb`                | `kb.index`   | P T A | Query: `q`, `category`. Pelapor hanya melihat artikel terbit |
| GET    | `/kb/{article:slug}` | `kb.show`    | P T A | Draf → 404 untuk pelapor                                     |
| GET    | `/kb/create`         | `kb.create`  | T A   |                                                              |
| POST   | `/kb`                | `kb.store`   | T A   | `title`, `category_id`, `body` (Markdown), `is_published`    |
| GET    | `/kb/{article}/edit` | `kb.edit`    | T A   |                                                              |
| PUT    | `/kb/{article}`      | `kb.update`  | T A   |                                                              |
| DELETE | `/kb/{article}`      | `kb.destroy` | T A   |                                                              |

## Laporan dan administrasi

| Method | URI                            | Nama rute                  | Peran | Keterangan                                                                                                       |
| ------ | ------------------------------ | -------------------------- | ----- | ---------------------------------------------------------------------------------------------------------------- |
| GET    | `/reports`                     | `reports.index`            | A     | Query: `from`, `to` (default 30 hari terakhir)                                                                   |
| GET    | `/reports/export`              | `reports.export`           | A     | CSV (UTF-8 BOM, aman dari formula injection)                                                                     |
| GET    | `/admin/users`                 | `admin.users.index`        | A     | Query: `q`, `role`                                                                                               |
| POST   | `/admin/users`                 | `admin.users.store`        | A     | `name`, `email`, `role`, `department`, `phone`, `is_active`, `password` (min. 8, huruf + angka)                  |
| PUT    | `/admin/users/{user}`          | `admin.users.update`       | A     | Password opsional saat ubah                                                                                      |
| GET    | `/admin/categories`            | `admin.categories.index`   | A     |                                                                                                                  |
| POST   | `/admin/categories`            | `admin.categories.store`   | A     | `name`, `description`, `default_agent_id`, `is_active`                                                           |
| PUT    | `/admin/categories/{category}` | `admin.categories.update`  | A     |                                                                                                                  |
| DELETE | `/admin/categories/{category}` | `admin.categories.destroy` | A     | Ditolak bila kategori sudah dipakai tiket                                                                        |
| GET    | `/admin/sla`                   | `admin.sla.index`          | A     |                                                                                                                  |
| PUT    | `/admin/sla`                   | `admin.sla.update`         | A     | `policies[]` berisi `priority`, `response_minutes` (5–10.000), `resolution_minutes` (15–50.000, harus ≥ respons) |

## Command Artisan

| Perintah                         | Jadwal            | Keterangan                                                                               |
| -------------------------------- | ----------------- | ---------------------------------------------------------------------------------------- |
| `php artisan tickets:auto-close` | Setiap hari 01.00 | Menutup tiket Selesai yang tidak dikonfirmasi selama `HELPDESK_AUTO_CLOSE_DAYS` (3) hari |
| `php artisan demo:export [path]` | Manual            | Mengekspor data ke `resources/js/demo/snapshot.json` untuk mode demo                     |
| `php artisan ziggy:generate`     | Manual            | Menulis ulang daftar rute untuk mode demo bila rute berubah                              |
