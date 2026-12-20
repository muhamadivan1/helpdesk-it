# ADR-0002: SLA dihitung dalam menit jam kerja, dengan jeda saat menunggu pelapor

- Status: Diterima
- Tanggal: 2026-12-20

## Konteks

Target SLA seperti "selesai dalam 8 jam" tidak adil bila dihitung dengan jam kalender. Tiket yang masuk Jumat 16.30 akan "terlambat" pada Sabtu dini hari padahal kantor tutup. Selain itu, teknisi sering harus menunggu jawaban pelapor (misalnya meminta foto layar), dan waktu tunggu itu bukan kesalahan tim IT.

## Keputusan

1. Semua target disimpan sebagai **menit jam kerja** (tabel `sla_policies`).
2. Kalkulator `App\Support\BusinessHours` (kelas murni tanpa database) menghitung tenggat dengan melompati di luar jam kerja, akhir pekan, dan hari libur.
3. Saat status menjadi **Menunggu Pelapor**, waktu jeda dicatat (`sla_paused_at`). Saat dilanjutkan, durasi jeda dalam jam kerja ditambahkan ke `sla_paused_minutes` dan `resolution_due_at` digeser maju.
4. Tenggat disimpan di kolom (bukan dihitung saat dibaca), sehingga bisa diindeks dan diurutkan ("tenggat terdekat").

## Alternatif yang ditolak

- **Jam kalender 24/7**: sederhana, tetapi menghasilkan data kepatuhan SLA yang menyesatkan untuk tim yang bekerja jam kantor.
- **Menghitung ulang tenggat setiap kali dibaca**: selalu akurat bila jam kerja berubah, tetapi mahal untuk daftar tiket dan tidak bisa diurutkan di SQL.

## Konsekuensi

- Perubahan jam kerja di `.env` hanya berlaku untuk tiket baru atau ketika tenggat dihitung ulang (misalnya saat prioritas diubah). Ini sengaja: tenggat yang sudah dijanjikan tidak berubah diam-diam.
- Hari libur nasional saat ini diatur lewat konfigurasi, belum lewat UI. Dicatat sebagai pengembangan berikutnya.
- Logika jam kerja punya tes unit tersendiri dan ada versi TypeScript untuk mode demo yang dites dengan kasus yang sama.
