<?php

namespace App\Notifications;

use App\Models\Ticket;
use Illuminate\Notifications\Notification;

/**
 * Notifikasi in-app (tabel notifications) untuk semua kejadian tiket.
 * Satu kelas dengan "pesan" berbeda agar sederhana; tambah channel mail
 * di via() bila SMTP sudah tersedia.
 */
class TicketNotification extends Notification
{
    public function __construct(
        public readonly Ticket $ticket,
        public readonly string $event,
        public readonly string $message,
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'ticket_id' => $this->ticket->id,
            'code' => $this->ticket->code,
            'title' => $this->ticket->title,
            'event' => $this->event,
            'message' => $this->message,
        ];
    }
}
