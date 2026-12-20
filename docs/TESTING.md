# Strategi dan Hasil Testing

## 1. Piramida tes

| Lapisan            | Alat                            | Jumlah | Database                         | Yang diuji                                                        |
| ------------------ | ------------------------------- | ------ | -------------------------------- | ----------------------------------------------------------------- |
| Unit (PHP)         | Pest 4                          | 10     | Tidak ada                        | `BusinessHours`, state machine `TicketStatus`                     |
| Feature (PHP)      | Pest 4 + `RefreshDatabase`      | 44     | MySQL `helpdesk_test`            | Request HTTP lengkap: validasi, otorisasi, Service, props Inertia |
| Integration (PHP)  | Pest 4 + `DatabaseTruncation`   | 5      | MySQL `helpdesk_test`            | Basis pengetahuan dengan indeks FULLTEXT sungguhan                |
| Unit/komponen (JS) | Vitest + Vue Test Utils + jsdom | 14     | Tidak ada                        | Fungsi format, badge SLA dan status, port jam kerja mode demo     |
| End-to-end         | Playwright (Chromium)           | 6      | MySQL `helpdesk` (di-seed ulang) | Alur nyata di browser terhadap `php artisan serve`                |

Total **79 tes otomatis**. Ditambah pemeriksaan statis: Laravel Pint, ESLint, Prettier, dan `vue-tsc`.

### Mengapa tes Feature memakai MySQL, bukan SQLite

Aplikasi memakai fitur khas MySQL (`MATCH ... AGAINST`, `FIELD()` untuk urutan prioritas). Menjalankan tes di SQLite akan melewatkan bug yang hanya muncul di MySQL. Jadi tes berjalan di MySQL yang sama dengan produksi, baik lokal maupun di GitHub Actions (service container `mysql:8.0`).

### Mengapa ada suite Integration terpisah

`RefreshDatabase` membungkus setiap tes dalam transaksi yang di-rollback. Indeks FULLTEXT InnoDB tidak membaca data yang belum di-commit, sehingga pencarian artikel selalu kosong. Suite `Integration` memakai `DatabaseTruncation`: data di-commit sungguhan, lalu tabel dikosongkan setelah tes. Lihat [ADR-0003](adr/0003-pencarian-fulltext-mysql.md).

### Waktu dibekukan

SLA bergantung pada jam dan hari. Helper `freezeAt('2026-12-18 15:00')` di `tests/Pest.php` memakai `Carbon::setTestNow` sehingga hasil tes sama kapan pun dijalankan (termasuk akhir pekan).

## 2. Daftar skenario

### Unit: `BusinessHoursTest`, `TicketStatusTest`

- menambah menit dalam hari yang sama
- melanjutkan sisa waktu ke hari kerja berikutnya
- mulai menghitung pada jam kerja bila tiket dibuat di luar jam kerja
- melewati hari libur
- tepat di jam tutup kantor tetap di hari yang sama
- menghitung menit jam kerja di antara dua waktu
- menolak konfigurasi jam kerja yang tidak masuk akal
- mengizinkan alur normal tiket, menolak lompatan status yang tidak valid, menandai status aktif

### Feature: autentikasi (`AuthTest`)

- tamu diarahkan ke login, login berhasil, password salah memberi pesan umum
- akun nonaktif ditolak, dikunci sementara setelah 5 kali gagal
- logout mengakhiri sesi, mengganti password sendiri

### Feature: siklus hidup tiket (`TicketLifecycleTest`)

- membuat tiket dengan kode, SLA jam kerja, dan penugasan otomatis
- pesan validasi dalam Bahasa Indonesia
- teknisi default kategori, beban paling sedikit, dan round-robin bila beban sama
- respons pertama tercatat dan status pindah ke Dikerjakan saat teknisi membalas
- catatan internal bukan respons pertama dan tidak terlihat pelapor, pelapor tidak bisa membuat catatan internal
- SLA dijeda saat Menunggu Pelapor dan tenggat diperpanjang saat dilanjutkan
- tenggat dihitung ulang saat prioritas diubah
- alur lengkap sampai pelapor menutup dan memberi nilai, pelapor membuka ulang
- perubahan status yang tidak sesuai peran atau alur ditolak
- lampiran disimpan privat, hanya bisa diunduh pihak berhak, file berbahaya ditolak
- penutupan otomatis tiket Selesai yang tidak dikonfirmasi (termasuk notifikasi ke pelapor)

### Feature: hak akses (`AccessControlTest`)

- pelapor hanya melihat tiketnya, teknisi melihat semua dan bisa memfilter
- pencarian berdasarkan kode atau judul
- pelapor tidak bisa menugaskan atau mengubah prioritas
- tiket hanya bisa ditugaskan ke staf aktif
- lampiran catatan internal tidak bisa diunduh pelapor
- empat halaman admin hanya untuk Admin IT (dataset)

### Feature: administrasi (`AdminTest`)

- admin menambah pengguna yang langsung bisa login
- email ganda dan password lemah ditolak
- admin tidak bisa menurunkan peran atau menonaktifkan akunnya sendiri
- kategori yang sudah dipakai tidak bisa dihapus
- kebijakan SLA bisa diubah dan target yang tidak masuk akal ditolak

### Feature: dashboard dan laporan (`DashboardAndReportTest`)

- dashboard per peran (pelapor, teknisi dengan hitungan lewat SLA, admin)
- laporan menghitung kepatuhan SLA dan bisa diekspor CSV
- notifikasi masuk ke pelapor saat teknisi membalas
- tiket selesai tidak lagi dihitung aktif

### Integration: basis pengetahuan (`KnowledgeBaseTest`)

- pelapor hanya melihat artikel terbit dan bisa mencari
- artikel draf tidak bisa dibuka pelapor
- teknisi menulis artikel dengan slug otomatis dan HTML mentah dibuang
- pelapor tidak bisa menulis artikel
- saran artikel saat membuat tiket (partial reload Inertia)

### Vitest

- `format.test.ts`: durasi menit jam kerja, ukuran file, inisial nama, dan waktu relatif dalam Bahasa Indonesia
- `badges.test.ts`: `SlaBadge` (lewat SLA, hampir terlambat, tanpa SLA) dan `StatusBadge`
- `demo-business-hours.test.ts`: port TypeScript jam kerja memberi hasil yang sama dengan versi PHP, dan URL mode demo bisa dibaca ulang

### Playwright (E2E)

- siklus hidup tiket dari dibuat pelapor, dibalas dan diselesaikan teknisi, sampai ditutup dan dinilai pelapor
- catatan internal tidak terlihat oleh pelapor
- password salah menampilkan pesan error
- menu Admin IT hanya muncul untuk admin
- pencarian basis pengetahuan
- admin melihat laporan dan tautan ekspor CSV

## 3. Hasil terakhir

Dijalankan pada 20 Desember 2026, PHP 8.3, MySQL 8.0.46, Node 22, Chromium.

| Perintah                                      | Hasil                    |
| --------------------------------------------- | ------------------------ |
| `vendor/bin/pest`                             | 59 lulus (325 assertion) |
| `npm test`                                    | 14 lulus                 |
| `npx playwright test`                         | 6 lulus                  |
| `vendor/bin/pint --test`                      | Lulus                    |
| `npm run lint` / `format:check` / `typecheck` | Bersih                   |

Cakupan kode (coverage) belum diukur karena lingkungan pengembangan tidak memasang Xdebug atau PCOV. Untuk mengukurnya: pasang PCOV lalu jalankan `vendor/bin/pest --coverage`.

## 4. Cara menjalankan

```bash
# Sekali saja: database untuk tes
mysql -uroot -e "CREATE DATABASE helpdesk_test; GRANT ALL ON helpdesk_test.* TO 'helpdesk'@'localhost';"

vendor/bin/pest                       # semua tes PHP
vendor/bin/pest --testsuite=Unit      # hanya unit
vendor/bin/pest --filter="SLA"        # berdasarkan nama
npm test                              # Vitest
npm run build && npx playwright test  # E2E (menjalankan migrate:fresh --seed pada DB helpdesk)
```

Di CI, semua langkah di atas berjalan otomatis pada setiap push dan pull request (`.github/workflows/ci.yml`).
