<?php

use App\Http\Middleware\HandleInertiaRequests;
use App\Models\Article;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

it('pelapor hanya melihat artikel terbit dan bisa mencari', function () {
    $user = User::factory()->create();
    Article::factory()->create(['title' => 'Cara menghubungkan VPN kantor', 'body' => 'Buka aplikasi FortiClient lalu login.']);
    Article::factory()->create(['title' => 'Mengatasi printer macet', 'body' => 'Matikan printer lalu tarik kertas.']);
    Article::factory()->create(['title' => 'Draf VPN rahasia', 'is_published' => false]);

    $this->actingAs($user)->get('/kb')->assertInertia(fn (Assert $p) => $p->component('Knowledge/Index')->has('articles.data', 2));
    $this->actingAs($user)->get('/kb?q=vpn')->assertInertia(fn (Assert $p) => $p
        ->has('articles.data', 1)
        ->where('articles.data.0.title', 'Cara menghubungkan VPN kantor'));
});

it('artikel draf tidak bisa dibuka pelapor', function () {
    $draft = Article::factory()->create(['is_published' => false]);

    $this->actingAs(User::factory()->create())->get("/kb/{$draft->slug}")->assertNotFound();
    $this->actingAs(User::factory()->agent()->create())->get("/kb/{$draft->slug}")->assertOk();
});

it('teknisi menulis artikel dengan slug otomatis dan HTML mentah dibuang', function () {
    $agent = User::factory()->agent()->create();

    $this->actingAs($agent)->post('/kb', [
        'title' => 'Reset password email',
        'body' => "## Langkah\n1. Buka portal\n<script>alert('x')</script>",
        'is_published' => true,
    ])->assertRedirect('/kb/reset-password-email');

    $this->actingAs($agent)->get('/kb/reset-password-email')->assertInertia(fn (Assert $p) => $p
        ->where('article.html', fn ($html) => str_contains($html, '<h2>Langkah</h2>') && ! str_contains($html, '<script>')));
});

it('pelapor tidak bisa menulis artikel', function () {
    $this->actingAs(User::factory()->create())->post('/kb', ['title' => 'Coba artikel', 'body' => str_repeat('a', 30)])->assertForbidden();
});

it('menyarankan artikel saat membuat tiket', function () {
    Article::factory()->create(['title' => 'Mengatasi printer paper jam', 'body' => 'Langkah membuka penutup printer.']);

    // Simulasi partial reload Inertia: hanya prop "suggestions" yang diminta
    $this->actingAs(User::factory()->create())
        ->get('/tickets/create?q=printer', [
            'X-Inertia' => 'true',
            'X-Inertia-Version' => app(HandleInertiaRequests::class)->version(request()),
            'X-Inertia-Partial-Component' => 'Tickets/Create',
            'X-Inertia-Partial-Data' => 'suggestions',
        ])
        ->assertOk()
        ->assertJsonPath('props.suggestions.0.title', 'Mengatasi printer paper jam')
        ->assertJsonMissingPath('props.options');
});
