<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Models\Article;
use App\Models\Category;
use App\Models\SlaPolicy;
use App\Models\User;
use App\Services\TicketService;
use App\Support\BusinessHours;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

/**
 * Data demo yang realistis: pengguna, kategori, SLA, artikel, dan ±60 tiket
 * selama 30 hari terakhir. Tiket dibuat lewat TicketService dengan "memutar
 * waktu" (Carbon::setTestNow) sehingga SLA, riwayat, dan notifikasi terbentuk
 * persis seperti pemakaian sungguhan.
 *
 * Semua akun demo memakai password: Password123
 */
class DatabaseSeeder extends Seeder
{
    public function run(TicketService $service, BusinessHours $hours): void
    {
        mt_srand(42);
        fake()->seed(42);
        $password = 'Password123';

        // ---- Pengguna ----
        $admin = User::create(['name' => 'Rizky Pratama', 'email' => 'admin@helpdesk.test', 'password' => $password, 'role' => Role::Admin, 'department' => 'IT', 'phone' => '0812-1000-0001']);
        $agents = collect([
            ['Dimas Saputra', 'agent@helpdesk.test'],
            ['Sinta Maharani', 'sinta@helpdesk.test'],
            ['Bayu Nugroho', 'bayu@helpdesk.test'],
        ])->map(fn ($a) => User::create(['name' => $a[0], 'email' => $a[1], 'password' => $password, 'role' => Role::Agent, 'department' => 'IT']));

        $requesters = collect([
            ['Andi Wijaya', 'user@helpdesk.test', 'Keuangan'],
            ['Citra Lestari', 'citra@helpdesk.test', 'Pemasaran'],
            ['Eko Prasetyo', 'eko@helpdesk.test', 'Operasional'],
            ['Fitri Handayani', 'fitri@helpdesk.test', 'SDM'],
            ['Gilang Ramadhan', 'gilang@helpdesk.test', 'Penjualan'],
            ['Hana Puspita', 'hana@helpdesk.test', 'Keuangan'],
            ['Irfan Hakim', 'irfan@helpdesk.test', 'Gudang'],
            ['Joko Susilo', 'joko@helpdesk.test', 'Operasional'],
        ])->map(fn ($u) => User::create(['name' => $u[0], 'email' => $u[1], 'password' => $password, 'role' => Role::Requester, 'department' => $u[2]]));

        // ---- SLA (menit jam kerja) ----
        foreach (config('helpdesk.default_sla') as $priority => $sla) {
            SlaPolicy::create(['priority' => $priority, 'response_minutes' => $sla['response'], 'resolution_minutes' => $sla['resolution']]);
        }

        // ---- Kategori ----
        $cat = fn ($name, $desc, $agent = null) => Category::create(['name' => $name, 'description' => $desc, 'default_agent_id' => $agent?->id]);
        $categories = [
            'hardware' => $cat('Hardware & Laptop', 'Laptop, PC, monitor, keyboard, dan perangkat keras lain'),
            'software' => $cat('Software & Aplikasi', 'Instalasi, lisensi, dan error aplikasi kantor'),
            'network' => $cat('Jaringan & Internet', 'Wi-Fi, LAN, VPN, dan koneksi internet', $agents[1]),
            'access' => $cat('Akun & Akses', 'Reset password, akses folder, akun aplikasi'),
            'email' => $cat('Email', 'Kotak masuk, pengiriman email, kalender'),
            'printer' => $cat('Printer & Scanner', 'Printer, scanner, dan mesin fotokopi', $agents[2]),
        ];

        $this->seedArticles($admin, $agents[0], $categories);

        // ---- Tiket 30 hari terakhir ----
        // Judul => deskripsi, ditulis seperti laporan karyawan sungguhan
        $templates = [
            'hardware' => [
                'Laptop mati total setelah update' => 'Semalam laptop update Windows, pagi ini ditekan tombol power tidak menyala sama sekali. Lampu indikator charger menyala. Ada file laporan bulanan yang harus dikirim siang ini.',
                'Monitor kedua tidak terdeteksi' => 'Monitor tambahan di meja saya tidak terdeteksi sejak dipindah ke meja baru. Kabel HDMI sudah dicabut pasang, hasilnya tetap "No signal".',
                'Keyboard laptop beberapa tombol tidak berfungsi' => 'Tombol E, R, dan angka 4 di keyboard laptop tidak bisa ditekan. Sementara saya pakai keyboard USB pinjaman.',
                'Baterai laptop cepat habis' => 'Baterai penuh hanya tahan sekitar 40 menit, padahal dulu bisa 4 jam. Laptop juga terasa panas di bagian bawah.',
                'Mouse wireless sering terputus' => 'Mouse wireless sering berhenti bergerak beberapa detik lalu jalan lagi. Baterai sudah diganti baru.',
            ],
            'software' => [
                'Excel selalu not responding saat buka file besar' => 'Setiap membuka file rekap penjualan (sekitar 35 MB), Excel langsung not responding dan harus ditutup paksa. Rekan satu tim bisa membuka file yang sama.',
                'Minta instalasi Adobe Acrobat untuk tanda tangan PDF' => 'Saya perlu menandatangani dokumen kontrak dalam format PDF secara digital. Mohon dipasang Adobe Acrobat atau aplikasi resmi lain di laptop saya.',
                'Aplikasi akuntansi error saat posting jurnal' => 'Saat posting jurnal penyesuaian muncul pesan "Transaction failed: period is locked". Periode yang saya pilih masih bulan berjalan.',
                'Lisensi Microsoft Office kedaluwarsa' => 'Muncul pesan "Product deactivated" di Word dan Excel, sehingga dokumen hanya bisa dibaca dan tidak bisa diedit.',
                'Zoom tidak bisa share screen' => 'Saat rapat dengan klien, tombol Share Screen tidak memunculkan apa pun. Kamera dan suara normal.',
            ],
            'network' => [
                'Wi-Fi lantai 3 sering putus' => 'Sejak kemarin Wi-Fi KANTOR-STAFF di lantai 3 putus-sambung kira-kira tiap 10 menit. Beberapa rekan di ruangan yang sama mengalami hal serupa.',
                'Tidak bisa konek VPN dari rumah' => 'Hari ini WFH, VPN gagal tersambung dengan pesan "Credential or SSLVPN configuration is wrong". Password Windows saya masih bisa dipakai login.',
                'Internet sangat lambat di ruang meeting' => 'Di ruang meeting Merapi, video call terus patah-patah. Speedtest hanya sekitar 2 Mbps, sedangkan di meja kerja normal.',
                'Kabel LAN meja tidak ada koneksi' => 'Port LAN di meja nomor 12 tidak memberikan koneksi sama sekali. Laptop menampilkan "Network cable unplugged" walau kabel terpasang.',
            ],
            'access' => [
                'Lupa password akun Windows' => 'Saya lupa password akun Windows setelah cuti 2 minggu. Reset mandiri gagal karena nomor HP saya sudah ganti.',
                'Minta akses folder bersama Keuangan' => 'Mohon diberikan akses baca ke folder \\\\fileserver\\Keuangan\\Laporan untuk keperluan audit internal. Sudah disetujui manajer Keuangan via email.',
                'Akun terkunci setelah salah password' => 'Akun saya terkunci setelah salah memasukkan password beberapa kali. Sudah menunggu 15 menit tetapi masih terkunci.',
                'Butuh akses ke aplikasi HRIS untuk karyawan baru' => 'Ada 2 karyawan baru yang mulai bekerja Senin depan. Mohon dibuatkan akun HRIS dengan peran karyawan.',
            ],
            'email' => [
                'Email ke klien masuk spam' => 'Beberapa klien mengabarkan email penawaran dari saya masuk ke folder spam mereka, terutama ke alamat Gmail.',
                'Kotak masuk penuh, tidak bisa terima email' => 'Muncul peringatan mailbox hampir penuh dan sejak tadi pagi email dari luar tidak masuk.',
                'Undangan kalender tidak muncul di Outlook' => 'Undangan rapat dari rekan tidak muncul di kalender Outlook saya, padahal emailnya masuk.',
            ],
            'printer' => [
                'Printer lantai 2 paper jam terus' => 'Printer di dekat pantry lantai 2 paper jam hampir setiap 5 lembar. Kertas sudah diganti satu rim baru.',
                'Scanner tidak bisa kirim ke email' => 'Fitur scan to email di mesin fotokopi gagal dengan pesan "SMTP error". Kemarin masih bisa.',
                'Hasil cetak bergaris dan pudar' => 'Hasil cetak dari printer bagian Keuangan bergaris hitam vertikal dan tulisannya pudar di sisi kanan.',
            ],
        ];
        $priorities = [TicketPriority::Low, TicketPriority::Medium, TicketPriority::Medium, TicketPriority::Medium, TicketPriority::High, TicketPriority::High, TicketPriority::Urgent];
        $replies = [
            'Halo, terima kasih laporannya. Kami sedang cek, mohon ditunggu.',
            'Sudah kami terima. Teknisi akan menghubungi Anda sebentar lagi.',
            'Baik, kami cek dari sisi server terlebih dahulu.',
        ];
        $askUser = ['Boleh kirimkan screenshot pesan error-nya?', 'Apakah masalahnya masih terjadi setelah restart?', 'Mohon info nomor aset perangkatnya (stiker di bawah laptop).'];
        $userAnswers = ['Sudah saya lampirkan screenshot-nya, terima kasih.', 'Masih terjadi setelah restart.', 'Nomor asetnya IT-LPT-0231.'];
        $fixes = ['Sudah kami perbaiki, silakan dicoba kembali.', 'Driver sudah diperbarui dan perangkat berfungsi normal.', 'Akses sudah diberikan. Silakan login ulang.', 'Masalah ada di konfigurasi jaringan dan sudah kami betulkan.'];

        $real = CarbonImmutable::now();
        for ($i = 0; $i < 60; $i++) {
            $catKey = array_rand($templates);
            $daysAgo = (int) floor(30 * (1 - $i / 60)); // menyebar dari 30 hari lalu sampai hari ini
            $createdAt = $hours->nextWorkingMoment($real->subDays($daysAgo)->setTime(8, 0)->addMinutes(mt_rand(0, 480)));
            if ($createdAt > $real) {
                $createdAt = $real->subMinutes(mt_rand(20, 120));
            }

            Carbon::setTestNow($createdAt);
            $requester = $requesters->random();
            $title = array_rand($templates[$catKey]);
            $ticket = $service->create($requester, [
                'title' => $title,
                'description' => $templates[$catKey][$title].' Mohon dibantu, terima kasih.',
                'category_id' => $categories[$catKey]->id,
                'priority' => $priorities[array_rand($priorities)]->value,
            ]);
            $agent = $ticket->assignee ?? $agents->random();
            $age = $createdAt->diffInHours($real);
            $recent = $daysAgo <= 5; // tiket beberapa hari terakhir lebih banyak yang masih berjalan

            $policy = SlaPolicy::for($ticket->priority);

            // Respons pertama: sebagian besar tepat waktu, sebagian kecil terlambat
            $responseAt = $hours->addMinutes($createdAt, (int) ($policy->response_minutes * (mt_rand(15, 115) / 100)));
            if ($responseAt >= $real) {
                continue; // tiket baru, belum direspons
            }
            Carbon::setTestNow($responseAt);
            $service->addComment($ticket, $agent, $replies[array_rand($replies)]);

            if (mt_rand(1, 100) <= ($recent ? 45 : 25)) {
                $askAt = $hours->addMinutes($responseAt, mt_rand(30, 180));
                if ($askAt >= $real) {
                    continue;
                }
                Carbon::setTestNow($askAt);
                $service->addComment($ticket, $agent, $askUser[array_rand($askUser)]);
                $service->changeStatus($ticket->refresh(), TicketStatus::WaitingUser, $agent);
                $answerAt = $hours->addMinutes($askAt, mt_rand(60, 600));
                if ($answerAt >= $real || ($recent && mt_rand(1, 100) <= 50)) {
                    continue; // masih menunggu jawaban pelapor
                }
                Carbon::setTestNow($answerAt);
                $service->addComment($ticket->refresh(), $requester, $userAnswers[array_rand($userAnswers)]);
            }

            if (mt_rand(1, 100) <= 25) {
                Carbon::setTestNow($hours->addMinutes($responseAt, 20));
                $service->addComment($ticket->refresh(), $agent, 'Catatan: sudah dicek remote, kemungkinan perlu ganti komponen.', internal: true);
            }

            // Penyelesaian: kebanyakan dalam target, sebagian melewati SLA
            $ticket->refresh();
            $target = $policy->resolution_minutes + $ticket->sla_paused_minutes;
            $resolvedAt = $hours->addMinutes($createdAt, max(45, (int) ($target * (mt_rand(25, 110) / 100))));
            if ($resolvedAt >= $real || $age < 6 || ($recent && mt_rand(1, 100) <= 55)) {
                continue;
            }
            Carbon::setTestNow($resolvedAt);
            $service->addComment($ticket, $agent, $fixes[array_rand($fixes)]);
            $service->changeStatus($ticket->refresh(), TicketStatus::Resolved, $agent);

            $closeAt = $resolvedAt->addDays(mt_rand(0, 4))->addHours(mt_rand(1, 6));
            if ($closeAt < $real) {
                Carbon::setTestNow($closeAt);
                if (mt_rand(1, 100) <= 70) {
                    $service->rate($ticket->refresh(), [5, 5, 4, 4, 4, 3, 5, 2][mt_rand(0, 7)], mt_rand(0, 1) ? 'Respon cepat, terima kasih!' : null, $requester);
                }
                $service->changeStatus($ticket->refresh(), TicketStatus::Closed, $requester);
            }
        }

        Carbon::setTestNow();

        // Notifikasi lama dianggap sudah dibaca agar demo tidak penuh badge
        foreach (User::all() as $user) {
            $user->unreadNotifications()->where('created_at', '<', now()->subDay())->update(['read_at' => now()]);
        }
    }

    private function seedArticles(User $admin, User $agent, array $categories): void
    {
        $articles = [
            ['Cara reset password akun Windows kantor', 'access', <<<'MD'
Jika lupa password atau akun terkunci, ikuti langkah berikut sebelum membuat tiket.

## Reset mandiri
1. Di layar login Windows, pilih **Lupa password**.
2. Masukkan email kantor, lalu kode verifikasi yang dikirim ke nomor HP terdaftar.
3. Buat password baru: minimal **12 karakter**, berisi huruf besar, kecil, dan angka.

## Akun terkunci
Akun otomatis terkunci 15 menit setelah 5 kali salah password. Tunggu 15 menit lalu coba lagi.

Masih gagal? Buat tiket kategori **Akun & Akses**.
MD],
            ['Menghubungkan laptop ke VPN kantor dari rumah', 'network', <<<'MD'
VPN dibutuhkan untuk membuka aplikasi internal dari luar kantor.

1. Buka aplikasi **FortiClient** (sudah terpasang di laptop kantor).
2. Pilih koneksi **VPN-Kantor**, masukkan email dan password Windows.
3. Masukkan kode OTP dari aplikasi Authenticator.

**Tips:** bila gagal terus, pastikan jam laptop sudah benar dan internet rumah tidak memblokir port VPN. Coba dengan hotspot HP untuk memastikan.
MD],
            ['Mengatasi printer paper jam', 'printer', <<<'MD'
1. Matikan printer dan cabut kabel daya.
2. Buka penutup depan dan tarik kertas yang tersangkut **searah jalur kertas**, jangan ditarik paksa ke belakang.
3. Periksa baki: kertas tidak boleh melebihi garis batas dan harus rata.
4. Nyalakan kembali printer.

Bila paper jam terjadi lebih dari 3 kali sehari, buat tiket agar roller diperiksa teknisi.
MD],
            ['Excel lambat atau not responding pada file besar', 'software', <<<'MD'
Beberapa penyebab umum dan solusinya:

- **Rumus volatile** (`INDIRECT`, `OFFSET`, `NOW`) dihitung ulang terus. Ganti bila memungkinkan.
- Ubah perhitungan ke manual: *Formulas → Calculation Options → Manual*, lalu tekan **F9** saat perlu.
- Simpan file sebagai **.xlsb** untuk file di atas 20 MB.
- Matikan add-in yang tidak dipakai: *File → Options → Add-ins*.
MD],
            ['Email masuk folder spam penerima', 'email', <<<'MD'
- Hindari subjek berhuruf kapital semua dan kata seperti "GRATIS" atau "PROMO".
- Jangan melampirkan file .zip berisi .exe.
- Minta penerima menandai email Anda sebagai *Not spam*.

Domain kantor sudah memakai SPF, DKIM, dan DMARC. Bila masih terjadi ke banyak penerima, laporkan lewat tiket kategori **Email** beserta contoh alamat penerima.
MD],
            ['Mengajukan akses folder bersama', 'access', <<<'MD'
Akses folder bersama harus disetujui atasan pemilik folder.

1. Buat tiket kategori **Akun & Akses**.
2. Sebutkan nama folder (contoh: `\\fileserver\Keuangan\Laporan`) dan jenis akses: baca saja atau baca-tulis.
3. Teknisi akan meminta persetujuan atasan lalu memberikan akses, biasanya dalam 1 hari kerja.
MD],
            ['Wi-Fi kantor: jaringan mana yang dipakai?', 'network', <<<'MD'
| Jaringan | Untuk |
| --- | --- |
| **KANTOR-STAFF** | Laptop kantor (login otomatis dengan akun Windows) |
| **KANTOR-GUEST** | Tamu dan HP pribadi, password diganti setiap Senin |

Laptop kantor **tidak** boleh memakai KANTOR-GUEST karena tidak bisa mengakses server internal.
MD],
            ['Panduan membuat tiket yang cepat ditangani', null, <<<'MD'
Tiket yang lengkap bisa langsung dikerjakan tanpa tanya-jawab:

1. **Judul spesifik**: "Printer lantai 2 paper jam" lebih baik dari "Printer rusak".
2. **Langkah sebelum error muncul** dan pesan error lengkap.
3. **Lampirkan screenshot.**
4. Pilih **prioritas yang jujur**: *Mendesak* hanya bila pekerjaan banyak orang terhenti.
MD],
        ];

        foreach ($articles as $i => [$title, $catKey, $body]) {
            Article::create([
                'title' => $title,
                'category_id' => $catKey ? $categories[$catKey]->id : null,
                'author_id' => $i % 2 ? $agent->id : $admin->id,
                'body' => $body,
                'is_published' => true,
            ])->forceFill(['views' => mt_rand(15, 240)])->save();
        }
    }
}
