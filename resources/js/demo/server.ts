/**
 * "Backend" mode demo: menjawab request Inertia di dalam browser.
 *
 * Setiap handler di sini meniru satu controller Laravel (app/Http/Controllers)
 * dan menghasilkan props dengan bentuk yang SAMA, sehingga halaman Vue yang
 * dipakai di demo adalah halaman yang sama dengan aplikasi aslinya.
 */
import { marked } from 'marked';
import { hours } from './businessHours';
import { ACTIVE, DomainError, Helpdesk, isStaff, PRIORITY_LABEL, ROLE_LABEL, STATUS_LABEL } from './domain';
import type { DemoDb, Priority, Status, TicketRow, UserRow } from './types';

export interface DemoRequest {
    method: string;
    path: string;
    query: URLSearchParams;
    data: Record<string, unknown>;
    files: Record<string, File[]>;
    partial: string[] | null;
}
type Props = Record<string, unknown>;
type Result =
    | { page: string; props: Props }
    | { redirect: string; flash?: Flash }
    | { back: true; flash?: Flash }
    | { errors: Record<string, string> }
    | { status: number };
type Flash = { success?: string; error?: string };

class Forbidden extends Error {}
class NotFound extends Error {}

const iso = (t: number | null) => (t ? new Date(t).toISOString() : null);
const opt = <T extends string>(labels: Record<T, string>) => (Object.keys(labels) as T[]).map((value) => ({ value, label: labels[value] }));
const str = (v: unknown) => (typeof v === 'string' ? v.trim() : '');
const nested = (obj: Record<string, unknown>, key: string) => obj[key];

export class DemoServer {
    private hd: Helpdesk;
    private flash: Flash = {};
    /** URL halaman terakhir (untuk "redirect back"). */
    lastPath = '/';

    constructor(public db: DemoDb) {
        this.hd = new Helpdesk(db);
    }

    /** Ganti seluruh data (tombol "Reset data" di bilah demo). */
    reset(db: DemoDb) {
        this.db = db;
        this.hd = new Helpdesk(db);
        this.lastPath = '/';
    }

    // ================= Infrastruktur =================
    private me(): UserRow | undefined {
        return this.db.users.find((u) => u.id === this.db.sessionUserId && u.is_active);
    }
    private user(id: number | null) {
        return this.db.users.find((u) => u.id === id);
    }
    private category(id: number) {
        return this.db.categories.find((c) => c.id === id);
    }
    private ticket(id: string | number) {
        const t = this.db.tickets.find((x) => x.id === Number(id));
        if (!t) throw new NotFound();
        return t;
    }
    private only(...roles: UserRow['role'][]) {
        const u = this.me()!;
        if (!roles.includes(u.role)) throw new Forbidden();
        return u;
    }

    shared(): Props {
        const u = this.me();
        const flash = { success: this.flash.success ?? null, error: this.flash.error ?? null };
        this.flash = {};
        return {
            app: { name: 'Helpdesk IT' },
            auth: { user: u ? { id: u.id, name: u.name, email: u.email, role: u.role, role_label: ROLE_LABEL[u.role], department: u.department } : null },
            unreadNotifications: u ? this.db.notifications.filter((n) => n.user_id === u.id && !n.read_at).length : 0,
            flash,
            errors: {},
        };
    }

    /** Proses satu request; hasilnya selalu halaman Inertia {component, props, path}. */
    handle(req: DemoRequest): { component: string; props: Props; path: string; status: number } {
        const guestOnly = req.path === '/login';
        if (!this.me() && !guestOnly) return this.render('/login', 'GET');
        if (this.me() && guestOnly && req.method === 'GET') return this.render('/', 'GET');

        let result: Result;
        try {
            result = this.route(req);
        } catch (e) {
            if (e instanceof DomainError) result = { errors: { [e.field]: e.message } };
            else if (e instanceof Forbidden) return { component: 'Error', props: { ...this.shared(), status: 403 }, path: req.path, status: 403 };
            else if (e instanceof NotFound) return { component: 'Error', props: { ...this.shared(), status: 404 }, path: req.path, status: 404 };
            else throw e;
        }

        if ('page' in result) {
            if (req.method === 'GET') this.lastPath = req.path + (req.query.toString() ? `?${req.query}` : '');
            const all = { ...this.shared(), ...result.props };
            const props = req.partial ? Object.fromEntries(Object.entries(all).filter(([k]) => req.partial!.includes(k) || k === 'errors')) : all;
            return { component: result.page, props, path: this.lastPath, status: 200 };
        }
        if ('errors' in result) {
            const page = this.render(this.lastPath, 'GET');
            page.props.errors = result.errors;
            return page;
        }
        if ('status' in result) return { component: 'Error', props: { ...this.shared(), status: result.status }, path: req.path, status: result.status };
        if (result.flash) this.flash = result.flash;
        return this.render('redirect' in result ? result.redirect : this.lastPath, 'GET');
    }

    private render(pathWithQuery: string, method: string) {
        const [path, qs] = pathWithQuery.split('?');
        return this.handle({ method, path, query: new URLSearchParams(qs ?? ''), data: {}, files: {}, partial: null });
    }

    private route(r: DemoRequest): Result {
        const m = (re: RegExp) => r.path.match(re);
        const { method: M } = r;
        let x: RegExpMatchArray | null;

        if (r.path === '/login' && M === 'GET') return { page: 'Auth/Login', props: {} };
        if (r.path === '/login' && M === 'POST') return this.login(r);
        if (r.path === '/logout' && M === 'POST') {
            this.db.sessionUserId = null;
            return { redirect: '/login' };
        }
        if (r.path === '/' && M === 'GET') return this.dashboard();
        if (r.path === '/tickets' && M === 'GET') return this.ticketIndex(r);
        if (r.path === '/tickets/create' && M === 'GET') return this.ticketCreate(r);
        if (r.path === '/tickets' && M === 'POST') return this.ticketStore(r);
        if ((x = m(/^\/tickets\/(\d+)$/)) && M === 'GET') return this.ticketShow(x[1]);
        if ((x = m(/^\/tickets\/(\d+)\/comments$/)) && M === 'POST') return this.comment(x[1], r);
        if ((x = m(/^\/tickets\/(\d+)\/status$/)) && M === 'PATCH') return this.status(x[1], r);
        if ((x = m(/^\/tickets\/(\d+)\/assignee$/)) && M === 'PATCH') return this.assign(x[1], r);
        if ((x = m(/^\/tickets\/(\d+)\/priority$/)) && M === 'PATCH') return this.priority(x[1], r);
        if ((x = m(/^\/tickets\/(\d+)\/rating$/)) && M === 'POST') return this.rate(x[1], r);
        if (r.path === '/kb' && M === 'GET') return this.kbIndex(r);
        if (r.path === '/kb/create' && M === 'GET') return this.kbForm(null);
        if (r.path === '/kb' && M === 'POST') return this.kbSave(null, r);
        if ((x = m(/^\/kb\/([\w-]+)\/edit$/)) && M === 'GET') return this.kbForm(x[1]);
        if ((x = m(/^\/kb\/([\w-]+)$/)) && M === 'PUT') return this.kbSave(x[1], r);
        if ((x = m(/^\/kb\/([\w-]+)$/)) && M === 'DELETE') return this.kbDelete(x[1]);
        if ((x = m(/^\/kb\/([\w-]+)$/)) && M === 'GET') return this.kbShow(x[1]);
        if (r.path === '/notifications' && M === 'GET') return this.notifications();
        if (r.path === '/notifications/read-all' && M === 'POST') return this.readAll();
        if ((x = m(/^\/notifications\/([\w-]+)$/)) && M === 'GET') return this.openNotification(x[1]);
        if (r.path === '/profile' && M === 'GET') return this.profile();
        if (r.path === '/profile/password' && M === 'PUT') return this.password(r);
        if (r.path === '/reports' && M === 'GET') return this.reports(r);
        if (r.path === '/admin/users' && M === 'GET') return this.users(r);
        if (r.path === '/admin/users' && M === 'POST') return this.userSave(null, r);
        if ((x = m(/^\/admin\/users\/(\d+)$/)) && M === 'PUT') return this.userSave(Number(x[1]), r);
        if (r.path === '/admin/categories' && M === 'GET') return this.categories();
        if (r.path === '/admin/categories' && M === 'POST') return this.categorySave(null, r);
        if ((x = m(/^\/admin\/categories\/(\d+)$/)) && M === 'PUT') return this.categorySave(Number(x[1]), r);
        if ((x = m(/^\/admin\/categories\/(\d+)$/)) && M === 'DELETE') return this.categoryDelete(Number(x[1]));
        if (r.path === '/admin/sla' && M === 'GET') return this.sla();
        if (r.path === '/admin/sla' && M === 'PUT') return this.slaSave(r);
        return { status: 404 };
    }

    // ================= Auth & profil =================
    private login(r: DemoRequest): Result {
        const email = str(r.data.email).toLowerCase();
        const u = this.db.users.find((x) => x.email.toLowerCase() === email);
        const errors: Record<string, string> = {};
        if (!email) errors.email = 'Email wajib diisi.';
        if (!r.data.password) errors.password = 'Password wajib diisi.';
        if (Object.keys(errors).length) return { errors };
        if (!u || !u.is_active || u.password !== r.data.password) return { errors: { email: 'Email atau password salah.' } };
        this.db.sessionUserId = u.id;
        return { redirect: '/' };
    }
    private profile(): Result {
        const u = this.me()!;
        return {
            page: 'Profile/Edit',
            props: { profile: { name: u.name, email: u.email, department: u.department, phone: u.phone, role: ROLE_LABEL[u.role] } },
        };
    }
    private password(r: DemoRequest): Result {
        const u = this.me()!;
        const pw = str(r.data.password);
        if (r.data.current_password !== u.password) return { errors: { current_password: 'Password saat ini salah.' } };
        if (pw.length < 8 || !/[A-Za-z]/.test(pw) || !/\d/.test(pw)) return { errors: { password: 'Password minimal 8 karakter, berisi huruf dan angka.' } };
        if (pw !== r.data.password_confirmation) return { errors: { password: 'Konfirmasi password tidak cocok.' } };
        u.password = pw;
        return { back: true, flash: { success: 'Password berhasil diganti.' } };
    }

    // ================= Tiket =================
    private resource(t: TicketRow, withCount = false) {
        const person = (u?: UserRow) => (u ? { id: u.id, name: u.name, department: u.department } : null);
        const c = this.category(t.category_id)!;
        return {
            id: t.id,
            code: t.code,
            title: t.title,
            status: { value: t.status, label: STATUS_LABEL[t.status] },
            priority: { value: t.priority, label: PRIORITY_LABEL[t.priority] },
            category: { id: c.id, name: c.name },
            requester: person(this.user(t.requester_id)),
            assignee: person(this.user(t.assignee_id)),
            sla: this.hd.slaState(t),
            created_at: iso(t.created_at),
            updated_at: iso(t.updated_at),
            ...(withCount ? { comments_count: this.db.comments.filter((x) => x.ticket_id === t.id).length } : {}),
        };
    }
    private options() {
        return {
            statuses: opt(STATUS_LABEL),
            priorities: opt(PRIORITY_LABEL),
            categories: this.db.categories
                .filter((c) => c.is_active)
                .sort((a, b) => a.name.localeCompare(b.name))
                .map(({ id, name, description }) => ({ id, name, description })),
        };
    }
    private paginate<T>(rows: T[], r: DemoRequest, perPage: number, path: string) {
        const page = Math.max(1, Number(r.query.get('page') ?? 1));
        const last = Math.max(1, Math.ceil(rows.length / perPage));
        const data = rows.slice((page - 1) * perPage, page * perPage);
        const q = (p: number) => {
            const s = new URLSearchParams(r.query);
            s.set('page', String(p));
            return `${path}?${s}`;
        };
        const links = [
            { url: page > 1 ? q(page - 1) : null, label: '&laquo; Sebelumnya', active: false },
            ...Array.from({ length: last }, (_, i) => ({ url: q(i + 1), label: String(i + 1), active: i + 1 === page })),
            { url: page < last ? q(page + 1) : null, label: 'Berikutnya &raquo;', active: false },
        ];
        const from = rows.length ? (page - 1) * perPage + 1 : null;
        const to = rows.length ? Math.min(page * perPage, rows.length) : null;
        return { data, links, current_page: page, last_page: last, total: rows.length, from, to };
    }

    private ticketIndex(r: DemoRequest): Result {
        const u = this.me()!;
        const q = (k: string) => r.query.get(k) || undefined;
        const status = q('status') ?? 'active';
        const term = (q('q') ?? '').toLowerCase();
        let rows = this.db.tickets.filter((t) => isStaff(u) || t.requester_id === u.id);
        rows = rows.filter((t) => !term || t.code.toLowerCase().includes(term) || t.title.toLowerCase().includes(term));
        if (status === 'active') rows = rows.filter((t) => ACTIVE.includes(t.status));
        else if (status !== 'all') rows = rows.filter((t) => t.status === status);
        if (q('priority')) rows = rows.filter((t) => t.priority === q('priority'));
        if (q('category')) rows = rows.filter((t) => t.category_id === Number(q('category')));
        if (isStaff(u) && q('assignee') === 'me') rows = rows.filter((t) => t.assignee_id === u.id);
        if (isStaff(u) && q('assignee') === 'unassigned') rows = rows.filter((t) => t.assignee_id === null);
        const weight = { urgent: 0, high: 1, medium: 2, low: 3 };
        rows.sort(
            status === 'active'
                ? (a, b) => weight[a.priority] - weight[b.priority] || a.resolution_due_at - b.resolution_due_at
                : (a, b) => b.created_at - a.created_at || b.id - a.id,
        );

        const p = this.paginate(rows, r, 15, '/tickets');
        return {
            page: 'Tickets/Index',
            props: {
                tickets: {
                    data: p.data.map((t) => this.resource(t, true)),
                    links: {},
                    meta: { current_page: p.current_page, last_page: p.last_page, total: p.total, from: p.from, to: p.to, links: p.links },
                },
                filters: {
                    status,
                    ...Object.fromEntries(['q', 'priority', 'assignee'].filter((k) => q(k)).map((k) => [k, q(k)])),
                    ...(q('category') ? { category: Number(q('category')) } : {}),
                },
                options: this.options(),
            },
        };
    }

    private searchArticles(term: string) {
        const words = term
            .toLowerCase()
            .split(/\s+/)
            .filter((w) => w.length >= 3);
        return this.db.articles.filter((a) => a.is_published && words.some((w) => (a.title + ' ' + a.body).toLowerCase().includes(w)));
    }
    private ticketCreate(r: DemoRequest): Result {
        const props: Props = { options: this.options() };
        if (r.partial?.includes('suggestions'))
            props.suggestions = this.searchArticles(r.query.get('q') ?? '')
                .slice(0, 5)
                .map(({ title, slug }) => ({ title, slug }));
        return { page: 'Tickets/Create', props };
    }
    private ticketStore(r: DemoRequest): Result {
        const d = r.data;
        const errors: Record<string, string> = {};
        if (str(d.title).length < 5) errors.title = str(d.title) ? 'Judul minimal 5 karakter.' : 'Judul wajib diisi.';
        if (str(d.description).length < 10) errors.description = str(d.description) ? 'Deskripsi minimal 10 karakter.' : 'Deskripsi wajib diisi.';
        if (!this.db.categories.some((c) => c.id === Number(d.category_id) && c.is_active)) errors.category_id = 'Kategori wajib diisi.';
        if (!(str(d.priority) in PRIORITY_LABEL)) errors.priority = 'Prioritas wajib diisi.';
        const files = r.files.attachments ?? [];
        if (files.length > 3) errors.attachments = 'Lampiran maksimal 3 item.';
        files.forEach((f, i) => {
            if (f.size > 5 * 1024 * 1024) errors[`attachments.${i}`] = 'Lampiran maksimal 5120 KB.';
        });
        if (Object.keys(errors).length) return { errors };
        const t = this.hd.create(
            this.me()!,
            { title: str(d.title), description: str(d.description), category_id: Number(d.category_id), priority: d.priority as Priority },
            files,
        );
        return { redirect: `/tickets/${t.id}`, flash: { success: `Tiket ${t.code} berhasil dibuat.` } };
    }

    private ticketShow(id: string): Result {
        const u = this.me()!;
        const t = this.ticket(id);
        if (!this.hd.canView(u, t)) throw new Forbidden();
        const att = (commentId: number | null) =>
            this.db.attachments
                .filter((a) => a.ticket_id === t.id && a.comment_id === commentId)
                .map(({ id, original_name, size }) => ({ id, original_name, size }));
        const comments = this.db.comments
            .filter((c) => c.ticket_id === t.id && (isStaff(u) || !c.is_internal))
            .sort((a, b) => a.created_at - b.created_at || a.id - b.id)
            .map((c) => {
                const cu = this.user(c.user_id)!;
                return {
                    id: c.id,
                    body: c.body,
                    is_internal: c.is_internal,
                    created_at: iso(c.created_at),
                    user: { id: cu.id, name: cu.name, is_staff: isStaff(cu) },
                    attachments: att(c.id),
                };
            });
        const activities = this.db.activities
            .filter((a) => a.ticket_id === t.id && (isStaff(u) || !(a.type === 'commented' && a.properties?.internal)))
            .sort((a, b) => b.created_at - a.created_at || b.id - a.id)
            .map((a) => ({ id: a.id, type: a.type, properties: a.properties, user: this.user(a.user_id)?.name ?? null, created_at: iso(a.created_at) }));
        return {
            page: 'Tickets/Show',
            props: {
                ticket: {
                    ...this.resource(t),
                    description: t.description,
                    satisfaction_rating: t.satisfaction_rating,
                    satisfaction_comment: t.satisfaction_comment,
                    resolved_at: iso(t.resolved_at),
                    closed_at: iso(t.closed_at),
                    first_responded_at: iso(t.first_responded_at),
                    attachments: att(null),
                },
                comments,
                activities,
                can: {
                    comment: this.hd.canComment(u, t),
                    manage: isStaff(u),
                    rate: this.hd.canRate(u, t),
                    statuses: (Object.keys(STATUS_LABEL) as Status[])
                        .filter((s) => this.hd.canChangeStatus(u, t, s))
                        .map((s) => ({ value: s, label: STATUS_LABEL[s] })),
                },
                agents: isStaff(u)
                    ? this.db.users
                          .filter((x) => isStaff(x) && x.is_active)
                          .sort((a, b) => a.name.localeCompare(b.name))
                          .map(({ id, name }) => ({ id, name }))
                    : [],
                priorities: opt(PRIORITY_LABEL),
            },
        };
    }
    private comment(id: string, r: DemoRequest): Result {
        const u = this.me()!;
        const t = this.ticket(id);
        if (!this.hd.canComment(u, t)) throw new Forbidden();
        const body = str(r.data.body);
        if (body.length < 2) return { errors: { body: body ? 'Pesan minimal 2 karakter.' : 'Pesan wajib diisi.' } };
        const internal = r.data.is_internal === true || r.data.is_internal === '1' || r.data.is_internal === 'true';
        this.hd.comment(t, u, body, internal, r.files.attachments ?? []);
        return { back: true, flash: { success: internal && isStaff(u) ? 'Catatan internal disimpan.' : 'Balasan terkirim.' } };
    }
    private status(id: string, r: DemoRequest): Result {
        const u = this.me()!;
        const t = this.ticket(id);
        const to = str(r.data.status) as Status;
        if (!this.hd.canChangeStatus(u, t, to)) throw new Forbidden();
        this.hd.changeStatus(t, to, u);
        return { back: true, flash: { success: `Status diubah menjadi "${STATUS_LABEL[to]}".` } };
    }
    private assign(id: string, r: DemoRequest): Result {
        const u = this.only('agent', 'admin');
        const t = this.ticket(id);
        const agent = r.data.assignee_id ? this.user(Number(r.data.assignee_id)) : undefined;
        this.hd.assign(t, agent, u);
        return { back: true, flash: { success: agent ? `Tiket ditugaskan ke ${agent.name}.` : 'Penugasan dilepas.' } };
    }
    private priority(id: string, r: DemoRequest): Result {
        const u = this.only('agent', 'admin');
        this.hd.changePriority(this.ticket(id), str(r.data.priority) as Priority, u);
        return { back: true, flash: { success: 'Prioritas diubah, tenggat SLA dihitung ulang.' } };
    }
    private rate(id: string, r: DemoRequest): Result {
        const u = this.me()!;
        const t = this.ticket(id);
        if (!this.hd.canRate(u, t)) throw new Forbidden();
        const rating = Number(r.data.rating);
        if (!(rating >= 1 && rating <= 5)) return { errors: { rating: 'Nilai harus di antara 1 dan 5.' } };
        this.hd.rate(t, rating, str(r.data.comment) || null, u);
        return { back: true, flash: { success: 'Terima kasih atas penilaian Anda.' } };
    }

    // ================= Dashboard =================
    private dashboard(): Result {
        const u = this.me()!;
        const T = this.db.tickets;
        if (!isStaff(u)) {
            const mine = T.filter((t) => t.requester_id === u.id);
            return {
                page: 'Dashboard',
                props: {
                    role: u.role,
                    counts: {
                        active: mine.filter((t) => ACTIVE.includes(t.status)).length,
                        waiting: mine.filter((t) => t.status === 'waiting_user').length,
                        resolved: mine.filter((t) => t.status === 'resolved').length,
                        total: mine.length,
                    },
                    recent: [...mine]
                        .sort((a, b) => b.created_at - a.created_at)
                        .slice(0, 5)
                        .map((t) => this.resource(t)),
                    articles: this.db.articles
                        .filter((a) => a.is_published)
                        .sort((a, b) => b.views - a.views)
                        .slice(0, 5)
                        .map(({ title, slug, views }) => ({ title, slug, views })),
                },
            };
        }
        const active = T.filter((t) => ACTIVE.includes(t.status));
        const queue = active
            .filter((t) => t.assignee_id === u.id)
            .sort((a, b) => (a.sla_paused_at ?? a.resolution_due_at) - (b.sla_paused_at ?? b.resolution_due_at))
            .slice(0, 8);
        const today = new Date(Date.now() + 7 * 3600e3).toISOString().slice(0, 10);
        const day = (t: number | null) => (t ? new Date(t + 7 * 3600e3).toISOString().slice(0, 10) : null);
        const props: Props = {
            role: u.role,
            counts: {
                my_active: active.filter((t) => t.assignee_id === u.id).length,
                unassigned: active.filter((t) => !t.assignee_id).length,
                all_active: active.length,
                breached: active.filter((t) => Object.values(this.hd.slaState(t)).some((s) => s.status === 'breached')).length,
                resolved_today: T.filter((t) => day(t.resolved_at) === today).length,
            },
            queue: queue.map((t) => this.resource(t)),
        };
        if (u.role === 'admin') {
            const from = Date.now() - 29 * 86400e3;
            const month = T.filter((t) => t.created_at >= from);
            const responded = month.filter((t) => t.first_responded_at);
            const resolved = month.filter((t) => t.resolved_at);
            const pct = (ok: number, n: number) => (n ? Math.round((ok / n) * 1000) / 10 : null);
            const rated = month.filter((t) => t.satisfaction_rating);
            const days = Array.from({ length: 14 }, (_, i) => new Date(Date.now() + 7 * 3600e3 - (13 - i) * 86400e3).toISOString().slice(0, 10));
            const byPriority: Record<string, number> = {};
            active.forEach((t) => (byPriority[t.priority] = (byPriority[t.priority] ?? 0) + 1));
            props.admin = {
                sla_response: pct(responded.filter((t) => t.first_responded_at! <= t.first_response_due_at).length, responded.length),
                sla_resolution: pct(resolved.filter((t) => t.resolved_at! <= t.resolution_due_at).length, resolved.length),
                csat: rated.length ? Math.round((rated.reduce((s, t) => s + t.satisfaction_rating!, 0) / rated.length) * 100) / 100 : null,
                trend: days.map((d) => ({
                    date: d,
                    created: T.filter((t) => day(t.created_at) === d).length,
                    resolved: T.filter((t) => day(t.resolved_at) === d).length,
                })),
                by_category: this.db.categories
                    .map((c) => ({ name: c.name, active: active.filter((t) => t.category_id === c.id).length }))
                    .sort((a, b) => b.active - a.active),
                by_priority: byPriority,
                workload: this.db.users
                    .filter((x) => isStaff(x) && x.is_active)
                    .map((x) => ({
                        name: x.name,
                        role: ROLE_LABEL[x.role],
                        active: active.filter((t) => t.assignee_id === x.id).length,
                        resolved_30d: T.filter((t) => t.assignee_id === x.id && t.resolved_at && t.resolved_at >= from).length,
                    }))
                    .sort((a, b) => b.active - a.active),
            };
        }
        return { page: 'Dashboard', props };
    }

    // ================= Basis pengetahuan =================
    private article(slug: string) {
        const a = this.db.articles.find((x) => x.slug === slug);
        if (!a) throw new NotFound();
        return a;
    }
    private html(md: string) {
        // Seperti Str::markdown(html_input: strip): HTML mentah dari penulis dibuang
        return marked.parse(md.replace(/<[^>]*>/g, ''), { async: false }) as string;
    }
    private kbIndex(r: DemoRequest): Result {
        const u = this.me()!;
        const q = r.query.get('q') ?? '';
        const cat = Number(r.query.get('category')) || null;
        let rows = q
            ? this.searchArticles(q).concat(
                  isStaff(u) ? this.db.articles.filter((a) => !a.is_published && a.title.toLowerCase().includes(q.toLowerCase())) : [],
              )
            : this.db.articles;
        rows = rows.filter((a) => (isStaff(u) || a.is_published) && (!cat || a.category_id === cat));
        rows = [...rows].sort((a, b) => Number(b.is_published) - Number(a.is_published) || b.views - a.views);
        const p = this.paginate(rows, r, 12, '/kb');
        return {
            page: 'Knowledge/Index',
            props: {
                articles: {
                    ...p,
                    data: p.data.map((a) => ({
                        title: a.title,
                        slug: a.slug,
                        excerpt:
                            this.html(a.body)
                                .replace(/<[^>]+>/g, ' ')
                                .replace(/\s+/g, ' ')
                                .trim()
                                .slice(0, 140) + '...',
                        category: this.db.categories.find((c) => c.id === a.category_id)?.name ?? null,
                        views: a.views,
                        is_published: a.is_published,
                        updated_at: iso(a.updated_at),
                    })),
                },
                filters: { q, category: cat },
                categories: this.db.categories.map(({ id, name }) => ({ id, name })).sort((a, b) => a.name.localeCompare(b.name)),
            },
        };
    }
    private kbShow(slug: string): Result {
        const u = this.me()!;
        const a = this.article(slug);
        if (!a.is_published && !isStaff(u)) throw new NotFound();
        a.views++;
        return {
            page: 'Knowledge/Show',
            props: {
                article: {
                    title: a.title,
                    slug: a.slug,
                    html: this.html(a.body),
                    category: this.db.categories.find((c) => c.id === a.category_id)?.name ?? null,
                    author: this.user(a.author_id)?.name ?? '-',
                    views: a.views,
                    is_published: a.is_published,
                    updated_at: iso(a.updated_at),
                },
            },
        };
    }
    private kbForm(slug: string | null): Result {
        this.only('agent', 'admin');
        const a = slug ? this.article(slug) : null;
        return {
            page: 'Knowledge/Form',
            props: {
                article: a ? { title: a.title, slug: a.slug, category_id: a.category_id, body: a.body, is_published: a.is_published } : null,
                categories: this.db.categories.map(({ id, name }) => ({ id, name })),
            },
        };
    }
    private kbSave(slug: string | null, r: DemoRequest): Result {
        const u = this.only('agent', 'admin');
        const title = str(r.data.title);
        const body = str(r.data.body);
        const errors: Record<string, string> = {};
        if (title.length < 5) errors.title = 'Judul minimal 5 karakter.';
        if (body.length < 20) errors.body = 'Isi artikel minimal 20 karakter.';
        if (Object.keys(errors).length) return { errors };
        const base =
            title
                .toLowerCase()
                .replace(/[^a-z0-9]+/g, '-')
                .replace(/^-|-$/g, '') || 'artikel';
        const a = slug ? this.article(slug) : undefined;
        let s = base;
        for (let i = 2; this.db.articles.some((x) => x.slug === s && x !== a); i++) s = `${base}-${i}`;
        const values = {
            title,
            body,
            slug: s,
            category_id: r.data.category_id ? Number(r.data.category_id) : null,
            is_published: Boolean(r.data.is_published),
            updated_at: Date.now(),
        };
        if (a) Object.assign(a, values);
        else this.db.articles.push({ id: ++this.db.seq, author_id: u.id, views: 0, ...values });
        return { redirect: `/kb/${s}`, flash: { success: a ? 'Artikel diperbarui.' : 'Artikel disimpan.' } };
    }
    private kbDelete(slug: string): Result {
        this.only('agent', 'admin');
        this.db.articles = this.db.articles.filter((a) => a.slug !== slug);
        return { redirect: '/kb', flash: { success: 'Artikel dihapus.' } };
    }

    // ================= Notifikasi =================
    private notifications(): Result {
        const u = this.me()!;
        const data = this.db.notifications
            .filter((n) => n.user_id === u.id)
            .sort((a, b) => b.created_at - a.created_at)
            .slice(0, 20)
            .map((n) => ({ id: n.id, data: n.data, read: Boolean(n.read_at), created_at: iso(n.created_at) }));
        return { page: 'Notifications/Index', props: { notifications: { data } } };
    }
    private readAll(): Result {
        const u = this.me()!;
        this.db.notifications.filter((n) => n.user_id === u.id && !n.read_at).forEach((n) => (n.read_at = Date.now()));
        return { back: true, flash: { success: 'Semua notifikasi ditandai sudah dibaca.' } };
    }
    private openNotification(id: string): Result {
        const n = this.db.notifications.find((x) => x.id === id && x.user_id === this.me()!.id);
        if (!n) throw new NotFound();
        n.read_at = Date.now();
        return { redirect: `/tickets/${n.data.ticket_id}` };
    }

    // ================= Laporan =================
    private summarize(rows: TicketRow[]) {
        const responded = rows.filter((t) => t.first_responded_at);
        const resolved = rows.filter((t) => t.resolved_at);
        const rated = rows.filter((t) => t.satisfaction_rating);
        const pct = (ok: number, n: number) => (n ? Math.round((ok / n) * 1000) / 10 : null);
        const avg = (xs: number[]) => (xs.length ? Math.round(xs.reduce((s, x) => s + x, 0) / xs.length) : null);
        return {
            total: rows.length,
            resolved: resolved.length,
            sla_response: pct(responded.filter((t) => t.first_responded_at! <= t.first_response_due_at).length, responded.length),
            sla_resolution: pct(resolved.filter((t) => t.resolved_at! <= t.resolution_due_at).length, resolved.length),
            avg_response_minutes: avg(responded.map((t) => hours.minutesBetween(t.created_at, t.first_responded_at!))),
            avg_resolution_minutes: avg(resolved.map((t) => Math.max(0, hours.minutesBetween(t.created_at, t.resolved_at!) - t.sla_paused_minutes))),
            csat: rated.length ? Math.round((rated.reduce((s, t) => s + t.satisfaction_rating!, 0) / rated.length) * 100) / 100 : null,
        };
    }
    reportRange(q: URLSearchParams) {
        const today = new Date(Date.now() + 7 * 3600e3).toISOString().slice(0, 10);
        const from = q.get('from') || new Date(Date.now() + 7 * 3600e3 - 29 * 86400e3).toISOString().slice(0, 10);
        const to = q.get('to') || today;
        const rows = this.db.tickets.filter((t) => {
            const d = new Date(t.created_at + 7 * 3600e3).toISOString().slice(0, 10);
            return d >= from && d <= to;
        });
        return { from, to, rows };
    }
    private reports(r: DemoRequest): Result {
        this.only('admin');
        const { from, to, rows } = this.reportRange(r.query);
        const group = (key: (t: TicketRow) => string) => {
            const map = new Map<string, TicketRow[]>();
            rows.forEach((t) => map.set(key(t), [...(map.get(key(t)) ?? []), t]));
            return [...map].map(([name, items]) => ({ name, ...this.summarize(items) }));
        };
        return {
            page: 'Reports/Index',
            props: {
                filters: { from, to },
                summary: this.summarize(rows),
                byCategory: group((t) => this.category(t.category_id)!.name),
                byAgent: group((t) => this.user(t.assignee_id)?.name ?? 'Belum ditugaskan'),
            },
        };
    }
    /** CSV yang sama dengan ReportController@export. */
    exportCsv(q: URLSearchParams) {
        const { from, to, rows } = this.reportRange(q);
        const fmt = (t: number | null) => (t ? new Date(t + 7 * 3600e3).toISOString().slice(0, 16).replace('T', ' ') : '-');
        const cell = (v: unknown) => {
            let s = String(v ?? '');
            if (/^[=+\-@\t\r]/.test(s)) s = `'${s}`;
            return /[",\n]/.test(s) ? `"${s.replace(/"/g, '""')}"` : s;
        };
        const head = [
            'Kode',
            'Judul',
            'Kategori',
            'Prioritas',
            'Status',
            'Pelapor',
            'Teknisi',
            'Dibuat',
            'Respons Pertama',
            'Selesai',
            'SLA Respons',
            'SLA Penyelesaian',
            'Nilai',
        ];
        const lines = rows.map((t) =>
            [
                t.code,
                t.title,
                this.category(t.category_id)!.name,
                PRIORITY_LABEL[t.priority],
                STATUS_LABEL[t.status],
                this.user(t.requester_id)!.name,
                this.user(t.assignee_id)?.name ?? '-',
                fmt(t.created_at),
                fmt(t.first_responded_at),
                fmt(t.resolved_at),
                t.first_responded_at ? (t.first_responded_at <= t.first_response_due_at ? 'Tercapai' : 'Terlambat') : '-',
                t.resolved_at ? (t.resolved_at <= t.resolution_due_at ? 'Tercapai' : 'Terlambat') : '-',
                t.satisfaction_rating ?? '-',
            ]
                .map(cell)
                .join(','),
        );
        return { filename: `laporan-tiket-${from}_${to}.csv`, text: '\uFEFF' + [head.join(','), ...lines].join('\n') };
    }

    // ================= Admin =================
    private users(r: DemoRequest): Result {
        this.only('admin');
        const q = (r.query.get('q') ?? '').toLowerCase();
        const role = r.query.get('role');
        const rows = this.db.users
            .filter((u) => (!q || u.name.toLowerCase().includes(q) || u.email.toLowerCase().includes(q)) && (!role || u.role === role))
            .sort((a, b) => a.name.localeCompare(b.name));
        const p = this.paginate(rows, r, 15, '/admin/users');
        return {
            page: 'Admin/Users',
            props: {
                users: {
                    ...p,
                    data: p.data.map((u) => ({
                        id: u.id,
                        name: u.name,
                        email: u.email,
                        department: u.department,
                        phone: u.phone,
                        is_active: u.is_active,
                        role: u.role,
                        role_label: ROLE_LABEL[u.role],
                    })),
                },
                filters: { q: r.query.get('q') ?? '', role: role || null },
                roles: opt(ROLE_LABEL),
            },
        };
    }
    private userSave(id: number | null, r: DemoRequest): Result {
        const admin = this.only('admin');
        const d = r.data;
        const errors: Record<string, string> = {};
        const email = str(d.email).toLowerCase();
        const pw = str(d.password);
        if (str(d.name).length < 2) errors.name = 'Nama minimal 2 karakter.';
        if (!/^\S+@\S+\.\S+$/.test(email)) errors.email = 'Email harus berupa alamat email yang valid.';
        else if (this.db.users.some((u) => u.email === email && u.id !== id)) errors.email = 'Email sudah digunakan.';
        if ((!id || pw) && (pw.length < 8 || !/[A-Za-z]/.test(pw) || !/\d/.test(pw))) errors.password = 'Password minimal 8 karakter, berisi huruf dan angka.';
        if (id === admin.id && (d.role !== 'admin' || d.is_active === false)) errors.role = 'Tidak bisa menurunkan peran atau menonaktifkan akun sendiri.';
        if (Object.keys(errors).length) return { errors };
        const values = {
            name: str(d.name),
            email,
            role: d.role as UserRow['role'],
            department: str(d.department) || null,
            phone: str(d.phone) || null,
            is_active: d.is_active !== false,
        };
        if (id) Object.assign(this.user(id)!, values, pw ? { password: pw } : {});
        else this.db.users.push({ id: ++this.db.seq, password: pw, ...values });
        return { back: true, flash: { success: id ? 'Pengguna diperbarui.' : 'Pengguna ditambahkan.' } };
    }
    private categories(): Result {
        this.only('admin');
        return {
            page: 'Admin/Categories',
            props: {
                categories: [...this.db.categories]
                    .sort((a, b) => a.name.localeCompare(b.name))
                    .map((c) => ({
                        ...c,
                        default_agent: this.user(c.default_agent_id)?.name ?? null,
                        tickets_count: this.db.tickets.filter((t) => t.category_id === c.id).length,
                    })),
                agents: this.db.users.filter((u) => isStaff(u) && u.is_active).map(({ id, name }) => ({ id, name })),
            },
        };
    }
    private categorySave(id: number | null, r: DemoRequest): Result {
        this.only('admin');
        const name = str(r.data.name);
        if (name.length < 2) return { errors: { name: 'Nama minimal 2 karakter.' } };
        if (this.db.categories.some((c) => c.name.toLowerCase() === name.toLowerCase() && c.id !== id)) return { errors: { name: 'Nama sudah digunakan.' } };
        const values = {
            name,
            description: str(r.data.description) || null,
            default_agent_id: r.data.default_agent_id ? Number(r.data.default_agent_id) : null,
            is_active: r.data.is_active !== false,
        };
        if (id) Object.assign(this.category(id)!, values);
        else this.db.categories.push({ id: ++this.db.seq, ...values });
        return { back: true, flash: { success: id ? 'Kategori diperbarui.' : 'Kategori ditambahkan.' } };
    }
    private categoryDelete(id: number): Result {
        this.only('admin');
        if (this.db.tickets.some((t) => t.category_id === id)) return { back: true, flash: { error: 'Kategori sudah dipakai tiket. Nonaktifkan saja.' } };
        this.db.categories = this.db.categories.filter((c) => c.id !== id);
        return { back: true, flash: { success: 'Kategori dihapus.' } };
    }
    private sla(): Result {
        this.only('admin');
        return {
            page: 'Admin/Sla',
            props: {
                policies: (Object.keys(PRIORITY_LABEL) as Priority[]).map((p) => ({
                    priority: p,
                    label: PRIORITY_LABEL[p],
                    response_minutes: this.db.sla[p].response,
                    resolution_minutes: this.db.sla[p].resolution,
                })),
                businessHours: { start: '08:00', end: '17:00', minutes_per_day: hours.minutesPerDay },
            },
        };
    }
    private slaSave(r: DemoRequest): Result {
        this.only('admin');
        const list = nested(r.data, 'policies') as { priority: Priority; response_minutes: number; resolution_minutes: number }[];
        const errors: Record<string, string> = {};
        list.forEach((p, i) => {
            if (!(p.response_minutes >= 5 && p.response_minutes <= 10000)) errors[`policies.${i}.response_minutes`] = 'Respons harus di antara 5 dan 10000.';
            if (!(p.resolution_minutes >= 15 && p.resolution_minutes <= 50000))
                errors[`policies.${i}.resolution_minutes`] = 'Penyelesaian harus di antara 15 dan 50000.';
            else if (p.resolution_minutes < p.response_minutes)
                errors[`policies.${i}.resolution_minutes`] = 'Target penyelesaian harus lebih lama dari target respons.';
        });
        if (Object.keys(errors).length) return { errors };
        list.forEach((p) => (this.db.sla[p.priority] = { response: Number(p.response_minutes), resolution: Number(p.resolution_minutes) }));
        return { back: true, flash: { success: 'Kebijakan SLA disimpan. Berlaku untuk tiket baru.' } };
    }
}
