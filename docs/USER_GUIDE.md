# Panduan Pengguna

## Masuk ke aplikasi

1. Buka alamat Helpdesk IT kantor Anda.
2. Masukkan email kantor dan password, lalu klik **Masuk**.
3. Setelah 5 kali salah, login dikunci sementara. Tunggu sebentar atau hubungi Admin IT.

Ganti password lewat menu profil (ikon di pojok kiri bawah sidebar, atau menu ☰ di HP).

![Halaman login](screenshots/01-login.png)

## Untuk Pelapor (karyawan)

### Melaporkan kendala

1. Klik **Buat Tiket**.
2. Tulis **judul** singkat dan spesifik, misalnya "Printer lantai 2 paper jam". Saat Anda mengetik, kotak **Coba solusi cepat dulu** menampilkan artikel yang mungkin langsung menyelesaikan masalah.
3. Pilih **kategori** dan **prioritas**. Pilih _Mendesak_ hanya bila pekerjaan benar-benar berhenti.
4. Jelaskan apa yang terjadi, sejak kapan, dan pesan error yang muncul. Lampirkan screenshot bila ada (maks. 3 file, 5 MB per file).
5. Klik **Kirim Tiket**. Anda mendapat kode tiket, misalnya `TKT-2026-00042`, dan tiket langsung ditugaskan ke teknisi.

![Buat tiket dengan saran artikel](screenshots/05-buat-tiket-saran-kb.png)

### Memantau dan membalas

- Menu **Tiket Saya** menampilkan semua tiket Anda dan statusnya.
- Ikon lonceng menandai balasan atau perubahan status baru.
- Bila status **Menunggu Pelapor**, teknisi butuh informasi dari Anda. Balas di kolom balasan, lalu status otomatis kembali **Dikerjakan**.
- Tiket yang masih **Baru** (belum ditangani) bisa Anda batalkan dengan tombol **Batalkan tiket**.

### Menutup tiket

Saat teknisi menandai tiket **Selesai**:

- bila masalah sudah beres, klik **Konfirmasi selesai & tutup**. Lalu beri nilai 1–5 bintang dan komentar di kotak **Bagaimana layanan kami?** dan klik **Kirim penilaian** (bisa juga sebelum menutup, satu kali per tiket);
- bila belum, klik **Masalah belum selesai, buka ulang** dan jelaskan apa yang masih bermasalah.

Bila Anda tidak merespons dalam 3 hari, tiket ditutup otomatis dan Anda mendapat notifikasi.

## Untuk Teknisi

### Antrean kerja

- **Dashboard** menampilkan tiket yang ditugaskan ke Anda, diurutkan menurut tenggat terdekat, plus jumlah tiket yang sudah lewat SLA.
- Di menu **Tiket**, gunakan filter **Ditugaskan ke saya** atau **Belum ditugaskan**, serta filter status, prioritas, dan kategori.

![Daftar tiket](screenshots/03-daftar-tiket.png)

### Menangani tiket

1. Buka tiket, baca deskripsi dan lampiran.
2. Balasan publik pertama Anda tercatat sebagai **respons pertama** dan status otomatis menjadi **Dikerjakan**.
3. Butuh info dari pelapor? Tulis pertanyaan Anda, lalu klik **Tunggu jawaban pelapor**. Waktu SLA penyelesaian berhenti selama menunggu.
4. Diskusi dengan rekan tim? Centang **Catatan internal** sebelum mengirim. Pelapor tidak bisa melihatnya.
5. Bila tiket salah kategori atau perlu keahlian lain, ubah **Teknisi** atau **Prioritas** di panel Detail. Mengubah prioritas menghitung ulang tenggat.
6. Setelah selesai, tulis solusinya lalu klik **Tandai selesai**.

Badge SLA di panel Detail berarti:

| Badge            | Arti                                           |
| ---------------- | ---------------------------------------------- |
| Sisa … (abu-abu) | Masih aman, menampilkan sisa waktu jam kerja   |
| Sisa … (kuning)  | Hampir terlambat, sisa waktu ≤ 25% dari target |
| Lewat SLA        | Tenggat terlewati                              |
| Dijeda           | Menunggu pelapor                               |
| Tepat waktu      | Direspons atau diselesaikan sebelum tenggat    |

![Detail tiket](screenshots/04-detail-tiket.png)

### Basis pengetahuan

Tulis artikel untuk masalah yang sering berulang di menu **Basis Pengetahuan → Tulis Artikel**. Format teks memakai Markdown (`## Judul`, `- daftar`, `**tebal**`). Biarkan **Terbitkan** tidak dicentang untuk menyimpan draf, lalu centang bila sudah siap dibaca karyawan.

## Untuk Admin IT

Admin memiliki semua kemampuan Teknisi, ditambah:

| Menu              | Kegunaan                                                                                                                                                     |
| ----------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------ |
| **Laporan**       | Pilih periode, lihat volume tiket, kepatuhan SLA respons dan penyelesaian, CSAT, rincian per kategori dan teknisi, lalu **Ekspor CSV** untuk diolah di Excel |
| **Pengguna**      | Tambah akun, ubah peran, nonaktifkan karyawan yang keluar (riwayat tiketnya tetap ada)                                                                       |
| **Kategori**      | Tambah kategori dan atur **teknisi default** agar tiket kategori itu langsung ke orang yang tepat                                                            |
| **Kebijakan SLA** | Ubah target respons dan penyelesaian (dalam menit jam kerja) per prioritas                                                                                   |

![Laporan](screenshots/07-laporan.png)
