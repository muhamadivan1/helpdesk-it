<?php

use App\Enums\TicketStatus;
use App\Models\User;
use App\Notifications\TicketNotification;
use App\Services\TicketService;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    seedSla();
    freezeAt('2026-12-14 09:00');
    $this->requester = User::factory()->create();
    $this->agent = User::factory()->agent()->create();
    $this->admin = User::factory()->admin()->create();
});

it('dashboard pelapor berisi ringkasan tiketnya', function () {
    makeTicket($this->requester);

    $this->actingAs($this->requester)->get('/')->assertInertia(fn (Assert $p) => $p
        ->component('Dashboard')
        ->where('counts.active', 1)
        ->has('recent', 1)
        ->missing('admin'));
});

it('dashboard teknisi menghitung tiket yang melewati SLA', function () {
    makeTicket($this->requester, ['priority' => 'urgent']); // respons 30 menit
    freezeAt('2026-12-14 10:00');

    $this->actingAs($this->agent)->get('/')->assertInertia(fn (Assert $p) => $p
        ->where('counts.my_active', 1)
        ->where('counts.breached', 1)
        ->where('queue.0.sla.response.status', 'breached'));
});

it('dashboard admin berisi statistik layanan', function () {
    $t = makeTicket($this->requester);
    app(TicketService::class)->addComment($t, $this->agent, 'Dicek ya');

    $this->actingAs($this->admin)->get('/')->assertInertia(fn (Assert $p) => $p
        ->where('admin.sla_response', 100)
        ->has('admin.trend', 14)
        ->has('admin.workload'));
});

it('laporan menghitung kepatuhan SLA dan bisa diekspor CSV', function () {
    $service = app(TicketService::class);
    $onTime = makeTicket($this->requester);
    $late = makeTicket($this->requester);
    freezeAt('2026-12-14 09:30');
    $service->addComment($onTime, $this->agent, 'Respon cepat');
    freezeAt('2026-12-14 12:00'); // respons tinggi target 60 menit -> terlambat
    $service->addComment($late, $this->agent, 'Maaf terlambat');

    $this->actingAs($this->admin)->get('/reports?from=2026-12-01&to=2026-12-31')->assertInertia(fn (Assert $p) => $p
        ->component('Reports/Index')
        ->where('summary.total', 2)
        ->where('summary.sla_response', 50));

    $csv = $this->actingAs($this->admin)->get('/reports/export?from=2026-12-01&to=2026-12-31');
    $csv->assertOk()->assertHeader('content-type', 'text/csv; charset=UTF-8');
    expect($csv->streamedContent())->toContain($onTime->code)->toContain('Terlambat');
});

it('notifikasi masuk ke pelapor saat teknisi membalas dan bisa dibuka', function () {
    $t = makeTicket($this->requester);
    app(TicketService::class)->addComment($t, $this->agent, 'Kami sedang cek');

    $notification = $this->requester->notifications()->first();
    expect($notification->type)->toBe(TicketNotification::class);

    $this->actingAs($this->requester)->get("/notifications/{$notification->id}")->assertRedirect("/tickets/{$t->id}");
    expect($notification->fresh()->read_at)->not->toBeNull();
});

it('status tiket selesai tidak lagi dihitung aktif', function () {
    $t = makeTicket($this->requester);
    app(TicketService::class)->changeStatus($t, TicketStatus::Resolved, $this->agent);

    $this->actingAs($this->requester)->get('/')->assertInertia(fn (Assert $p) => $p->where('counts.active', 0)->where('counts.resolved', 1));
});
