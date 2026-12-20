<?php

namespace App\Http\Controllers;

use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Http\Requests\StoreCommentRequest;
use App\Models\Ticket;
use App\Models\TicketAttachment;
use App\Models\User;
use App\Services\TicketService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Aksi pada satu tiket: balas, ubah status, tugaskan, ubah prioritas, beri nilai.
 * Validasi & izin di sini, aturan bisnis di TicketService.
 */
class TicketActionController extends Controller
{
    public function __construct(private readonly TicketService $tickets) {}

    public function comment(StoreCommentRequest $request, Ticket $ticket): RedirectResponse
    {
        $this->tickets->addComment(
            $ticket,
            $request->user(),
            $request->validated('body'),
            $request->boolean('is_internal'),
            $request->file('attachments', []),
        );

        return back()->with('success', $request->boolean('is_internal') ? 'Catatan internal disimpan.' : 'Balasan terkirim.');
    }

    public function status(Request $request, Ticket $ticket): RedirectResponse
    {
        $to = TicketStatus::from($request->validate(['status' => ['required', Rule::enum(TicketStatus::class)]])['status']);
        Gate::authorize('changeStatus', [$ticket, $to]);

        $this->tickets->changeStatus($ticket, $to, $request->user());

        return back()->with('success', "Status diubah menjadi \"{$to->label()}\".");
    }

    public function assign(Request $request, Ticket $ticket): RedirectResponse
    {
        Gate::authorize('manage', $ticket);
        $data = $request->validate(['assignee_id' => ['nullable', 'integer', Rule::exists('users', 'id')]]);
        $agent = isset($data['assignee_id']) ? User::find($data['assignee_id']) : null;

        $this->tickets->assign($ticket, $agent, $request->user());

        return back()->with('success', $agent ? "Tiket ditugaskan ke {$agent->name}." : 'Penugasan dilepas.');
    }

    public function priority(Request $request, Ticket $ticket): RedirectResponse
    {
        Gate::authorize('manage', $ticket);
        $data = $request->validate(['priority' => ['required', Rule::enum(TicketPriority::class)]]);

        $this->tickets->changePriority($ticket, TicketPriority::from($data['priority']), $request->user());

        return back()->with('success', 'Prioritas diubah, tenggat SLA dihitung ulang.');
    }

    public function rate(Request $request, Ticket $ticket): RedirectResponse
    {
        Gate::authorize('rate', $ticket);
        $data = $request->validate([
            'rating' => ['required', 'integer', 'between:1,5'],
            'comment' => ['nullable', 'string', 'max:500'],
        ]);

        $this->tickets->rate($ticket, $data['rating'], $data['comment'] ?? null, $request->user());

        return back()->with('success', 'Terima kasih atas penilaian Anda.');
    }

    /** Unduh lampiran: hanya untuk yang boleh melihat tiketnya. */
    public function attachment(Request $request, TicketAttachment $attachment): StreamedResponse
    {
        $attachment->load('ticket', 'comment');
        Gate::authorize('view', $attachment->ticket);
        // Lampiran pada catatan internal tidak boleh diunduh pelapor
        abort_if($attachment->comment?->is_internal && ! $request->user()->isStaff(), 403);

        return Storage::disk('local')->download($attachment->path, $attachment->original_name);
    }
}
