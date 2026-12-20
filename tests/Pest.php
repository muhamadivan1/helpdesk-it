<?php

use App\Enums\TicketPriority;
use App\Models\Category;
use App\Models\SlaPolicy;
use App\Models\Ticket;
use App\Models\User;
use App\Services\TicketService;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/*
| Tes Feature memakai database MySQL "helpdesk_test" (lihat phpunit.xml)
| dan di-reset setiap tes dengan RefreshDatabase.
*/
pest()->extend(TestCase::class)->use(RefreshDatabase::class)->in('Feature');
pest()->extend(TestCase::class)->in('Unit');

/*
| Tes yang memakai pencarian FULLTEXT MySQL tidak bisa dibungkus transaksi
| (indeks full-text InnoDB baru melihat data setelah COMMIT), jadi memakai
| DatabaseTruncation: data benar-benar di-commit lalu tabel dikosongkan.
*/
pest()->extend(TestCase::class)->use(DatabaseTruncation::class)->in('Integration');

/** Bekukan waktu ke jam WIB tertentu, contoh: freezeAt('2026-12-14 09:00') (Senin). */
function freezeAt(string $datetime): void
{
    Carbon::setTestNow(Carbon::parse($datetime, 'Asia/Jakarta'));
}

function seedSla(): void
{
    foreach (config('helpdesk.default_sla') as $priority => $sla) {
        SlaPolicy::create(['priority' => $priority, 'response_minutes' => $sla['response'], 'resolution_minutes' => $sla['resolution']]);
    }
}

/** Buat tiket lewat service (seperti pengguna sungguhan). */
function makeTicket(User $requester, array $overrides = []): Ticket
{
    return app(TicketService::class)->create($requester, $overrides + [
        'title' => 'Laptop tidak bisa menyala',
        'description' => 'Sudah dicoba charge semalaman tapi tetap mati.',
        'category_id' => Category::factory()->create()->id,
        'priority' => TicketPriority::High->value,
    ]);
}
