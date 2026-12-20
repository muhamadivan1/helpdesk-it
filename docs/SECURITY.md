# Keamanan

Dokumen ini mencatat kontrol keamanan yang **sudah diterapkan** dan **batasan yang diketahui**. Acuan: OWASP Top 10 (2021).

## 1. Kontrol yang diterapkan

| Risiko (OWASP)                     | Kontrol                                                                                                                                                                                                                  | Lokasi                                                       |
| ---------------------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------ | ------------------------------------------------------------ |
| A01 Broken Access Control          | Setiap aksi tiket melewati `TicketPolicy` di server. Query daftar memakai `Ticket::visibleTo($user)` sehingga pelapor tidak bisa melihat tiket orang lain walau menebak ID                                               | `app/Policies/TicketPolicy.php`, `app/Models/Ticket.php`     |
| A01                                | Halaman admin dilindungi middleware `role:admin`, fitur staf dengan `role:agent,admin`                                                                                                                                   | `routes/web.php`, `EnsureRole`                               |
| A01                                | Catatan internal tidak dikirim ke pelapor (difilter di query, bukan disembunyikan di Vue). Lampirannya mengembalikan 403                                                                                                 | `TicketController@show`, `TicketActionController@attachment` |
| A01                                | Admin tidak bisa menurunkan peran atau menonaktifkan akunnya sendiri (mencegah terkunci tanpa admin)                                                                                                                     | `Admin\UserController@update`                                |
| A02 Cryptographic Failures         | Password di-hash bcrypt (cast `hashed`). Cookie sesi dienkripsi oleh Laravel                                                                                                                                             | `app/Models/User.php`                                        |
| A03 Injection                      | Semua query lewat Eloquent/Query Builder dengan parameter binding. Input pencarian dibersihkan dari karakter khusus sebelum masuk `MATCH ... AGAINST`                                                                    | `Article::scopeSearch`                                       |
| A03 XSS                            | Vue meng-escape semua interpolasi. Satu-satunya `v-html` adalah artikel Markdown yang dirender server dengan `html_input: strip` dan `allow_unsafe_links: false`                                                         | `ArticleController@show`                                     |
| A03 CSV/formula injection          | Sel CSV yang diawali `=`, `+`, `-`, `@`, tab, atau CR diberi awalan `'` agar tidak dieksekusi Excel                                                                                                                      | `ReportController::safeCell`                                 |
| A04 Insecure Design                | State machine status mencegah transisi ilegal walau request dikirim manual                                                                                                                                               | `App\Enums\TicketStatus`                                     |
| A05 Security Misconfiguration      | `APP_DEBUG=false` di Docker, header `X-Frame-Options`, `X-Content-Type-Options`, `Referrer-Policy`, `server_tokens off`                                                                                                  | `docker-compose.yml`, `docker/nginx.conf`                    |
| A05                                | `Model::shouldBeStrict()` di luar produksi: mencegah lazy loading (N+1), atribut tak dikenal, dan mass assignment diam-diam                                                                                              | `AppServiceProvider`                                         |
| A07 Identification & Auth Failures | Pembatasan 5 percobaan gagal per kombinasi email + IP, pesan error umum ("email atau password salah"), regenerasi ID sesi setelah login, akun nonaktif ditolak                                                           | `Auth\LoginController`                                       |
| A07                                | Kebijakan password: minimal 8 karakter, huruf dan angka. Ganti password wajib memasukkan password lama                                                                                                                   | `UserRequest`, `ProfileController`                           |
| A08 Integrity                      | CSRF aktif untuk semua request yang mengubah data                                                                                                                                                                        | Middleware bawaan Laravel                                    |
| Unggahan file                      | Maks. 3 file × 5 MB, ekstensi dibatasi (`jpg, jpeg, png, pdf, txt, log, docx, xlsx, csv, zip`), MIME dideteksi server, nama file di disk acak, disimpan di `storage/app/private` (tidak bisa diakses langsung lewat URL) | `StoreTicketRequest`, `TicketService::storeAttachments`      |
| A09 Logging                        | Riwayat aktivitas tiket (append-only) mencatat siapa mengubah apa dan kapan                                                                                                                                              | `ticket_activities`                                          |

## 2. Rahasia dan konfigurasi

- `.env` **tidak** di-commit. Hanya `.env.example` yang berisi nilai contoh.
- `APP_KEY` dibuat dengan `php artisan key:generate` di setiap lingkungan.
- Password akun contoh (`Password123`) hanya untuk data seeder. Jangan menjalankan seeder di produksi, atau ganti semua password setelahnya.

## 3. Batasan yang diketahui

| Batasan                                    | Rencana                                                                                                 |
| ------------------------------------------ | ------------------------------------------------------------------------------------------------------- |
| Belum ada autentikasi dua faktor           | Laravel Fortify 2FA bila dibutuhkan                                                                     |
| Belum ada Content-Security-Policy          | Tambahkan CSP dengan nonce Vite                                                                         |
| Lampiran tidak dipindai antivirus          | Integrasi ClamAV pada antrean                                                                           |
| HTTPS tidak diatur di kontainer            | Gunakan reverse proxy (Nginx/Caddy/Cloud load balancer) dengan TLS dan set `SESSION_SECURE_COOKIE=true` |
| Mode demo menyimpan data di `localStorage` | Disengaja. Demo tidak punya data sungguhan dan tidak mengirim data ke mana pun                          |

## 4. Melaporkan celah

Kirim laporan lewat GitHub Issues dengan label `security` (jangan sertakan detail eksploit di judul), atau hubungi pemilik repositori secara pribadi.
