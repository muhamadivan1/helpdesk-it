<?php

namespace App\Console\Commands;

use App\Services\TicketService;
use Illuminate\Console\Command;

class AutoCloseResolvedTickets extends Command
{
    protected $signature = 'tickets:auto-close {--days= : Jumlah hari sejak diselesaikan}';

    protected $description = 'Tutup otomatis tiket berstatus Selesai yang tidak dikonfirmasi pelapor';

    public function handle(TicketService $tickets): int
    {
        $days = (int) ($this->option('days') ?? config('helpdesk.auto_close_days'));
        $count = $tickets->autoCloseResolved($days);
        $this->info("{$count} tiket ditutup otomatis (selesai lebih dari {$days} hari).");

        return self::SUCCESS;
    }
}
