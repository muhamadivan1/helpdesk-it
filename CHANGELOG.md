# Changelog

Format mengikuti [Keep a Changelog](https://keepachangelog.com/id-ID/1.1.0/) dan versi mengikuti [Semantic Versioning](https://semver.org/lang/id/).

## [1.0.0] - 2026-12-20

### Ditambahkan

- Login berbasis peran (Pelapor, Teknisi, Admin IT) dengan pembatasan percobaan gagal.
- Tiket dengan kode `TKT-YYYY-NNNNN`, kategori, prioritas, dan lampiran privat.
- State machine status: Baru, Dikerjakan, Menunggu Pelapor, Selesai, Ditutup, Dibatalkan.
- SLA respons dan penyelesaian dalam jam kerja, dengan jeda saat menunggu pelapor.
- Penugasan otomatis: teknisi default kategori, beban paling sedikit, lalu round-robin.
- Balasan publik dan catatan internal, riwayat aktivitas, notifikasi di aplikasi.
- Basis pengetahuan Markdown dengan pencarian FULLTEXT dan saran artikel saat membuat tiket.
- Penilaian kepuasan (CSAT) 1–5.
- Dashboard per peran, laporan kepatuhan SLA, dan ekspor CSV.
- Manajemen pengguna, kategori, dan kebijakan SLA.
- Command terjadwal `tickets:auto-close`.
- Mode demo tanpa server dan workflow GitHub Pages.
- Tes Pest (unit, feature, integration), Vitest, Playwright, serta CI GitHub Actions.
- Docker image (Nginx + PHP-FPM + Supervisor) dan Docker Compose.
- Dokumentasi: PRD, arsitektur, ADR, database, rute, UML, BPMN, testing, keamanan, deployment, panduan pengguna, panduan wawancara.
