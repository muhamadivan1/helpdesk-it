<?php

namespace App\Services;

use App\Enums\TicketPriority;
use App\Models\SlaPolicy;
use App\Models\Ticket;
use App\Support\BusinessHours;
use Carbon\CarbonImmutable;
use DateTimeInterface;

/**
 * Semua aturan SLA ada di sini:
 *  - menghitung tenggat respons & penyelesaian dalam JAM KERJA,
 *  - menghentikan jam penyelesaian saat menunggu pelapor,
 *  - menilai status SLA (tercapai, terlambat, hampir terlambat, aman, dijeda).
 */
class SlaService
{
    public function __construct(private readonly BusinessHours $hours) {}

    /** @return array{0: CarbonImmutable, 1: CarbonImmutable} [tenggat respons, tenggat penyelesaian] */
    public function dueDates(TicketPriority $priority, DateTimeInterface $createdAt, int $pausedMinutes = 0): array
    {
        $policy = SlaPolicy::for($priority);

        return [
            $this->hours->addMinutes($createdAt, $policy->response_minutes),
            $this->hours->addMinutes($createdAt, $policy->resolution_minutes + $pausedMinutes),
        ];
    }

    /** Hitung ulang tenggat (dipakai saat prioritas diubah). */
    public function recalculate(Ticket $ticket): void
    {
        [$response, $resolution] = $this->dueDates($ticket->priority, $ticket->created_at, $ticket->sla_paused_minutes);
        if (! $ticket->first_responded_at) {
            $ticket->first_response_due_at = $response;
        }
        $ticket->resolution_due_at = $resolution;
    }

    public function pause(Ticket $ticket, DateTimeInterface $at): void
    {
        $ticket->sla_paused_at ??= $at;
    }

    /** Lanjutkan jam SLA: durasi jeda (jam kerja) ditambahkan ke tenggat penyelesaian. */
    public function resume(Ticket $ticket, DateTimeInterface $at): void
    {
        if (! $ticket->sla_paused_at) {
            return;
        }
        $ticket->sla_paused_minutes += $this->hours->minutesBetween($ticket->sla_paused_at, $at);
        $ticket->sla_paused_at = null;
        [, $ticket->resolution_due_at] = $this->dueDates($ticket->priority, $ticket->created_at, $ticket->sla_paused_minutes);
    }

    /**
     * Status SLA untuk ditampilkan.
     *
     * @return array{response: array, resolution: array}
     */
    public function state(Ticket $ticket, ?DateTimeInterface $now = null): array
    {
        $now = CarbonImmutable::instance($now ?? now());
        $policy = SlaPolicy::for($ticket->priority);

        $response = $this->evaluate(
            due: $ticket->first_response_due_at,
            doneAt: $ticket->first_responded_at,
            target: $policy->response_minutes,
            now: $now,
            open: $ticket->status->isActive(),
        );

        $resolution = $ticket->sla_paused_at
            ? ['status' => 'paused', 'due_at' => $ticket->resolution_due_at?->toIso8601String(), 'remaining_minutes' => null]
            : $this->evaluate(
                due: $ticket->resolution_due_at,
                doneAt: $ticket->resolved_at,
                target: $policy->resolution_minutes,
                now: $now,
                open: $ticket->status->isActive(),
            );

        return ['response' => $response, 'resolution' => $resolution];
    }

    private function evaluate(?DateTimeInterface $due, ?DateTimeInterface $doneAt, int $target, CarbonImmutable $now, bool $open): array
    {
        $result = ['due_at' => $due?->format(DATE_ATOM), 'remaining_minutes' => null];

        if ($doneAt) {
            return $result + ['status' => $doneAt <= $due ? 'met' : 'breached'];
        }
        if (! $open || ! $due) {
            return $result + ['status' => 'none'];
        }
        if ($now > $due) {
            return $result + ['status' => 'breached'];
        }

        $remaining = $this->hours->minutesBetween($now, $due);
        $atRisk = $remaining <= max(15, (int) round($target * config('helpdesk.at_risk_threshold')));

        return ['due_at' => $result['due_at'], 'remaining_minutes' => $remaining, 'status' => $atRisk ? 'at_risk' : 'on_track'];
    }
}
