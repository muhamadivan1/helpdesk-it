<?php

namespace App\Http\Controllers;

use App\Models\Ticket;
use App\Support\BusinessHours;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Laporan kinerja layanan untuk Admin IT: volume, kepatuhan SLA,
 * waktu respons & penyelesaian rata-rata, kepuasan, per kategori dan per teknisi.
 */
class ReportController extends Controller
{
    public function index(Request $request, BusinessHours $hours): Response
    {
        [$from, $to] = $this->range($request);
        $tickets = $this->query($from, $to)->with(['category:id,name', 'assignee:id,name'])->get();

        $summary = $this->summarize($tickets, $hours);
        $group = fn (string $key) => $tickets->groupBy($key)->map(fn ($items, $name) => ['name' => $name ?: 'Belum ditugaskan'] + $this->summarize($items, $hours))->values();

        return Inertia::render('Reports/Index', [
            'filters' => ['from' => $from->toDateString(), 'to' => $to->toDateString()],
            'summary' => $summary,
            'byCategory' => $group('category.name'),
            'byAgent' => $group('assignee.name'),
        ]);
    }

    /** Ekspor CSV (UTF-8 BOM agar rapi di Excel). */
    public function export(Request $request): StreamedResponse
    {
        [$from, $to] = $this->range($request);
        $filename = "laporan-tiket-{$from->toDateString()}_{$to->toDateString()}.csv";

        return response()->streamDownload(function () use ($from, $to) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Kode', 'Judul', 'Kategori', 'Prioritas', 'Status', 'Pelapor', 'Teknisi', 'Dibuat', 'Respons Pertama', 'Selesai', 'SLA Respons', 'SLA Penyelesaian', 'Nilai']);
            $this->query($from, $to)->with(['category:id,name', 'requester:id,name', 'assignee:id,name'])->orderBy('id')
                ->chunk(200, function ($chunk) use ($out) {
                    foreach ($chunk as $t) {
                        fputcsv($out, array_map([$this, 'safeCell'], [
                            $t->code, $t->title, $t->category->name, $t->priority->label(), $t->status->label(),
                            $t->requester->name, $t->assignee?->name ?? '-',
                            $t->created_at->format('Y-m-d H:i'), $t->first_responded_at?->format('Y-m-d H:i') ?? '-',
                            $t->resolved_at?->format('Y-m-d H:i') ?? '-',
                            $t->first_responded_at ? ($t->first_responded_at <= $t->first_response_due_at ? 'Tercapai' : 'Terlambat') : '-',
                            $t->resolved_at ? ($t->resolved_at <= $t->resolution_due_at ? 'Tercapai' : 'Terlambat') : '-',
                            $t->satisfaction_rating ?? '-',
                        ]));
                    }
                });
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** Cegah CSV/formula injection saat dibuka di Excel. */
    public function safeCell(mixed $value): string
    {
        $value = (string) $value;

        return preg_match('/^[=+\-@\t\r]/', $value) ? "'{$value}" : $value;
    }

    private function summarize($tickets, BusinessHours $hours): array
    {
        $responded = $tickets->whereNotNull('first_responded_at');
        $resolved = $tickets->whereNotNull('resolved_at');
        $rated = $tickets->whereNotNull('satisfaction_rating');
        $pct = fn (int $ok, int $n) => $n ? round($ok / $n * 100, 1) : null;

        return [
            'total' => $tickets->count(),
            'resolved' => $resolved->count(),
            'sla_response' => $pct($responded->filter(fn ($t) => $t->first_responded_at <= $t->first_response_due_at)->count(), $responded->count()),
            'sla_resolution' => $pct($resolved->filter(fn ($t) => $t->resolved_at <= $t->resolution_due_at)->count(), $resolved->count()),
            // Rata-rata dalam menit JAM KERJA, konsisten dengan cara SLA diukur
            'avg_response_minutes' => $responded->count() ? (int) round($responded->avg(fn ($t) => $hours->minutesBetween($t->created_at, $t->first_responded_at))) : null,
            'avg_resolution_minutes' => $resolved->count() ? (int) round($resolved->avg(fn ($t) => max(0, $hours->minutesBetween($t->created_at, $t->resolved_at) - $t->sla_paused_minutes))) : null,
            'csat' => $rated->count() ? round($rated->avg('satisfaction_rating'), 2) : null,
        ];
    }

    private function query(CarbonImmutable $from, CarbonImmutable $to): Builder
    {
        return Ticket::query()->whereBetween('created_at', [$from->startOfDay(), $to->endOfDay()]);
    }

    /** @return array{0: CarbonImmutable, 1: CarbonImmutable} */
    private function range(Request $request): array
    {
        $data = $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
        ]);

        return [
            CarbonImmutable::parse($data['from'] ?? now()->subDays(29)->toDateString()),
            CarbonImmutable::parse($data['to'] ?? now()->toDateString()),
        ];
    }
}
