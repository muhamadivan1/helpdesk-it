# Product Requirements Document: Helpdesk IT

|               |                                          |
| ------------- | ---------------------------------------- |
| Produk        | Helpdesk IT (tiket dukungan IT internal) |
| Versi dokumen | 1.0                                      |
| Pemilik       | Muhamad Ivan Fadilah                     |
| Status        | Disetujui untuk rilis v1.0.0             |

## 1. Latar belakang

Perusahaan fiktif berukuran menengah (sekitar 150 karyawan, 4 staf IT) menerima laporan kendala IT lewat chat pribadi, telepon, dan obrolan di lorong. Kondisi saat ini:

- Laporan tercecer. Tidak ada nomor yang bisa dirujuk dan tidak ada riwayat.
- Pekerjaan menumpuk pada teknisi yang paling sering dihubungi, sementara teknisi lain longgar.
- Manajemen tidak punya angka. Pertanyaan seperti "berapa lama rata-rata masalah selesai?" tidak bisa dijawab.
- Masalah yang sama (VPN, printer, reset password) ditanyakan berulang kali.

## 2. Tujuan dan ukuran keberhasilan

| Tujuan                                | Ukuran (target 3 bulan setelah dipakai)                 |
| ------------------------------------- | ------------------------------------------------------- |
| Semua laporan tercatat di satu tempat | 100% kendala IT punya kode tiket                        |
| Respons lebih cepat dan terukur       | ≥ 85% tiket mendapat respons pertama dalam target SLA   |
| Penyelesaian tepat waktu              | ≥ 80% tiket selesai dalam target SLA                    |
| Beban kerja adil                      | Selisih tiket aktif antar teknisi ≤ 3                   |
| Pelapor puas                          | Rata-rata CSAT ≥ 4,0 dari 5                             |
| Mengurangi pertanyaan berulang        | Artikel basis pengetahuan disarankan saat membuat tiket |

## 3. Persona

| Persona                           | Kebutuhan utama                                                           | Kekhawatiran                                              |
| --------------------------------- | ------------------------------------------------------------------------- | --------------------------------------------------------- |
| **Andi, staf Keuangan (Pelapor)** | Melapor cepat dari laptop atau HP, tahu progresnya tanpa harus bertanya   | Laporan diabaikan, harus menjelaskan ulang                |
| **Dimas, Teknisi**                | Antrean yang jelas dan terurut menurut tenggat, bisa berdiskusi internal  | Tiket menumpuk ke dirinya saja, pelapor tidak menjawab    |
| **Rizky, Admin IT (kepala tim)**  | Memantau kepatuhan SLA, membagi ulang tiket, mengatur kategori dan target | Tidak punya data untuk evaluasi tim dan laporan ke atasan |

## 4. Ruang lingkup

**Termasuk (v1.0):** login berbasis peran, pembuatan dan penanganan tiket, SLA jam kerja, penugasan otomatis, percakapan dan catatan internal, lampiran, basis pengetahuan, rating kepuasan, notifikasi di aplikasi, dashboard, laporan dan ekspor CSV, manajemen pengguna/kategori/SLA, penutupan otomatis.

**Tidak termasuk (kandidat versi berikutnya):** notifikasi email/WhatsApp, pembuatan tiket dari email masuk, SSO kantor (LDAP/Google Workspace), manajemen aset IT, kalender hari libur yang bisa diubah dari UI, eskalasi otomatis ketika SLA hampir lewat.

## 5. Kebutuhan fungsional

| ID   | Kebutuhan                                                                                                    | Peran         | Prioritas |
| ---- | ------------------------------------------------------------------------------------------------------------ | ------------- | --------- |
| F-01 | Login dengan email dan password, akun nonaktif ditolak, percobaan gagal dibatasi                             | Semua         | Wajib     |
| F-02 | Membuat tiket dengan judul, kategori, prioritas, deskripsi, dan maksimal 3 lampiran                          | Pelapor, staf | Wajib     |
| F-03 | Sistem memberi kode unik `TKT-TAHUN-NOMOR`                                                                   | Sistem        | Wajib     |
| F-04 | Sistem menghitung tenggat respons dan penyelesaian dalam jam kerja menurut prioritas                         | Sistem        | Wajib     |
| F-05 | Sistem menugaskan tiket ke teknisi secara otomatis (default kategori, beban paling sedikit, lalu bergiliran) | Sistem        | Wajib     |
| F-06 | Pelapor hanya melihat tiketnya sendiri, staf melihat semua tiket                                             | Semua         | Wajib     |
| F-07 | Membalas tiket dengan lampiran. Staf bisa menulis catatan internal yang tidak terlihat pelapor               | Semua         | Wajib     |
| F-08 | Balasan publik pertama dari staf tercatat sebagai respons pertama dan memindahkan status ke Dikerjakan       | Sistem        | Wajib     |
| F-09 | Mengubah status sesuai alur yang sah. SLA dijeda saat Menunggu Pelapor                                       | Staf, pelapor | Wajib     |
| F-10 | Menugaskan ulang tiket dan mengubah prioritas (tenggat dihitung ulang)                                       | Staf          | Wajib     |
| F-11 | Pelapor menutup tiket yang Selesai dan memberi nilai 1–5, atau membukanya kembali                            | Pelapor       | Wajib     |
| F-12 | Tiket Selesai yang tidak dikonfirmasi ditutup otomatis setelah 3 hari                                        | Sistem        | Wajib     |
| F-13 | Riwayat aktivitas setiap tiket                                                                               | Semua         | Wajib     |
| F-14 | Notifikasi di aplikasi untuk penugasan, balasan, dan perubahan status                                        | Semua         | Wajib     |
| F-15 | Basis pengetahuan: staf menulis artikel Markdown, semua bisa mencari artikel terbit                          | Semua         | Wajib     |
| F-16 | Saran artikel saat pelapor mengetik judul tiket                                                              | Pelapor       | Sebaiknya |
| F-17 | Dashboard berbeda per peran                                                                                  | Semua         | Wajib     |
| F-18 | Laporan periode: volume, kepatuhan SLA, CSAT, per kategori, per teknisi, ekspor CSV                          | Admin         | Wajib     |
| F-19 | Mengelola pengguna, kategori (dengan teknisi default), dan target SLA                                        | Admin         | Wajib     |
| F-20 | Mengganti password sendiri                                                                                   | Semua         | Wajib     |

## 6. Aturan bisnis

| Kode  | Aturan                                                                                                                                          |
| ----- | ----------------------------------------------------------------------------------------------------------------------------------------------- |
| BR-01 | Jam kerja Senin–Jumat 08.00–17.00 WIB (dapat diubah lewat `.env`). Tiket yang dibuat di luar jam kerja mulai dihitung pada jam kerja berikutnya |
| BR-02 | Target SLA bawaan (menit jam kerja): Mendesak 30/240, Tinggi 60/480, Sedang 240/1080, Rendah 480/2700 (respons/penyelesaian)                    |
| BR-03 | Selama status Menunggu Pelapor, waktu tidak dihitung. Saat dilanjutkan, tenggat penyelesaian diperpanjang sebesar durasi jeda (dalam jam kerja) |
| BR-04 | Tiket dianggap "berisiko" bila sisa waktu ≤ 25% dari target, dan "terlambat" bila melewati tenggat                                              |
| BR-05 | Pembatalan hanya oleh pelapor dan hanya ketika tiket masih Baru                                                                                 |
| BR-06 | Penutupan oleh pelapor hanya dari status Selesai. Penilaian diberikan sekali, saat tiket Selesai atau sudah Ditutup                             |
| BR-07 | Kategori yang sudah dipakai tiket tidak bisa dihapus (bisa dinonaktifkan)                                                                       |
| BR-08 | Admin tidak bisa menurunkan peran atau menonaktifkan akunnya sendiri                                                                            |

## 7. Kebutuhan non-fungsional

| Aspek        | Kebutuhan                                                                                                                                                       |
| ------------ | --------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| Keamanan     | Password di-hash bcrypt, CSRF, pembatasan login, otorisasi di server untuk setiap aksi, lampiran di penyimpanan privat, perlindungan formula injection pada CSV |
| Kinerja      | Halaman daftar memakai paginasi (15 baris) dan eager loading. Pencarian artikel memakai indeks FULLTEXT                                                         |
| Ketersediaan | Satu kontainer aplikasi + MySQL. Data tidak hilang saat kontainer dibuat ulang (volume)                                                                         |
| Kegunaan     | Bahasa Indonesia, responsif sampai layar 360 px, pesan validasi jelas                                                                                           |
| Kualitas     | Semua tes otomatis lulus di CI sebelum merge. Gaya kode dicek Pint, ESLint, Prettier, vue-tsc                                                                   |
| Keterlacakan | Setiap perubahan pada tiket tercatat di riwayat aktivitas                                                                                                       |

## 8. Kriteria penerimaan (contoh, format Given-When-Then)

1. **Given** pelapor membuat tiket prioritas Tinggi pada Jumat 16.30, **when** tiket tersimpan, **then** tenggat respons adalah Senin 08.30 dan tiket sudah ditugaskan ke seorang teknisi.
2. **Given** tiket berstatus Dikerjakan, **when** teknisi mengubahnya ke Menunggu Pelapor selama 2 jam kerja lalu pelapor membalas, **then** status kembali Dikerjakan dan tenggat penyelesaian mundur 2 jam kerja.
3. **Given** teknisi menulis catatan internal, **when** pelapor membuka tiket, **then** catatan itu dan lampirannya tidak terlihat dan tidak bisa diunduh.
4. **Given** tiga teknisi dengan beban sama, **when** tiga tiket baru masuk, **then** masing-masing teknisi menerima satu tiket.
5. **Given** tiket Selesai lebih dari 3 hari, **when** penjadwal berjalan, **then** tiket menjadi Ditutup dan pelapor menerima notifikasi.

Seluruh kriteria di atas diuji otomatis (lihat [TESTING.md](TESTING.md)).
