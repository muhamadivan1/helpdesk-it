# Proses Bisnis (BPMN)

Dokumen ini membandingkan proses penanganan kendala IT **sebelum** (as-is) dan **sesudah** (to-be) aplikasi dipakai.

## 1. Proses as-is (sebelum ada aplikasi)

```mermaid
flowchart LR
    subgraph Karyawan
        A([Mengalami kendala]) --> B[Chat / telepon<br/>teknisi yang dikenal]
        B --> C{Direspons?}
        C -- Tidak --> D[Menunggu, lalu<br/>menghubungi teknisi lain]
        D --> B
        G[Menerima perbaikan] --> H([Selesai])
    end
    subgraph Teknisi
        C -- Ya --> E[Catat di ingatan /<br/>kertas]
        E --> F[Kerjakan saat sempat]
        F --> G
    end
```

Masalah pada proses ini:

| Masalah                          | Dampak                                                     |
| -------------------------------- | ---------------------------------------------------------- |
| Tidak ada nomor laporan          | Tidak bisa dilacak, mudah terlupa                          |
| Karyawan memilih teknisi sendiri | Beban menumpuk pada teknisi yang populer                   |
| Tidak ada target waktu           | Tidak ada prioritas, yang mendesak bisa tertunda           |
| Tidak ada data                   | Kepala IT tidak bisa mengukur kinerja atau membuat laporan |
| Pertanyaan berulang              | Waktu teknisi habis untuk masalah yang solusinya sama      |

## 2. Proses to-be (dengan Helpdesk IT)

![BPMN to-be](bpmn/penanganan-tiket-to-be.png)

File BPMN 2.0 yang bisa dibuka dan diedit di [bpmn.io](https://demo.bpmn.io) atau Camunda Modeler: [`bpmn/penanganan-tiket-to-be.bpmn`](bpmn/penanganan-tiket-to-be.bpmn). File ini sudah divalidasi dengan `bpmn-moddle` (0 peringatan) dan dirender dengan `bpmn-js`.

Versi Mermaid (ringkas):

```mermaid
flowchart LR
    subgraph Pelapor
        S([Kendala IT]) --> T1[Isi form tiket<br/>+ lihat saran artikel]
        T5[Lengkapi informasi]
        T7[Periksa hasil] --> G2{Masalah selesai?}
        G2 -- Ya --> T8[Tutup tiket + nilai] --> E([Ditutup])
    end
    subgraph Sistem
        S1[Hitung tenggat SLA<br/>jam kerja] --> S2[Tugaskan teknisi otomatis<br/>+ notifikasi]
        S3[Status Selesai<br/>+ notifikasi]
        S4[[Penjadwal: tutup otomatis<br/>bila 3 hari tanpa respons]]
    end
    subgraph Teknisi
        T2[Analisis tiket] --> G1{Info cukup?}
        G1 -- Ya --> T6[Kerjakan + balas solusi]
    end
    T1 --> S1
    S2 --> T2
    G1 -- Tidak, SLA dijeda --> T5 --> T2
    T6 --> S3 --> T7
    G2 -- Tidak, buka ulang --> T6
    S3 -.-> S4 -.-> E
```

## 3. Perbandingan

| Aspek                      | As-is                                    | To-be                                                     |
| -------------------------- | ---------------------------------------- | --------------------------------------------------------- |
| Saluran laporan            | Chat, telepon, lisan                     | Satu form, setiap laporan punya kode `TKT-...`            |
| Pembagian kerja            | Tergantung siapa yang dihubungi          | Otomatis menurut kategori, beban, dan giliran             |
| Prioritas dan tenggat      | Tidak ada                                | Target SLA per prioritas, dihitung dalam jam kerja        |
| Menunggu pelapor           | Waktu tetap berjalan, teknisi disalahkan | SLA dijeda dan tenggat digeser otomatis                   |
| Transparansi untuk pelapor | Harus bertanya                           | Status, riwayat, dan notifikasi di aplikasi               |
| Pertanyaan berulang        | Ditangani manual setiap kali             | Artikel basis pengetahuan disarankan sebelum tiket dibuat |
| Evaluasi layanan           | Tidak ada data                           | Dashboard, kepatuhan SLA, CSAT, ekspor CSV                |
| Penutupan                  | Tidak jelas kapan selesai                | Dikonfirmasi pelapor atau ditutup otomatis setelah 3 hari |
