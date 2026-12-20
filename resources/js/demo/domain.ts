/**
 * Port TypeScript dari aturan bisnis Laravel (TicketStatus, SlaService,
 * AssignmentService, TicketService, TicketPolicy) untuk mode demo di browser.
 */
import { hours } from './businessHours';
import type { DemoDb, Priority, Status, TicketRow, UserRow } from './types';

export const STATUS_LABEL: Record<Status, string> = {
    open: 'Baru',
    in_progress: 'Dikerjakan',
    waiting_user: 'Menunggu Pelapor',
    resolved: 'Selesai',
    closed: 'Ditutup',
    cancelled: 'Dibatalkan',
};
export const PRIORITY_LABEL: Record<Priority, string> = { low: 'Rendah', medium: 'Sedang', high: 'Tinggi', urgent: 'Mendesak' };
export const ROLE_LABEL = { requester: 'Pelapor', agent: 'Teknisi', admin: 'Admin IT' } as const;
export const ACTIVE: Status[] = ['open', 'in_progress', 'waiting_user'];

const TRANSITIONS: Record<Status, Status[]> = {
    open: ['in_progress', 'waiting_user', 'resolved', 'cancelled'],
    in_progress: ['waiting_user', 'resolved'],
    waiting_user: ['in_progress', 'resolved'],
    resolved: ['closed', 'in_progress'],
    closed: [],
    cancelled: [],
};

export class DomainError extends Error {
    constructor(
        public field: string,
        message: string,
    ) {
        super(message);
    }
}

export const isStaff = (u: UserRow) => u.role !== 'requester';
export const canTransition = (from: Status, to: Status) => TRANSITIONS[from].includes(to);

export class Helpdesk {
    constructor(
        private db: DemoDb,
        private now: () => number = () => Date.now(),
    ) {}

    private id() {
        return ++this.db.seq;
    }
    user(id: number | null) {
        return this.db.users.find((u) => u.id === id);
    }
    log(ticket: TicketRow, type: string, actor: UserRow | null, properties: Record<string, unknown> | null = null) {
        this.db.activities.push({ id: this.id(), ticket_id: ticket.id, user_id: actor?.id ?? null, type, properties, created_at: this.now() });
    }
    notify(user: UserRow | undefined, ticket: TicketRow, event: string, message: string) {
        if (!user) return;
        this.db.notifications.push({
            id: `n${this.id()}`,
            user_id: user.id,
            data: { ticket_id: ticket.id, code: ticket.code, title: ticket.title, event, message },
            read_at: null,
            created_at: this.now(),
        });
    }

    // ---------- SLA ----------
    dueDates(priority: Priority, createdAt: number, pausedMinutes = 0) {
        const p = this.db.sla[priority];
        return [hours.addMinutes(createdAt, p.response), hours.addMinutes(createdAt, p.resolution + pausedMinutes)] as const;
    }

    slaState(t: TicketRow, now = this.now()) {
        const policy = this.db.sla[t.priority];
        const open = ACTIVE.includes(t.status);
        const evaluate = (due: number, done: number | null, target: number) => {
            const base = { due_at: new Date(due).toISOString(), remaining_minutes: null as number | null };
            if (done) return { ...base, status: done <= due ? 'met' : 'breached' };
            if (!open) return { ...base, status: 'none' };
            if (now > due) return { ...base, status: 'breached' };
            const remaining = hours.minutesBetween(now, due);
            const atRisk = remaining <= Math.max(15, Math.round(target * 0.25));
            return { ...base, remaining_minutes: remaining, status: atRisk ? 'at_risk' : 'on_track' };
        };
        return {
            response: evaluate(t.first_response_due_at, t.first_responded_at, policy.response),
            resolution: t.sla_paused_at
                ? { status: 'paused', due_at: new Date(t.resolution_due_at).toISOString(), remaining_minutes: null }
                : evaluate(t.resolution_due_at, t.resolved_at, policy.resolution),
        };
    }

    // ---------- Penugasan otomatis ----------
    pickAgent(categoryId: number): UserRow | undefined {
        const cat = this.db.categories.find((c) => c.id === categoryId);
        const def = this.user(cat?.default_agent_id ?? null);
        if (def && def.is_active && isStaff(def)) return def;
        const load = (u: UserRow) => this.db.tickets.filter((t) => t.assignee_id === u.id && ACTIVE.includes(t.status)).length;
        const last = (u: UserRow) => Math.max(-1, ...this.db.tickets.filter((t) => t.assignee_id === u.id).map((t) => t.created_at));
        return this.db.users.filter((u) => u.role === 'agent' && u.is_active).sort((a, b) => load(a) - load(b) || last(a) - last(b) || a.id - b.id)[0];
    }

    // ---------- Operasi tiket ----------
    create(
        requester: UserRow,
        data: { title: string; description: string; category_id: number; priority: Priority },
        files: { name: string; size: number }[] = [],
    ) {
        const now = this.now();
        const [response, resolution] = this.dueDates(data.priority, now);
        const agent = this.pickAgent(data.category_id);
        const id = this.id();
        const t: TicketRow = {
            id,
            code: `TKT-${new Date(now + 7 * 3600e3).getUTCFullYear()}-${String(id).padStart(5, '0')}`,
            ...data,
            status: 'open',
            requester_id: requester.id,
            assignee_id: agent?.id ?? null,
            first_response_due_at: response,
            resolution_due_at: resolution,
            first_responded_at: null,
            sla_paused_at: null,
            sla_paused_minutes: 0,
            resolved_at: null,
            closed_at: null,
            satisfaction_rating: null,
            satisfaction_comment: null,
            created_at: now,
            updated_at: now,
        };
        this.db.tickets.push(t);
        this.log(t, 'created', requester, { priority: data.priority });
        if (agent) {
            this.log(t, 'assigned', null, { to: agent.name, auto: true });
            this.notify(agent, t, 'assigned', `Tiket baru ditugaskan ke Anda: ${t.title}`);
        }
        for (const f of files) this.db.attachments.push({ id: this.id(), ticket_id: t.id, comment_id: null, original_name: f.name, size: f.size });
        return t;
    }

    assign(t: TicketRow, agent: UserRow | undefined, actor: UserRow) {
        if (agent && (!isStaff(agent) || !agent.is_active)) throw new DomainError('assignee_id', 'Tiket hanya bisa ditugaskan ke teknisi aktif.');
        if (t.assignee_id === (agent?.id ?? null)) return;
        t.assignee_id = agent?.id ?? null;
        t.updated_at = this.now();
        this.log(t, 'assigned', actor, { to: agent?.name ?? null });
        if (agent && agent.id !== actor.id) this.notify(agent, t, 'assigned', `${actor.name} menugaskan tiket ke Anda.`);
    }

    changeStatus(t: TicketRow, to: Status, actor: UserRow | null) {
        const from = t.status;
        if (!canTransition(from, to)) throw new DomainError('status', `Status tidak bisa diubah dari "${STATUS_LABEL[from]}" ke "${STATUS_LABEL[to]}".`);
        const now = this.now();
        if (to === 'waiting_user') t.sla_paused_at ??= now;
        else if (from === 'waiting_user' && t.sla_paused_at) {
            t.sla_paused_minutes += hours.minutesBetween(t.sla_paused_at, now);
            t.sla_paused_at = null;
            t.resolution_due_at = this.dueDates(t.priority, t.created_at, t.sla_paused_minutes)[1];
        }
        if (to === 'resolved') t.resolved_at = now;
        if (to === 'closed' || to === 'cancelled') t.closed_at = now;
        if (from === 'resolved' && to === 'in_progress') t.resolved_at = null;
        t.status = to;
        t.updated_at = now;
        this.log(t, 'status_changed', actor, { from, to });
        if (actor) this.notifyOther(t, actor, 'status_changed', `Status tiket berubah menjadi "${STATUS_LABEL[to]}".`);
    }

    changePriority(t: TicketRow, p: Priority, actor: UserRow) {
        if (t.priority === p) return;
        const from = t.priority;
        t.priority = p;
        const [response, resolution] = this.dueDates(p, t.created_at, t.sla_paused_minutes);
        if (!t.first_responded_at) t.first_response_due_at = response;
        t.resolution_due_at = resolution;
        t.updated_at = this.now();
        this.log(t, 'priority_changed', actor, { from, to: p });
    }

    comment(t: TicketRow, actor: UserRow, body: string, internal = false, files: { name: string; size: number }[] = []) {
        internal = internal && isStaff(actor);
        const c = { id: this.id(), ticket_id: t.id, user_id: actor.id, body, is_internal: internal, created_at: this.now() };
        this.db.comments.push(c);
        for (const f of files) this.db.attachments.push({ id: this.id(), ticket_id: t.id, comment_id: c.id, original_name: f.name, size: f.size });
        this.log(t, 'commented', actor, { internal });
        t.updated_at = this.now();
        if (internal) return c;
        if (isStaff(actor) && !t.first_responded_at) t.first_responded_at = this.now();
        if (isStaff(actor) && t.status === 'open') this.changeStatus(t, 'in_progress', actor);
        else if (!isStaff(actor) && t.status === 'waiting_user') this.changeStatus(t, 'in_progress', actor);
        this.notifyOther(t, actor, 'commented', `${actor.name} membalas tiket.`);
        return c;
    }

    rate(t: TicketRow, rating: number, comment: string | null, actor: UserRow) {
        t.satisfaction_rating = rating;
        t.satisfaction_comment = comment;
        this.log(t, 'rated', actor, { rating });
    }

    private notifyOther(t: TicketRow, actor: UserRow, event: string, message: string) {
        const to = actor.id === t.requester_id ? this.user(t.assignee_id) : this.user(t.requester_id);
        if (to && to.id !== actor.id) this.notify(to, t, event, message);
    }

    // ---------- Kebijakan akses (TicketPolicy) ----------
    canView = (u: UserRow, t: TicketRow) => isStaff(u) || t.requester_id === u.id;
    canComment = (u: UserRow, t: TicketRow) => this.canView(u, t) && !['closed', 'cancelled'].includes(t.status);
    canChangeStatus(u: UserRow, t: TicketRow, to: Status) {
        if (!canTransition(t.status, to)) return false;
        if (isStaff(u)) return to !== 'cancelled';
        if (t.requester_id !== u.id) return false;
        if (to === 'cancelled') return t.status === 'open';
        if (to === 'closed' || to === 'in_progress') return t.status === 'resolved';
        return false;
    }
    canRate = (u: UserRow, t: TicketRow) => t.requester_id === u.id && ['resolved', 'closed'].includes(t.status) && t.satisfaction_rating === null;
}
