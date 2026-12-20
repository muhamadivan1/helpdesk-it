<?php

namespace App\Http\Controllers;

use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Http\Requests\StoreTicketRequest;
use App\Http\Resources\TicketResource;
use App\Models\Article;
use App\Models\Category;
use App\Models\Ticket;
use App\Models\User;
use App\Services\TicketService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class TicketController extends Controller
{
    public function __construct(private readonly TicketService $tickets) {}

    /** Daftar tiket dengan filter. Pelapor hanya melihat tiketnya sendiri. */
    public function index(Request $request): Response
    {
        $user = $request->user();
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'string'],
            'priority' => ['nullable', 'string'],
            'category' => ['nullable', 'integer'],
            'assignee' => ['nullable', 'string'],
        ]);
        $status = $filters['status'] ?? 'active';

        $query = Ticket::query()
            ->visibleTo($user)
            ->with(['category', 'requester', 'assignee'])
            ->withCount('comments')
            ->search($filters['q'] ?? null)
            ->when($status === 'active', fn ($q) => $q->active())
            ->when($status !== 'active' && $status !== 'all', fn ($q) => $q->where('status', $status))
            ->when($filters['priority'] ?? null, fn ($q, $p) => $q->where('priority', $p))
            ->when($filters['category'] ?? null, fn ($q, $c) => $q->where('category_id', $c));

        if ($user->isStaff()) {
            match ($filters['assignee'] ?? null) {
                'me' => $query->where('assignee_id', $user->id),
                'unassigned' => $query->whereNull('assignee_id'),
                default => null,
            };
        }

        // Tiket aktif: yang paling mendesak & paling dekat tenggatnya di atas.
        if ($status === 'active') {
            $query->orderByRaw("FIELD(priority, 'urgent', 'high', 'medium', 'low')")->orderBy('resolution_due_at');
        } else {
            $query->latest()->latest('id');
        }

        return Inertia::render('Tickets/Index', [
            'tickets' => TicketResource::collection($query->paginate(15)->withQueryString()),
            'filters' => ['status' => $status] + $filters,
            'options' => $this->options(),
        ]);
    }

    public function create(Request $request): Response
    {
        return Inertia::render('Tickets/Create', [
            'options' => $this->options(),
            // Saran artikel basis pengetahuan saat pengguna mengetik judul (partial reload)
            'suggestions' => Inertia::optional(fn () => Article::published()
                ->search($request->string('q')->toString())
                ->limit(5)
                ->get(['title', 'slug'])),
        ]);
    }

    public function store(StoreTicketRequest $request): RedirectResponse
    {
        $ticket = $this->tickets->create($request->user(), $request->safe()->except('attachments'), $request->file('attachments', []));

        return redirect()->route('tickets.show', $ticket)->with('success', "Tiket {$ticket->code} berhasil dibuat.");
    }

    public function show(Request $request, Ticket $ticket): Response
    {
        Gate::authorize('view', $ticket);
        $user = $request->user();
        $ticket->load(['category', 'requester', 'assignee']);

        $comments = $ticket->comments()
            ->with(['user', 'attachments'])
            ->when(! $user->isStaff(), fn ($q) => $q->where('is_internal', false))
            ->get()
            ->map(fn ($c) => [
                'id' => $c->id,
                'body' => $c->body,
                'is_internal' => $c->is_internal,
                'created_at' => $c->created_at->toIso8601String(),
                'user' => ['id' => $c->user->id, 'name' => $c->user->name, 'is_staff' => $c->user->isStaff()],
                'attachments' => $c->attachments->map->only('id', 'original_name', 'size'),
            ]);

        $allowedStatuses = collect(TicketStatus::cases())
            ->filter(fn (TicketStatus $s) => $user->can('changeStatus', [$ticket, $s]))
            ->map(fn (TicketStatus $s) => ['value' => $s->value, 'label' => $s->label()])
            ->values();

        return Inertia::render('Tickets/Show', [
            'ticket' => (new TicketResource($ticket))->resolve() + [
                'description' => $ticket->description,
                'satisfaction_rating' => $ticket->satisfaction_rating,
                'satisfaction_comment' => $ticket->satisfaction_comment,
                'resolved_at' => $ticket->resolved_at?->toIso8601String(),
                'closed_at' => $ticket->closed_at?->toIso8601String(),
                'first_responded_at' => $ticket->first_responded_at?->toIso8601String(),
                'attachments' => $ticket->attachments()->whereNull('comment_id')->get()->map->only('id', 'original_name', 'size'),
            ],
            'comments' => $comments,
            'activities' => $ticket->activities()->with('user')->get()->map(fn ($a) => [
                'id' => $a->id,
                'type' => $a->type,
                'properties' => $a->properties,
                'user' => $a->user?->name,
                'created_at' => $a->created_at->toIso8601String(),
            ])->when(! $user->isStaff(), fn ($c) => $c->reject(fn ($a) => $a['type'] === 'commented' && ($a['properties']['internal'] ?? false))->values()),
            'can' => [
                'comment' => $user->can('comment', $ticket),
                'manage' => $user->can('manage', $ticket),
                'rate' => $user->can('rate', $ticket),
                'statuses' => $allowedStatuses,
            ],
            'agents' => $user->isStaff() ? User::assignable()->orderBy('name')->get(['id', 'name']) : [],
            'priorities' => TicketPriority::options(),
        ]);
    }

    private function options(): array
    {
        return [
            'statuses' => TicketStatus::options(),
            'priorities' => TicketPriority::options(),
            'categories' => Category::where('is_active', true)->orderBy('name')->get(['id', 'name', 'description']),
        ];
    }
}
