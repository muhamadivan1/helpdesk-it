/** Tipe data yang dikirim controller Laravel ke halaman Vue. */
export type Role = 'requester' | 'agent' | 'admin';
export type SlaStatus = 'met' | 'breached' | 'at_risk' | 'on_track' | 'paused' | 'none';

export interface Option<T = string> {
    value: T;
    label: string;
}

export interface AuthUser {
    id: number;
    name: string;
    email: string;
    role: Role;
    role_label: string;
    department: string | null;
}

export interface SharedProps {
    app: { name: string };
    auth: { user: AuthUser | null };
    unreadNotifications: number;
    flash: { success: string | null; error: string | null };
    [key: string]: unknown;
}

export interface SlaPart {
    status: SlaStatus;
    due_at: string | null;
    remaining_minutes: number | null;
}

export interface Person {
    id: number;
    name: string;
    department?: string | null;
}

export interface Ticket {
    id: number;
    code: string;
    title: string;
    status: Option;
    priority: Option;
    category?: { id: number; name: string };
    requester?: Person;
    assignee?: Person | null;
    sla: { response: SlaPart; resolution: SlaPart };
    created_at: string;
    updated_at: string;
    comments_count?: number;
}

export interface Attachment {
    id: number;
    original_name: string;
    size: number;
}

export interface Paginated<T> {
    data: T[];
    links?: unknown;
    meta?: { current_page: number; last_page: number; total: number; from: number | null; to: number | null; links: PageLink[] };
    // paginator() biasa (tanpa Resource) mengirim properti ini di tingkat atas
    current_page?: number;
    last_page?: number;
    total?: number;
    from?: number | null;
    to?: number | null;
}

export interface PageLink {
    url: string | null;
    label: string;
    active: boolean;
}

export interface Category {
    id: number;
    name: string;
    description?: string | null;
}
