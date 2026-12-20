<?php

namespace App\Policies;

use App\Enums\TicketStatus;
use App\Models\Ticket;
use App\Models\User;

/**
 * Siapa boleh melakukan apa pada tiket.
 * Pelapor: hanya tiket miliknya. Teknisi & admin: semua tiket.
 */
class TicketPolicy
{
    public function view(User $user, Ticket $ticket): bool
    {
        return $user->isStaff() || $ticket->requester_id === $user->id;
    }

    public function comment(User $user, Ticket $ticket): bool
    {
        return $this->view($user, $ticket)
            && ! in_array($ticket->status, [TicketStatus::Closed, TicketStatus::Cancelled], true);
    }

    public function manage(User $user, Ticket $ticket): bool
    {
        return $user->isStaff();
    }

    /** Status yang boleh dipilih pengguna ini untuk tiket ini. */
    public function changeStatus(User $user, Ticket $ticket, TicketStatus $to): bool
    {
        if (! $ticket->status->canTransitionTo($to)) {
            return false;
        }
        if ($user->isStaff()) {
            return $to !== TicketStatus::Cancelled; // pembatalan adalah hak pelapor
        }

        // Pelapor: batalkan tiket yang belum ditangani, konfirmasi selesai, atau buka ulang.
        return $ticket->requester_id === $user->id && match ($to) {
            TicketStatus::Cancelled => $ticket->status === TicketStatus::Open,
            TicketStatus::Closed, TicketStatus::InProgress => $ticket->status === TicketStatus::Resolved,
            default => false,
        };
    }

    public function rate(User $user, Ticket $ticket): bool
    {
        return $ticket->requester_id === $user->id
            && in_array($ticket->status, [TicketStatus::Resolved, TicketStatus::Closed], true)
            && $ticket->satisfaction_rating === null;
    }
}
