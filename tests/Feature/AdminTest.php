<?php

use App\Models\Category;
use App\Models\SlaPolicy;
use App\Models\User;

beforeEach(function () {
    seedSla();
    $this->admin = User::factory()->admin()->create();
});

it('admin menambah pengguna yang langsung bisa login', function () {
    $this->actingAs($this->admin)->post('/admin/users', [
        'name' => 'Teknisi Baru', 'email' => 'baru@helpdesk.test', 'role' => 'agent',
        'department' => 'IT', 'is_active' => true, 'password' => 'Rahasia123',
    ])->assertSessionHasNoErrors();

    auth()->logout();
    $this->post('/login', ['email' => 'baru@helpdesk.test', 'password' => 'Rahasia123'])->assertRedirect('/');
});

it('menolak email ganda dan password lemah', function () {
    $this->actingAs($this->admin)->post('/admin/users', [
        'name' => 'X', 'email' => $this->admin->email, 'role' => 'agent', 'password' => 'pendek',
    ])->assertSessionHasErrors(['email', 'password', 'name']);
});

it('admin tidak bisa menurunkan peran atau menonaktifkan akunnya sendiri', function () {
    $this->actingAs($this->admin)->put("/admin/users/{$this->admin->id}", [
        'name' => $this->admin->name, 'email' => $this->admin->email, 'role' => 'requester', 'is_active' => true,
    ])->assertSessionHasErrors('role');
});

it('kategori yang sudah dipakai tiket tidak bisa dihapus', function () {
    $cat = Category::factory()->create();
    makeTicket(User::factory()->create(), ['category_id' => $cat->id]);

    $this->actingAs($this->admin)->delete("/admin/categories/{$cat->id}")->assertSessionHas('error');
    expect(Category::find($cat->id))->not->toBeNull();
});

it('mengubah kebijakan SLA dan menolak target yang tidak masuk akal', function () {
    $policies = collect(['low', 'medium', 'high', 'urgent'])->map(fn ($p) => ['priority' => $p, 'response_minutes' => 60, 'resolution_minutes' => 600])->all();
    $this->actingAs($this->admin)->put('/admin/sla', ['policies' => $policies])->assertSessionHasNoErrors();
    expect(SlaPolicy::where('priority', 'urgent')->value('resolution_minutes'))->toBe(600);

    $policies[0]['resolution_minutes'] = 30; // lebih cepat dari respons
    $this->actingAs($this->admin)->put('/admin/sla', ['policies' => $policies])->assertSessionHasErrors('policies.0.resolution_minutes');
});
