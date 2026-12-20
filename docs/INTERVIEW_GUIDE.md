# Panduan Menjelaskan Proyek Saat Wawancara

## 1. Pitch 30 detik

> "Saya membangun Helpdesk IT, aplikasi tiket dukungan IT untuk perusahaan, dengan Laravel 13, Vue 3 dan Inertia, serta MySQL. Masalah yang saya selesaikan: laporan IT yang tercecer di chat, pembagian kerja yang tidak adil, dan tidak adanya data kinerja. Bagian yang paling menarik secara teknis adalah perhitungan SLA dalam jam kerja yang bisa dijeda saat menunggu pelapor, dan penugasan otomatis berdasarkan beban kerja. Aplikasinya punya 59 tes Pest di MySQL sungguhan, ditambah Vitest dan Playwright, dan jalan di CI GitHub Actions."

## 2. Pitch 2 menit (alur cerita)

1. **Masalah**: kantor dengan 4 staf IT menerima laporan dari chat dan telepon. Tidak ada nomor, tidak ada prioritas, tidak ada data.
2. **Solusi**: satu pintu masuk tiket dengan tiga peran. Setiap tiket otomatis mendapat kode, tenggat SLA, dan teknisi.
3. **Hal yang menantang**:
    - SLA tidak dihitung jam kalender. Tiket Jumat sore tidak boleh "terlambat" di hari Sabtu. Saya membuat kelas `BusinessHours` murni yang diuji unit.
    - Saat teknisi menunggu jawaban pelapor, jam SLA berhenti, lalu tenggat digeser sebesar durasi jeda dalam jam kerja.
    - Pencarian artikel memakai FULLTEXT MySQL, dan saya menemukan tes gagal karena indeks FULLTEXT InnoDB tidak melihat data yang belum di-commit. Solusinya suite tes terpisah dengan `DatabaseTruncation`.
4. **Kualitas**: logika bisnis di Service, aturan akses di Policy, state machine di enum. Tes Feature memanggil HTTP sungguhan dan memeriksa props Inertia.
5. **Hasil**: dashboard, laporan kepatuhan SLA, CSAT, ekspor CSV, dan demo online tanpa server untuk dicoba perekrut.

## 3. Pertanyaan yang mungkin muncul dan cara menjawab

**Kenapa Inertia, bukan API + SPA terpisah?**
Satu klien web dan tim kecil. Inertia memberi pengalaman SPA tanpa harus membuat dan mengamankan API terpisah. Routing, validasi, dan otorisasi tetap di Laravel. Bila nanti butuh aplikasi mobile, Service layer bisa dipakai ulang oleh controller API. (Lihat ADR-0001.)

**Bagaimana mencegah pelapor melihat tiket orang lain?**
Dua lapis. Query daftar memakai scope `visibleTo($user)`, dan setiap halaman detail atau aksi memanggil `TicketPolicy`. Jadi menebak ID di URL tetap mendapat 403. Ada tes khusus untuk ini di `AccessControlTest`.

**Bagaimana catatan internal dirahasiakan?**
Bukan hanya disembunyikan di Vue. Query komentar memfilter `is_internal = false` untuk pelapor, riwayat aktivitasnya juga difilter, dan lampiran di catatan internal mengembalikan 403 bila diunduh pelapor. Ada tes Feature dan tes E2E untuk ini.

**Jelaskan algoritma penugasan otomatis.**
Urutannya: teknisi default kategori, lalu teknisi aktif dengan tiket aktif paling sedikit, lalu yang paling lama tidak menerima tiket (round-robin), lalu id terkecil supaya hasilnya deterministik dan bisa dites. Awalnya hanya "beban paling sedikit", tetapi data seeder memperlihatkan satu teknisi menerima jauh lebih banyak tiket karena selalu menang saat seri. Itu alasan saya menambah round-robin.

**Kenapa tenggat disimpan di kolom, bukan dihitung saat ditampilkan?**
Supaya bisa diurutkan dan difilter di SQL ("tenggat terdekat") dan tenggat yang sudah dijanjikan tidak berubah diam-diam bila konfigurasi jam kerja diganti. (ADR-0002.)

**Bagaimana mencegah N+1 query?**
Eager loading (`with`, `withCount`) di controller, dan `Model::shouldBeStrict()` di lingkungan non-produksi sehingga lazy loading langsung melempar error saat development dan tes.

**Kenapa tes memakai MySQL, bukan SQLite in-memory?**
Aplikasi memakai `MATCH ... AGAINST` dan `FIELD()`. SQLite akan memberi rasa aman palsu. CI memakai service container `mysql:8.0` yang sama.

**Apa yang paling sulit?**
Pilih satu cerita nyata: misalnya tes saran artikel yang gagal karena FULLTEXT dan transaksi. Jelaskan cara mencari penyebabnya (cek query, cek dokumentasi InnoDB), solusi (suite Integration dengan `DatabaseTruncation`), dan pelajarannya (memahami cara kerja tes database, bukan hanya menulis tes).

**Bagaimana keamanan unggahan file?**
Ekstensi dan ukuran dibatasi, MIME dideteksi server, nama file di disk acak, disimpan di disk privat, dan diunduh lewat controller yang mengecek izin. Batasannya: belum ada pemindaian antivirus (tercatat di SECURITY.md).

**Kalau aplikasinya dipakai 50 teknisi dan 10.000 tiket per bulan, apa yang diubah?**
Notifikasi dan email dipindah ke queue (Redis + Horizon), cache dashboard per beberapa menit, indeks tambahan untuk laporan, pertimbangkan Meilisearch lewat Laravel Scout untuk pencarian, dan pisahkan scheduler ke kontainer sendiri.

**Apa yang akan ditambah berikutnya?**
Notifikasi email/WhatsApp, tiket dari email masuk, SSO, eskalasi otomatis saat SLA hampir lewat, dan pengaturan hari libur dari UI.

**Bagaimana demo bisa jalan tanpa server?**
Inertia v3 mengizinkan mengganti HTTP client. Saya membuat server tiruan di TypeScript yang meniru controller, dengan data hasil ekspor dari database asli. Halaman Vue-nya sama persis dengan aplikasi asli. Risikonya ada dua implementasi aturan bisnis, jadi port TypeScript jam kerja dites dengan kasus yang sama dengan versi PHP. (ADR-0004.)

## 4. Angka yang perlu diingat

| Hal               | Angka                                                                                                                          |
| ----------------- | ------------------------------------------------------------------------------------------------------------------------------ |
| Rute              | 37                                                                                                                             |
| Tabel domain      | 8 (users, categories, sla_policies, tickets, ticket_comments, ticket_attachments, ticket_activities, articles) + notifications |
| Tes               | 59 Pest, 14 Vitest, 6 Playwright                                                                                               |
| Target SLA bawaan | Mendesak 30 menit / 4 jam, Tinggi 1 / 8 jam, Sedang 4 / 18 jam, Rendah 8 / 45 jam (jam kerja)                                  |
| Data contoh       | 12 pengguna, 6 kategori, 8 artikel, sekitar 60 tiket dalam 30 hari                                                             |

## 5. Demo langsung (3 menit)

1. Masuk sebagai **Pelapor**, buat tiket "VPN tidak bisa connect". Tunjukkan saran artikel yang muncul saat mengetik.
2. Tunjukkan kode tiket, tenggat SLA, dan teknisi yang langsung ditugaskan.
3. Ganti ke **Teknisi**, balas tiket. Tunjukkan respons pertama tercatat dan status berubah otomatis.
4. Tulis **catatan internal**, ubah ke **Tunggu jawaban pelapor**, tunjukkan badge SLA "Dijeda".
5. Ganti ke **Admin IT**, buka **Laporan** dan **Ekspor CSV**.
6. Tutup dengan menunjukkan tab GitHub Actions yang hijau.
