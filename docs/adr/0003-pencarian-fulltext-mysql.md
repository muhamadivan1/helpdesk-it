# ADR-0003: Pencarian basis pengetahuan memakai FULLTEXT MySQL, bukan mesin pencari terpisah

- Status: Diterima
- Tanggal: 2026-12-20

## Konteks

Basis pengetahuan berisi puluhan sampai ratusan artikel. Pelapor perlu mencari artikel, dan halaman Buat Tiket perlu menyarankan artikel yang relevan saat judul diketik. Pilihan: `LIKE '%kata%'`, indeks FULLTEXT MySQL, atau mesin pencari terpisah (Meilisearch/Elasticsearch lewat Laravel Scout).

## Keputusan

Memakai **indeks FULLTEXT InnoDB** pada `articles(title, body)` dengan `MATCH ... AGAINST` mode boolean. Setiap kata (minimal 3 huruf) diberi akhiran `*` sehingga awalan kata tetap cocok, misalnya `print` menemukan "printer". Bila tidak ada kata dengan panjang ≥ 3 huruf, query jatuh ke `LIKE`.

## Alasan

- Jumlah data kecil. Mesin pencari terpisah menambah satu layanan untuk di-deploy dan dipantau tanpa manfaat berarti.
- Memakai indeks, tidak memindai seluruh tabel seperti `LIKE '%kata%'`, dan mencocokkan per kata sehingga urutan kata di judul tidak berpengaruh.
- Tetap bisa pindah ke Laravel Scout nanti karena pencarian dibungkus di satu scope `Article::search()`.

## Konsekuensi untuk testing

Indeks FULLTEXT InnoDB **tidak melihat baris yang belum di-COMMIT**. Tes yang memakai `RefreshDatabase` membungkus setiap tes dalam transaksi, sehingga pencarian selalu kosong. Karena itu tes basis pengetahuan dipisah ke suite **Integration** yang memakai `DatabaseTruncation` (data benar-benar di-commit, lalu tabel dikosongkan setelah tes). Tes lain tetap memakai `RefreshDatabase` yang lebih cepat.
