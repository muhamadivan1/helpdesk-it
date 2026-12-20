<?php

namespace App\Http\Controllers;

use App\Enums\TicketStatus;
use App\Http\Resources\TicketResource;
use App\Models\Article;
use App\Models\Category;
use App\Models\Ticket;
use App\Models\User;
use App\Services\SlaService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Dashboard yang isinya menyesuaikan peran:
 *  - Pelapor: ringkasan tiketnya + artikel populer
 *  - Teknisi: antrean pribadi + tiket yang hampir/sudah melewati SLA
 *  - Admin: statistik layanan, tren, kategori, beban kerja teknisi
 */
class DashboardController extends Controller
{
    public function __invoke(Request $request, SlaService $sla): Response
    {
        $user = $request->user();
        $data = ['role' => $user->role->value];

        if (! $user->isStaff()) {
            $mine = Ticket::where('requester_id', $user->id);
            $data['counts'] = [
                'active' => (clone $mine)->active()->count(),
                'waiting' => (clone $mine)->where('status', TicketStatus::WaitingUser->value)->count(),
                'resolved' => (clone $mine)->where('status', TicketStatus::Resolved->value)->count(),
                'total' => (clone $mine)->count(),
            ];
            $data['recent'] = TicketResource::collection((clone $mine)->with(['category', 'assignee'])->latest()->limit(5)->get())->resolve();
            $data['articles'] = Article::published()->orderByDesc('views')->limit(5)->get(['title', 'slug', 'views']);

            return Inertia::render('Dashboard', $data);
        }

        // Tiket aktif milik teknisi ini, urut tenggat terdekat
        $queue = Ticket::active()->where('assignee_id', $user->id)
            ->with(['category', 'requester', 'assignee'])
            ->orderByRaw('COALESCE(sla_paused_at, resolution_due_at)')
            ->limit(8)->get();

        $active = Ticket::active()->get();
        $breached = $active->filter(fn (Ticket $t) => in_array('breached', array_column($sla->state($t), 'status'), true));

        $data['counts'] = [
            'my_active' => Ticket::active()->where('assignee_id', $user->id)->count(),
            'unassigned' => Ticket::active()->whereNull('assignee_id')->count(),
            'all_active' => $active->count(),
            'breached' => $breached->count(),
            'resolved_today' => Ticket::whereDate('resolved_at', today())->count(),
        ];
        $data['queue'] = TicketResource::collection($queue)->resolve();

        if ($user->isAdmin()) {
            $data['admin'] = $this->adminStats();
        }

        return Inertia::render('Dashboard', $data);
    }

    private function adminStats(): array
    {
        $from = now()->subDays(29)->startOfDay();
        $month = Ticket::where('created_at', '>=', $from);

        // Kepatuhan SLA 30 hari terakhir dari tiket yang sudah direspons / diselesaikan
        $responded = (clone $month)->whereNotNull('first_responded_at');
        $resolved = (clone $month)->whereNotNull('resolved_at');
        $pct = fn (int $ok, int $total) => $total ? round($ok / $total * 100, 1) : null;

        $days = collect(range(13, 0))->map(fn ($i) => now()->subDays($i)->toDateString());
        $created = Ticket::where('created_at', '>=', now()->subDays(13)->startOfDay())
            ->selectRaw('DATE(created_at) d, COUNT(*) n')->groupBy('d')->pluck('n', 'd');
        $done = Ticket::where('resolved_at', '>=', now()->subDays(13)->startOfDay())
            ->selectRaw('DATE(resolved_at) d, COUNT(*) n')->groupBy('d')->pluck('n', 'd');

        return [
            'sla_response' => $pct((clone $responded)->whereColumn('first_responded_at', '<=', 'first_response_due_at')->count(), $responded->count()),
            'sla_resolution' => $pct((clone $resolved)->whereColumn('resolved_at', '<=', 'resolution_due_at')->count(), $resolved->count()),
            'csat' => round((float) Ticket::whereNotNull('satisfaction_rating')->where('created_at', '>=', $from)->avg('satisfaction_rating'), 2) ?: null,
            'trend' => $days->map(fn ($d) => ['date' => $d, 'created' => (int) ($created[$d] ?? 0), 'resolved' => (int) ($done[$d] ?? 0)]),
            'by_category' => Category::withCount(['tickets as active' => fn ($q) => $q->active()])
                ->orderByDesc('active')->get(['id', 'name'])->map->only('name', 'active'),
            'by_priority' => Ticket::active()->select('priority', DB::raw('COUNT(*) as n'))->groupBy('priority')->pluck('n', 'priority'),
            'workload' => User::assignable()
                ->withCount([
                    'assignedTickets as active' => fn ($q) => $q->active(),
                    'assignedTickets as resolved_30d' => fn ($q) => $q->where('resolved_at', '>=', $from),
                ])
                ->orderByDesc('active')->get(['id', 'name', 'role'])
                ->map(fn ($u) => ['name' => $u->name, 'role' => $u->role->label(), 'active' => $u->active, 'resolved_30d' => $u->resolved_30d]),
        ];
    }
}
