<?php

namespace App\Services;

use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Models\Category;
use App\Models\Ticket;
use App\Models\TicketComment;
use App\Models\User;
use App\Notifications\TicketNotification;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Semua perubahan pada tiket lewat kelas ini, supaya aturan bisnis
 * (SLA, penugasan, riwayat, notifikasi) selalu dijalankan konsisten,
 * dari controller mana pun perubahan itu datang.
 */
class TicketService
{
    public function __construct(
        private readonly SlaService $sla,
        private readonly AssignmentService $assignment,
    ) {}

    /**
     * @param  array{title: string, description: string, category_id: int, priority: string}  $data
     * @param  list<UploadedFile>  $files
     */
    public function create(User $requester, array $data, array $files = []): Ticket
    {
        $ticket = DB::transaction(function () use ($requester, $data, $files) {
            $priority = TicketPriority::from($data['priority']);
            $now = now();
            [$responseDue, $resolutionDue] = $this->sla->dueDates($priority, $now);
            $category = Category::findOrFail($data['category_id']);
            $agent = $this->assignment->pickAgent($category);

            $ticket = Ticket::create([
                'title' => $data['title'],
                'description' => $data['description'],
                'category_id' => $category->id,
                'priority' => $priority,
                'status' => TicketStatus::Open,
                'requester_id' => $requester->id,
                'assignee_id' => $agent?->id,
                'first_response_due_at' => $responseDue,
                'resolution_due_at' => $resolutionDue,
                'sla_paused_minutes' => 0,
            ]);

            // Kode dibentuk dari ID agar unik tanpa race condition: TKT-2026-00042
            $ticket->code = sprintf('TKT-%s-%05d', $now->format('Y'), $ticket->id);
            $ticket->save();

            $ticket->log('created', $requester, ['priority' => $priority->value]);
            if ($agent) {
                $ticket->log('assigned', null, ['to' => $agent->name, 'auto' => true]);
            }
            $this->storeAttachments($ticket, null, $requester, $files);

            return $ticket;
        });

        $ticket->assignee?->notify(new TicketNotification($ticket, 'assigned', "Tiket baru ditugaskan ke Anda: {$ticket->title}"));

        return $ticket;
    }

    public function assign(Ticket $ticket, ?User $agent, User $actor): void
    {
        if ($agent && (! $agent->isStaff() || ! $agent->is_active)) {
            throw ValidationException::withMessages(['assignee_id' => 'Tiket hanya bisa ditugaskan ke teknisi aktif.']);
        }
        if ($ticket->assignee_id === $agent?->id) {
            return;
        }

        $ticket->update(['assignee_id' => $agent?->id]);
        $ticket->log('assigned', $actor, ['to' => $agent?->name]);

        if ($agent && $agent->id !== $actor->id) {
            $agent->notify(new TicketNotification($ticket, 'assigned', "{$actor->name} menugaskan tiket ke Anda."));
        }
    }

    public function changeStatus(Ticket $ticket, TicketStatus $to, User $actor): void
    {
        $from = $ticket->status;
        if (! $from->canTransitionTo($to)) {
            throw ValidationException::withMessages([
                'status' => "Status tidak bisa diubah dari \"{$from->label()}\" ke \"{$to->label()}\".",
            ]);
        }

        DB::transaction(function () use ($ticket, $from, $to, $actor) {
            $now = now();

            // Jam SLA penyelesaian berhenti selama menunggu jawaban pelapor.
            if ($to === TicketStatus::WaitingUser) {
                $this->sla->pause($ticket, $now);
            } elseif ($from === TicketStatus::WaitingUser) {
                $this->sla->resume($ticket, $now);
            }

            match ($to) {
                TicketStatus::Resolved => $ticket->resolved_at = $now,
                TicketStatus::Closed, TicketStatus::Cancelled => $ticket->closed_at = $now,
                default => null,
            };
            if ($from === TicketStatus::Resolved && $to === TicketStatus::InProgress) {
                $ticket->resolved_at = null; // dibuka ulang
            }

            $ticket->status = $to;
            $ticket->save();
            $ticket->log('status_changed', $actor, ['from' => $from->value, 'to' => $to->value]);
        });

        $this->notifyOtherParty($ticket, $actor, 'status_changed', "Status tiket berubah menjadi \"{$to->label()}\".");
    }

    public function changePriority(Ticket $ticket, TicketPriority $priority, User $actor): void
    {
        $from = $ticket->priority;
        if ($from === $priority) {
            return;
        }
        $ticket->priority = $priority;
        $this->sla->recalculate($ticket);
        $ticket->save();
        $ticket->log('priority_changed', $actor, ['from' => $from->value, 'to' => $priority->value]);
    }

    /** @param  list<UploadedFile>  $files */
    public function addComment(Ticket $ticket, User $actor, string $body, bool $internal = false, array $files = []): TicketComment
    {
        $internal = $internal && $actor->isStaff(); // pelapor tidak bisa membuat catatan internal

        $comment = DB::transaction(function () use ($ticket, $actor, $body, $internal, $files) {
            $comment = $ticket->comments()->create(['user_id' => $actor->id, 'body' => $body, 'is_internal' => $internal]);
            $this->storeAttachments($ticket, $comment, $actor, $files);
            $ticket->log('commented', $actor, ['internal' => $internal]);

            if (! $internal && $actor->isStaff() && ! $ticket->first_responded_at) {
                $ticket->first_responded_at = now(); // respons pertama untuk SLA
                $ticket->save();
            }

            return $comment;
        });

        if ($internal) {
            return $comment;
        }

        // Alur otomatis yang umum di helpdesk:
        if ($actor->isStaff() && $ticket->status === TicketStatus::Open) {
            $this->changeStatus($ticket, TicketStatus::InProgress, $actor);
        } elseif (! $actor->isStaff() && $ticket->status === TicketStatus::WaitingUser) {
            $this->changeStatus($ticket, TicketStatus::InProgress, $actor);
        }

        $this->notifyOtherParty($ticket, $actor, 'commented', "{$actor->name} membalas tiket.");

        return $comment;
    }

    public function rate(Ticket $ticket, int $rating, ?string $comment, User $actor): void
    {
        $ticket->update(['satisfaction_rating' => $rating, 'satisfaction_comment' => $comment]);
        $ticket->log('rated', $actor, ['rating' => $rating]);
    }

    /** Tutup otomatis tiket "Selesai" yang tidak dikonfirmasi pelapor. */
    public function autoCloseResolved(int $days): int
    {
        $count = 0;
        Ticket::where('status', TicketStatus::Resolved->value)
            ->where('resolved_at', '<=', now()->subDays($days))
            ->each(function (Ticket $ticket) use (&$count, $days) {
                $ticket->update(['status' => TicketStatus::Closed, 'closed_at' => now()]);
                $ticket->log('status_changed', null, ['from' => 'resolved', 'to' => 'closed', 'auto' => true]);
                $ticket->requester->notify(new TicketNotification(
                    $ticket,
                    'status_changed',
                    "Tiket ditutup otomatis karena tidak dikonfirmasi dalam {$days} hari.",
                ));
                $count++;
            });

        return $count;
    }

    /** @param  list<UploadedFile>  $files */
    private function storeAttachments(Ticket $ticket, ?TicketComment $comment, User $actor, array $files): void
    {
        foreach ($files as $file) {
            $ticket->attachments()->create([
                'comment_id' => $comment?->id,
                'user_id' => $actor->id,
                'original_name' => mb_substr($file->getClientOriginalName(), 0, 200),
                // Nama file di disk acak (hashName), disimpan di disk privat
                'path' => $file->store("attachments/{$ticket->id}", 'local'),
                'mime_type' => $file->getMimeType() ?? 'application/octet-stream',
                'size' => $file->getSize(),
            ]);
        }
    }

    private function notifyOtherParty(Ticket $ticket, User $actor, string $event, string $message): void
    {
        $ticket->loadMissing('requester', 'assignee');
        $recipient = $actor->id === $ticket->requester_id ? $ticket->assignee : $ticket->requester;
        if ($recipient && $recipient->id !== $actor->id) {
            $recipient->notify(new TicketNotification($ticket, $event, $message));
        }
    }
}
