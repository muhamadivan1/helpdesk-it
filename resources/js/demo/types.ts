/** "Tabel" in-memory mode demo, mengikuti skema MySQL. Waktu disimpan sebagai epoch ms. */
export type Role = 'requester' | 'agent' | 'admin';
export type Status = 'open' | 'in_progress' | 'waiting_user' | 'resolved' | 'closed' | 'cancelled';
export type Priority = 'low' | 'medium' | 'high' | 'urgent';

export interface UserRow {
    id: number;
    name: string;
    email: string;
    password: string;
    role: Role;
    department: string | null;
    phone: string | null;
    is_active: boolean;
}
export interface CategoryRow {
    id: number;
    name: string;
    description: string | null;
    default_agent_id: number | null;
    is_active: boolean;
}
export interface TicketRow {
    id: number;
    code: string;
    title: string;
    description: string;
    category_id: number;
    priority: Priority;
    status: Status;
    requester_id: number;
    assignee_id: number | null;
    first_response_due_at: number;
    resolution_due_at: number;
    first_responded_at: number | null;
    sla_paused_at: number | null;
    sla_paused_minutes: number;
    resolved_at: number | null;
    closed_at: number | null;
    satisfaction_rating: number | null;
    satisfaction_comment: string | null;
    created_at: number;
    updated_at: number;
}
export interface CommentRow {
    id: number;
    ticket_id: number;
    user_id: number;
    body: string;
    is_internal: boolean;
    created_at: number;
}
export interface AttachmentRow {
    id: number;
    ticket_id: number;
    comment_id: number | null;
    original_name: string;
    size: number;
}
export interface ActivityRow {
    id: number;
    ticket_id: number;
    user_id: number | null;
    type: string;
    properties: Record<string, unknown> | null;
    created_at: number;
}
export interface ArticleRow {
    id: number;
    title: string;
    slug: string;
    category_id: number | null;
    author_id: number;
    body: string;
    is_published: boolean;
    views: number;
    updated_at: number;
}
export interface NotificationRow {
    id: string;
    user_id: number;
    data: { ticket_id: number; code: string; title: string; event: string; message: string };
    read_at: number | null;
    created_at: number;
}

export interface DemoDb {
    seq: number;
    sessionUserId: number | null;
    users: UserRow[];
    categories: CategoryRow[];
    sla: Record<Priority, { response: number; resolution: number }>;
    tickets: TicketRow[];
    comments: CommentRow[];
    attachments: AttachmentRow[];
    activities: ActivityRow[];
    articles: ArticleRow[];
    notifications: NotificationRow[];
}
