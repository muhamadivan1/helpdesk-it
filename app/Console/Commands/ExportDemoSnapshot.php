<?php

namespace App\Console\Commands;

use App\Models\Article;
use App\Models\Category;
use App\Models\SlaPolicy;
use App\Models\Ticket;
use App\Models\TicketActivity;
use App\Models\TicketAttachment;
use App\Models\TicketComment;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Ekspor isi database (hasil seeder) menjadi JSON untuk mode demo di browser,
 * sehingga demo memakai data yang sama persis dengan aplikasi aslinya.
 * Waktu disimpan sebagai epoch milidetik.
 */
class ExportDemoSnapshot extends Command
{
    protected $signature = 'demo:export {path=resources/js/demo/snapshot.json}';

    protected $description = 'Ekspor data database ke JSON untuk mode demo (artefak)';

    public function handle(): int
    {
        $ms = fn ($dt) => $dt ? (int) (Carbon::parse($dt)->getTimestampMs()) : null;

        $snapshot = [
            'exported_at' => now()->getTimestampMs(),
            'users' => User::orderBy('id')->get()->map(fn (User $u) => $u->only('id', 'name', 'email', 'department', 'phone', 'is_active') + [
                'role' => $u->role->value,
                'password' => 'Password123', // semua akun demo memakai password ini
            ]),
            'categories' => Category::orderBy('id')->get(['id', 'name', 'description', 'default_agent_id', 'is_active']),
            'sla' => SlaPolicy::all()->mapWithKeys(fn (SlaPolicy $p) => [$p->priority->value => ['response' => $p->response_minutes, 'resolution' => $p->resolution_minutes]]),
            'tickets' => Ticket::orderBy('id')->get()->map(fn (Ticket $t) => [
                'id' => $t->id, 'code' => $t->code, 'title' => $t->title, 'description' => $t->description,
                'category_id' => $t->category_id, 'priority' => $t->priority->value, 'status' => $t->status->value,
                'requester_id' => $t->requester_id, 'assignee_id' => $t->assignee_id,
                'first_response_due_at' => $ms($t->first_response_due_at), 'resolution_due_at' => $ms($t->resolution_due_at),
                'first_responded_at' => $ms($t->first_responded_at), 'sla_paused_at' => $ms($t->sla_paused_at),
                'sla_paused_minutes' => $t->sla_paused_minutes, 'resolved_at' => $ms($t->resolved_at), 'closed_at' => $ms($t->closed_at),
                'satisfaction_rating' => $t->satisfaction_rating, 'satisfaction_comment' => $t->satisfaction_comment,
                'created_at' => $ms($t->created_at), 'updated_at' => $ms($t->updated_at),
            ]),
            'comments' => TicketComment::orderBy('id')->get()->map(fn ($c) => [
                'id' => $c->id, 'ticket_id' => $c->ticket_id, 'user_id' => $c->user_id, 'body' => $c->body,
                'is_internal' => $c->is_internal, 'created_at' => $ms($c->created_at),
            ]),
            'attachments' => TicketAttachment::orderBy('id')->get(['id', 'ticket_id', 'comment_id', 'original_name', 'size']),
            'activities' => TicketActivity::orderBy('id')->get()->map(fn ($a) => [
                'id' => $a->id, 'ticket_id' => $a->ticket_id, 'user_id' => $a->user_id, 'type' => $a->type,
                'properties' => $a->properties, 'created_at' => $ms($a->created_at),
            ]),
            'articles' => Article::orderBy('id')->get()->map(fn (Article $a) => $a->only('id', 'title', 'slug', 'category_id', 'author_id', 'body', 'is_published', 'views') + [
                'updated_at' => $ms($a->updated_at),
            ]),
            'notifications' => DB::table('notifications')->orderBy('created_at')->get()->map(fn ($n) => [
                'id' => $n->id, 'user_id' => $n->notifiable_id, 'data' => json_decode($n->data, true),
                'read_at' => $ms($n->read_at), 'created_at' => $ms($n->created_at),
            ]),
        ];

        file_put_contents(base_path($this->argument('path')), json_encode($snapshot, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        $this->info("Snapshot demo ditulis ke {$this->argument('path')} (".count($snapshot['tickets']).' tiket).');

        return self::SUCCESS;
    }
}
