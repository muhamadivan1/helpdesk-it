<?php

use App\Models\Ticket;
use App\Models\User;
use App\Services\TicketService;
use Illuminate\Http\UploadedFile;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    seedSla();
    $this->alice = User::factory()->create();
    $this->bob = User::factory()->create();
    $this->agent = User::factory()->agent()->create();
    $this->admin = User::factory()->admin()->create();
});

it('pelapor hanya melihat tiket miliknya', function () {
    $mine = makeTicket($this->alice, ['title' => 'Tiket milik Alice']);
    makeTicket($this->bob, ['title' => 'Tiket milik Bob']);

    $this->actingAs($this->alice)->get('/tickets')->assertInertia(fn (Assert $page) => $page
        ->component('Tickets/Index')
        ->has('tickets.data', 1)
        ->where('tickets.data.0.id', $mine->id));

    $this->actingAs($this->alice)->get('/tickets/'.Ticket::where('requester_id', $this->bob->id)->value('id'))->assertForbidden();
});

it('teknisi melihat semua tiket dan bisa memfilter "ditugaskan ke saya" atau "belum ditugaskan"', function () {
    $t1 = makeTicket($this->alice);
    $t2 = makeTicket($this->bob);
    $t2->update(['assignee_id' => null]);

    $this->actingAs($this->agent)->get('/tickets')->assertInertia(fn (Assert $p) => $p->has('tickets.data', 2));
    $this->actingAs($this->agent)->get('/tickets?assignee=me')->assertInertia(fn (Assert $p) => $p->has('tickets.data', 1)->where('tickets.data.0.id', $t1->id));
    $this->actingAs($this->agent)->get('/tickets?assignee=unassigned')->assertInertia(fn (Assert $p) => $p->has('tickets.data', 1)->where('tickets.data.0.id', $t2->id));
});

it('mencari tiket berdasarkan kode atau judul', function () {
    $t = makeTicket($this->alice, ['title' => 'VPN tidak tersambung']);
    makeTicket($this->alice, ['title' => 'Printer macet']);

    $this->actingAs($this->agent)->get('/tickets?q=VPN')->assertInertia(fn (Assert $p) => $p->has('tickets.data', 1));
    $this->actingAs($this->agent)->get('/tickets?q='.$t->code)->assertInertia(fn (Assert $p) => $p->where('tickets.data.0.code', $t->code));
});

it('pelapor tidak bisa menugaskan atau mengubah prioritas', function () {
    $t = makeTicket($this->alice);

    $this->actingAs($this->alice)->patch("/tickets/{$t->id}/assignee", ['assignee_id' => $this->agent->id])->assertForbidden();
    $this->actingAs($this->alice)->patch("/tickets/{$t->id}/priority", ['priority' => 'urgent'])->assertForbidden();
});

it('tiket hanya bisa ditugaskan ke staf aktif', function () {
    $t = makeTicket($this->alice);

    $this->actingAs($this->agent)->patch("/tickets/{$t->id}/assignee", ['assignee_id' => $this->bob->id])->assertSessionHasErrors('assignee_id');
    $this->actingAs($this->agent)->patch("/tickets/{$t->id}/assignee", ['assignee_id' => $this->admin->id])->assertSessionHasNoErrors();
    expect($t->refresh()->assignee_id)->toBe($this->admin->id);
});

it('lampiran pada catatan internal tidak bisa diunduh pelapor', function () {
    Storage::fake('local');
    $t = makeTicket($this->alice);
    app(TicketService::class)->addComment($t, $this->agent, 'Log server', true, [UploadedFile::fake()->create('server.log', 2, 'text/plain')]);
    $att = $t->attachments()->sole();

    $this->actingAs($this->alice)->get("/attachments/{$att->id}")->assertForbidden();
    $this->actingAs($this->agent)->get("/attachments/{$att->id}")->assertOk();
});

it('halaman admin hanya untuk Admin IT', function (string $url) {
    $this->actingAs($this->alice)->get($url)->assertForbidden();
    $this->actingAs($this->agent)->get($url)->assertForbidden();
    $this->actingAs($this->admin)->get($url)->assertOk();
})->with(['/admin/users', '/admin/categories', '/admin/sla', '/reports']);
