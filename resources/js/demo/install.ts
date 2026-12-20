/**
 * Memasang mode demo:
 *  - data awal dari snapshot.json (diekspor dari database asli lewat `php artisan demo:export`),
 *  - HttpClient Inertia kustom yang menjawab request di browser (tanpa server),
 *  - konfigurasi Ziggy agar route() menghasilkan URL dengan query "p" (index.html?p=/tickets/5).
 */
import type { HttpClient, HttpRequestConfig, HttpResponse, Page } from '@inertiajs/core';
import { HttpResponseError } from '@inertiajs/core';
import { DemoServer } from './server';
import snapshot from './snapshot.json';
import type { DemoDb } from './types';
import { Ziggy } from './ziggy.js';

const KEY = 'helpdesk-demo-v1';
const WEEK = 7 * 24 * 3600e3;

/**
 * Data snapshot digeser maju per kelipatan 7 hari agar tetap "segar"
 * tanpa merusak hari kerja (Senin tetap Senin, jam tetap sama).
 */
function freshSnapshot(): DemoDb {
    const shift = Math.max(0, Math.floor((Date.now() - snapshot.exported_at) / WEEK)) * WEEK;
    const s = (t: number | null) => (t ? t + shift : t);
    const data = structuredClone(snapshot) as unknown as DemoDb & { exported_at: number };
    data.tickets.forEach((t) => {
        for (const k of [
            'first_response_due_at',
            'resolution_due_at',
            'first_responded_at',
            'sla_paused_at',
            'resolved_at',
            'closed_at',
            'created_at',
            'updated_at',
        ] as const) {
            (t as unknown as Record<string, number | null>)[k] = s(t[k] as number | null);
        }
    });
    [data.comments, data.activities, data.notifications].forEach((rows) => rows.forEach((r) => (r.created_at = s(r.created_at)!)));
    data.notifications.forEach((n) => (n.read_at = s(n.read_at)));
    data.articles.forEach((a) => (a.updated_at = s(a.updated_at)!));
    const maxId = Math.max(
        ...[data.users, data.tickets, data.comments, data.activities, data.articles, data.categories, data.attachments].flat().map((r) => r.id),
    );
    return { ...data, seq: maxId + 1, sessionUserId: null } as DemoDb;
}

function load(): DemoDb {
    try {
        const raw = localStorage.getItem(KEY);
        if (raw) return JSON.parse(raw);
    } catch {
        /* penyimpanan tidak tersedia */
    }
    return freshSnapshot();
}

export const server = new DemoServer(load());

export function save() {
    try {
        localStorage.setItem(KEY, JSON.stringify(server.db));
    } catch {
        /* demo tetap jalan tanpa penyimpanan */
    }
}
export function resetDemo() {
    server.reset(freshSnapshot());
    save();
}
export function loginAs(email: string) {
    const u = server.db.users.find((x) => x.email === email);
    server.db.sessionUserId = u?.id ?? null;
    save();
}

// ---------- URL halaman demo ----------
// Inertia membuang bagian #hash dari URL request, jadi path aplikasi disimpan
// di query "p":  index.html?p=/tickets/5   (filter tambahan ikut sebagai query biasa)
const base = () => `${location.origin}${location.pathname}`;
/** "https://x/index.html?p=/tickets?q=vpn&status=all" -> { path: "/tickets", query: q, status } */
export function parse(url: string) {
    const u = new URL(url, location.href);
    const query = new URLSearchParams(u.search);
    const raw = query.get('p') ?? (u.hash.startsWith('#/') ? u.hash.slice(1) : u.pathname === location.pathname ? '/' : u.pathname);
    query.delete('p');
    const [path, hq] = raw.split('?');
    new URLSearchParams(hq ?? '').forEach((v, k) => query.set(k, v));
    return { path: path || '/', query };
}
export function urlFor(pathWithQuery: string) {
    const [path, q] = pathWithQuery.split('?');
    return `${base()}?p=${path}${q ? `&${q}` : ''}`;
}

// Ziggy: route('tickets.show', 5) -> https://x/index.html?p=/tickets/5
(globalThis as unknown as { Ziggy: unknown }).Ziggy = {
    ...Ziggy,
    url: `${base()}?p=`,
    port: null,
    // route().current() membaca path aplikasi dari query "p"
    get location() {
        const { path, query } = parse(location.href);
        const q = query.toString();
        return { host: location.host, pathname: `${location.pathname}?p=${path}`, search: q ? `?${q}` : '' };
    },
};

// ---------- HttpClient Inertia ----------
function toObject(data: unknown) {
    const out: Record<string, unknown> = {};
    const files: Record<string, File[]> = {};
    if (data instanceof FormData) {
        data.forEach((v, k) => {
            const key = k.replace(/\[\d*\]$/, '');
            if (v instanceof File) (files[key] ??= []).push(v);
            else out[k] = v;
        });
        // Laravel method spoofing (_method=PUT) dan boolean dari FormData
        for (const [k, v] of Object.entries(out)) if (v === '1' || v === '0') out[k] = v === '1';
    } else if (data && typeof data === 'object') Object.assign(out, data);
    return { out, files };
}

export function page(component: string, props: Record<string, unknown>, path: string): Page {
    return { component, props, url: urlFor(path), version: 'demo', rescuedProps: [], flash: {}, rememberedState: {} } as unknown as Page;
}

export const demoClient: HttpClient = {
    async request(config: HttpRequestConfig): Promise<HttpResponse> {
        await new Promise((r) => setTimeout(r, 80)); // rasa jaringan sungguhan
        const { path, query } = parse(config.url);
        Object.entries(config.params ?? {}).forEach(([k, v]) => v !== undefined && v !== null && v !== '' && query.set(k, String(v)));
        const headers = Object.fromEntries(Object.entries(config.headers ?? {}).map(([k, v]) => [k.toLowerCase(), String(v)]));
        const { out, files } = toObject(config.data);
        const method = String(out._method ?? config.method).toUpperCase();
        delete out._method;
        const partial = headers['x-inertia-partial-data']?.split(',') ?? null;

        const res = server.handle({ method, path, query, data: out, files, partial });
        if (method !== 'GET' || path.startsWith('/kb/') || path.startsWith('/notifications/')) save();
        const response: HttpResponse = {
            status: res.status,
            data: JSON.stringify(page(res.component, res.props, res.path)),
            headers: { 'x-inertia': 'true', 'content-type': 'application/json', vary: 'X-Inertia' },
        };
        if (res.status >= 400) throw new HttpResponseError(`Request failed with status ${res.status}`, response, config.url);
        return response;
    },
};

/** Halaman pertama saat demo dibuka (dari hash URL, atau dashboard). */
export function initialPage(): Page {
    const { path, query } = parse(location.href);
    const res = server.handle({ method: 'GET', path, query, data: {}, files: {}, partial: null });
    save();
    return page(res.component, res.props, res.path);
}

/** Tautan unduhan (CSV laporan, lampiran) ditangani di browser. */
export function interceptDownloads(onToast: (text: string) => void) {
    document.addEventListener(
        'click',
        async (e) => {
            const a = (e.target as Element | null)?.closest?.('a[href]') as HTMLAnchorElement | null;
            if (!a) return;
            const { path, query } = parse(a.href);
            if (path === '/reports/export') {
                e.preventDefault();
                e.stopPropagation();
                const csv = server.exportCsv(query);
                type Downloads = { save(r: { filename: string; data: string }): Promise<unknown> };
                const claude = (window as unknown as { claude?: { use(n: string): Promise<Downloads | null> } }).claude;
                const dl = claude ? await claude.use('downloads').catch(() => null) : null;
                if (!dl) return onToast('Unduhan tidak tersedia di tampilan ini.');
                dl.save({ filename: csv.filename, data: csv.text }).catch(
                    (err: { code?: string }) => err.code !== 'declined' && onToast('Gagal mengunduh CSV.'),
                );
            } else if (path.startsWith('/attachments/')) {
                e.preventDefault();
                e.stopPropagation();
                onToast('Mode demo: isi lampiran tidak disimpan, hanya nama filenya.');
            }
        },
        true,
    );
}
