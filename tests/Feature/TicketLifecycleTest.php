<?php

use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Models\Category;
use App\Models\Ticket;
use App\Models\User;
use App\Notifications\TicketNotification;
use App\Services\TicketService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    seedSla();
    freezeAt('2026-12-18 15:00'); // Jumat 15:00 WIB
    $this->requester = User::factory()->create();
    $this->agent = User::factory()->agent()->create();
    $this->category = Category::factory()->create();
});

it('membuat tiket dengan kode, SLA jam kerja, dan penugasan otomatis', function () {
    Notification::fake();

    $this->actingAs($this->requester)->post('/tickets', [
        'title' => 'Laptop mati total',
        'description' => 'Tidak bisa menyala sejak pagi ini.',
        'category_id' => $this->category->id,
        'priority' => 'high', // respons 60 menit, selesai 480 menit jam kerja
    ])->assertRedirect();

    $ticket = Ticket::sole();
    expect($ticket->code)->toBe(sprintf('TKT-2026-%05d', $ticket->id))
        ->and($ticket->status)->toBe(TicketStatus::Open)
        ->and($ticket->assignee_id)->toBe($this->agent->id)
        ->and($ticket->first_response_due_at->format('Y-m-d H:i'))->toBe('2026-12-18 16:00')
        // Jumat 15:00 + 8 jam kerja = Senin 14:00 (akhir pekan tidak dihitung)
        ->and($ticket->resolution_due_at->format('Y-m-d H:i'))->toBe('2026-12-21 14:00');

    Notification::assertSentTo($this->agent, TicketNotification::class);
    expect($ticket->activities()->pluck('type')->all())->toContain('created', 'assigned');
});

it('memvalidasi input tiket dalam Bahasa Indonesia', function () {
    $this->actingAs($this->requester)->post('/tickets', ['title' => 'abc'])
        ->assertSessionHasErrors([
            'title' => 'Judul minimal 5 karakter.',
            'description' => 'Deskripsi wajib diisi.',
            'category_id' => 'Kategori wajib diisi.',
        ]);
});

it('memakai teknisi default kategori bila diatur', function () {
    $specialist = User::factory()->agent()->create();
    $this->category->update(['default_agent_id' => $specialist->id]);

    expect(makeTicket($this->requester, ['category_id' => $this->category->id])->assignee_id)->toBe($specialist->id);
});

it('membagi tiket ke teknisi dengan beban paling sedikit', function () {
    $second = User::factory()->agent()->create();
    makeTicket($this->requester); // ke agen pertama (beban sama, id terkecil)

    expect(makeTicket($this->requester)->assignee_id)->toBe($second->id);
});

it('mencatat respons pertama dan memindahkan status ke Dikerjakan saat teknisi membalas', function () {
    $ticket = makeTicket($this->requester);
    freezeAt('2026-12-18 15:20');

    $this->actingAs($this->agent)->post("/tickets/{$ticket->id}/comments", ['body' => 'Sedang kami cek.'])->assertRedirect();

    $ticket->refresh();
    expect($ticket->status)->toBe(TicketStatus::InProgress)
        ->and($ticket->first_responded_at->format('H:i'))->toBe('15:20');
});

it('catatan internal tidak dianggap respons dan tidak terlihat pelapor', function () {
    $ticket = makeTicket($this->requester);
    $this->actingAs($this->agent)->post("/tickets/{$ticket->id}/comments", ['body' => 'Cek garansi dulu', 'is_internal' => true]);
    $this->actingAs($this->agent)->post("/tickets/{$ticket->id}/comments", ['body' => 'Halo, kami bantu ya.']);

    expect($ticket->refresh()->first_responded_at)->not->toBeNull();

    $this->actingAs($this->requester)->get("/tickets/{$ticket->id}")
        ->assertInertia(fn (Assert $page) => $page
            ->component('Tickets/Show')
            ->has('comments', 1)
            ->where('comments.0.body', 'Halo, kami bantu ya.'));

    $this->actingAs($this->agent)->get("/tickets/{$ticket->id}")->assertInertia(fn (Assert $page) => $page->has('comments', 2));
});

it('pelapor tidak bisa membuat catatan internal', function () {
    $ticket = makeTicket($this->requester);
    $this->actingAs($this->requester)->post("/tickets/{$ticket->id}/comments", ['body' => 'Coba internal', 'is_internal' => true]);

    expect($ticket->comments()->sole()->is_internal)->toBeFalse();
});

it('menjeda SLA saat menunggu pelapor dan memperpanjang tenggat saat dilanjutkan', function () {
    $ticket = makeTicket($this->requester); // tenggat selesai Senin 14:00
    $service = app(TicketService::class);

    freezeAt('2026-12-18 16:00');
    $service->changeStatus($ticket, TicketStatus::WaitingUser, $this->agent);
    expect($ticket->refresh()->sla_paused_at)->not->toBeNull();

    // Pelapor membalas Senin 10:00: jeda = 1 jam (Jumat 16-17) + 2 jam (Senin 8-10)
    freezeAt('2026-12-21 10:00');
    $service->addComment($ticket->refresh(), $this->requester, 'Sudah saya coba, masih error.');

    $ticket->refresh();
    expect($ticket->status)->toBe(TicketStatus::InProgress)
        ->and($ticket->sla_paused_at)->toBeNull()
        ->and($ticket->sla_paused_minutes)->toBe(180)
        ->and($ticket->resolution_due_at->format('Y-m-d H:i'))->toBe('2026-12-21 17:00');
});

it('menghitung ulang tenggat saat prioritas diubah', function () {
    $ticket = makeTicket($this->requester, ['priority' => 'low']);
    $this->actingAs($this->agent)->patch("/tickets/{$ticket->id}/priority", ['priority' => 'urgent'])->assertSessionHasNoErrors();

    $ticket->refresh();
    expect($ticket->priority)->toBe(TicketPriority::Urgent)
        ->and($ticket->first_response_due_at->format('Y-m-d H:i'))->toBe('2026-12-18 15:30')
        ->and($ticket->resolution_due_at->format('Y-m-d H:i'))->toBe('2026-12-21 10:00');
});

it('menjalankan alur lengkap sampai pelapor menutup dan memberi nilai', function () {
    $ticket = makeTicket($this->requester);

    $this->actingAs($this->agent)->patch("/tickets/{$ticket->id}/status", ['status' => 'in_progress'])->assertSessionHasNoErrors();
    $this->actingAs($this->agent)->patch("/tickets/{$ticket->id}/status", ['status' => 'resolved'])->assertSessionHasNoErrors();
    expect($ticket->refresh()->resolved_at)->not->toBeNull();

    $this->actingAs($this->requester)->post("/tickets/{$ticket->id}/rating", ['rating' => 5, 'comment' => 'Cepat!'])->assertSessionHasNoErrors();
    $this->actingAs($this->requester)->patch("/tickets/{$ticket->id}/status", ['status' => 'closed'])->assertSessionHasNoErrors();

    $ticket->refresh();
    expect($ticket->status)->toBe(TicketStatus::Closed)
        ->and($ticket->satisfaction_rating)->toBe(5)
        ->and($ticket->closed_at)->not->toBeNull();

    // Tidak bisa menilai dua kali, tidak bisa membalas tiket tertutup
    $this->actingAs($this->requester)->post("/tickets/{$ticket->id}/rating", ['rating' => 1])->assertForbidden();
    $this->actingAs($this->requester)->post("/tickets/{$ticket->id}/comments", ['body' => 'halo lagi'])->assertForbidden();
});

it('pelapor bisa membuka ulang tiket yang sudah diselesaikan', function () {
    $ticket = makeTicket($this->requester);
    app(TicketService::class)->changeStatus($ticket, TicketStatus::Resolved, $this->agent);

    $this->actingAs($this->requester)->patch("/tickets/{$ticket->id}/status", ['status' => 'in_progress'])->assertSessionHasNoErrors();

    $ticket->refresh();
    expect($ticket->status)->toBe(TicketStatus::InProgress)->and($ticket->resolved_at)->toBeNull();
});

it('menolak perubahan status yang tidak sesuai peran atau alur', function () {
    $ticket = makeTicket($this->requester);

    // Pelapor tidak boleh menyelesaikan tiket sendiri; teknisi tidak boleh membatalkan
    $this->actingAs($this->requester)->patch("/tickets/{$ticket->id}/status", ['status' => 'resolved'])->assertForbidden();
    $this->actingAs($this->agent)->patch("/tickets/{$ticket->id}/status", ['status' => 'cancelled'])->assertForbidden();
    // Lompatan Baru -> Ditutup tidak ada di alur
    $this->actingAs($this->agent)->patch("/tickets/{$ticket->id}/status", ['status' => 'closed'])->assertForbidden();

    $this->actingAs($this->requester)->patch("/tickets/{$ticket->id}/status", ['status' => 'cancelled'])->assertSessionHasNoErrors();
    expect($ticket->refresh()->status)->toBe(TicketStatus::Cancelled);
});

it('menyimpan lampiran secara privat dan hanya bisa diunduh pihak berhak', function () {
    Storage::fake('local');
    $this->actingAs($this->requester)->post('/tickets', [
        'title' => 'Printer error kode E05',
        'description' => 'Lihat foto layar printer terlampir.',
        'category_id' => $this->category->id,
        'priority' => 'medium',
        'attachments' => [UploadedFile::fake()->image('error.png')],
    ])->assertSessionHasNoErrors();

    $attachment = Ticket::sole()->attachments()->sole();
    Storage::disk('local')->assertExists($attachment->path);
    expect($attachment->path)->not->toContain('error.png'); // nama acak di disk

    $this->actingAs($this->requester)->get("/attachments/{$attachment->id}")->assertOk()->assertDownload('error.png');
    $this->actingAs(User::factory()->create())->get("/attachments/{$attachment->id}")->assertForbidden();
});

it('menolak lampiran berbahaya', function () {
    $this->actingAs($this->requester)->post('/tickets', [
        'title' => 'Coba lampiran',
        'description' => 'Lampiran file program.',
        'category_id' => $this->category->id,
        'priority' => 'low',
        'attachments' => [UploadedFile::fake()->create('virus.exe', 10)],
    ])->assertSessionHasErrors('attachments.0');
});

it('menutup otomatis tiket selesai yang tidak dikonfirmasi', function () {
    $ticket = makeTicket($this->requester);
    app(TicketService::class)->changeStatus($ticket, TicketStatus::Resolved, $this->agent);

    freezeAt('2026-12-23 15:00'); // 5 hari kemudian
    $this->artisan('tickets:auto-close')->expectsOutputToContain('1 tiket ditutup')->assertSuccessful();

    expect($ticket->refresh()->status)->toBe(TicketStatus::Closed)
        ->and($this->requester->notifications()->latest()->first()->data['message'])->toContain('ditutup otomatis');
});

it('bila beban sama, tiket dibagi bergiliran (round-robin)', function () {
    $second = User::factory()->agent()->create();
    $service = app(TicketService::class);

    $a = makeTicket($this->requester);
    $service->changeStatus($a, TicketStatus::Resolved, $this->agent); // beban kembali 0
    freezeAt('2026-12-18 15:05');
    $b = makeTicket($this->requester);

    expect($a->assignee_id)->toBe($this->agent->id)
        ->and($b->assignee_id)->toBe($second->id); // agen kedua belum pernah dapat tiket
});
