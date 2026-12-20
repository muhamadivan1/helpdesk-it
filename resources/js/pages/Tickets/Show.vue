<script setup lang="ts">
import Avatar from '@/components/Avatar.vue';
import Card from '@/components/Card.vue';
import FileInput from '@/components/FileInput.vue';
import PriorityBadge from '@/components/PriorityBadge.vue';
import SlaBadge from '@/components/SlaBadge.vue';
import StatusBadge from '@/components/StatusBadge.vue';
import { formatDateTime, formatSize, timeAgo } from '@/lib/format';
import type { Attachment, Option, SharedProps, Ticket } from '@/types';
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import { ArrowLeft, FileText, Lock, Star } from 'lucide-vue-next';
import { computed, ref } from 'vue';
import { route } from 'ziggy-js';

interface Comment {
    id: number;
    body: string;
    is_internal: boolean;
    created_at: string;
    user: { id: number; name: string; is_staff: boolean };
    attachments: Attachment[];
}
interface Activity {
    id: number;
    type: string;
    properties: Record<string, string | number | boolean | null> | null;
    user: string | null;
    created_at: string;
}

const props = defineProps<{
    ticket: Ticket & {
        description: string;
        satisfaction_rating: number | null;
        satisfaction_comment: string | null;
        resolved_at: string | null;
        first_responded_at: string | null;
        attachments: Attachment[];
    };
    comments: Comment[];
    activities: Activity[];
    can: { comment: boolean; manage: boolean; rate: boolean; statuses: Option[] };
    agents: { id: number; name: string }[];
    priorities: Option[];
}>();

const user = computed(() => usePage<SharedProps>().props.auth.user!);

// ---- Balasan ----
const reply = useForm({ body: '', is_internal: false, attachments: [] as File[] });
const sendReply = () => reply.post(route('tickets.comment', props.ticket.id), { preserveScroll: true, forceFormData: true, onSuccess: () => reply.reset() });

// ---- Aksi staf & pelapor ----
const patch = (name: string, data: Record<string, string | number | null>) => router.patch(route(name, props.ticket.id), data, { preserveScroll: true });
const setStatus = (value: string) => patch('tickets.status', { status: value });
const assignTo = (e: Event) => patch('tickets.assign', { assignee_id: (e.target as HTMLSelectElement).value || null });
const setPriority = (e: Event) => patch('tickets.priority', { priority: (e.target as HTMLSelectElement).value });

// Label tombol status disesuaikan dengan konteks (pelapor vs teknisi)
const statusButton = (s: Option) => {
    const forRequester: Record<string, string> = {
        closed: 'Konfirmasi selesai & tutup',
        in_progress: 'Masalah belum selesai, buka ulang',
        cancelled: 'Batalkan tiket',
    };
    const forStaff: Record<string, string> = {
        in_progress: 'Mulai kerjakan',
        waiting_user: 'Tunggu jawaban pelapor',
        resolved: 'Tandai selesai',
        closed: 'Tutup tiket',
    };
    // Dari "Selesai" kembali ke "Dikerjakan" berarti membuka ulang, bukan mulai kerja.
    if (props.ticket.status.value === 'resolved' && s.value === 'in_progress' && user.value.role !== 'requester') return 'Buka ulang';
    return (user.value.role === 'requester' ? forRequester : forStaff)[s.value] ?? s.label;
};

// ---- Penilaian ----
const rating = useForm({ rating: 0, comment: '' });
const hover = ref(0);
const sendRating = () => rating.post(route('tickets.rate', props.ticket.id), { preserveScroll: true });

const activityText = (a: Activity): string => {
    const p = a.properties ?? {};
    const status = (v: unknown) => props.can.statuses.find((s) => s.value === v)?.label ?? statusLabels[String(v)] ?? v;
    switch (a.type) {
        case 'created':
            return 'membuat tiket';
        case 'assigned':
            return p.to ? `menugaskan ke ${p.to}${p.auto ? ' (otomatis)' : ''}` : 'melepas penugasan';
        case 'status_changed':
            return `mengubah status: ${status(p.from)} → ${status(p.to)}${p.auto ? ' (otomatis)' : ''}`;
        case 'priority_changed':
            return `mengubah prioritas: ${priorityLabels[String(p.from)]} → ${priorityLabels[String(p.to)]}`;
        case 'commented':
            return p.internal ? 'menambah catatan internal' : 'membalas';
        case 'rated':
            return `memberi nilai ${p.rating}/5`;
        default:
            return a.type;
    }
};
const statusLabels: Record<string, string> = {
    open: 'Baru',
    in_progress: 'Dikerjakan',
    waiting_user: 'Menunggu Pelapor',
    resolved: 'Selesai',
    closed: 'Ditutup',
    cancelled: 'Dibatalkan',
};
const priorityLabels = Object.fromEntries(props.priorities.map((p) => [p.value, p.label]));
</script>

<template>
    <Head :title="`${ticket.code} ${ticket.title}`" />
    <Link :href="route('tickets.index')" class="mb-4 inline-flex items-center gap-1 text-sm text-slate-500 hover:text-slate-700"
        ><ArrowLeft class="h-4 w-4" /> Semua tiket</Link
    >

    <div class="mb-6">
        <p class="font-mono text-sm text-slate-500">{{ ticket.code }}</p>
        <h1 class="mt-1 text-2xl font-semibold">{{ ticket.title }}</h1>
        <div class="mt-3 flex flex-wrap items-center gap-3">
            <StatusBadge :status="ticket.status" />
            <PriorityBadge :priority="ticket.priority" />
            <span class="text-sm text-slate-500">{{ ticket.category?.name }}</span>
        </div>
    </div>

    <div class="grid gap-6 lg:grid-cols-[1fr_20rem]">
        <!-- Percakapan -->
        <div class="min-w-0 space-y-4">
            <article class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs">
                <header class="flex items-center gap-3">
                    <Avatar :name="ticket.requester!.name" />
                    <div class="text-sm">
                        <p class="font-medium">{{ ticket.requester!.name }}</p>
                        <p class="text-slate-500">{{ ticket.requester!.department }} · {{ formatDateTime(ticket.created_at) }}</p>
                    </div>
                </header>
                <p class="mt-4 text-sm leading-6 whitespace-pre-line">{{ ticket.description }}</p>
                <ul v-if="ticket.attachments.length" class="mt-4 flex flex-wrap gap-2">
                    <li v-for="a in ticket.attachments" :key="a.id">
                        <a
                            :href="route('attachments.show', a.id)"
                            class="inline-flex items-center gap-1.5 rounded-md border border-slate-200 px-2.5 py-1.5 text-xs hover:bg-slate-50"
                        >
                            <FileText class="h-3.5 w-3.5 text-slate-400" /> {{ a.original_name }} <span class="text-slate-400">{{ formatSize(a.size) }}</span>
                        </a>
                    </li>
                </ul>
            </article>

            <article
                v-for="c in comments"
                :key="c.id"
                class="rounded-xl border p-5 shadow-xs"
                :class="c.is_internal ? 'border-amber-200 bg-amber-50/60' : c.user.is_staff ? 'border-brand-100 bg-white' : 'border-slate-200 bg-white'"
            >
                <header class="flex items-center gap-3">
                    <Avatar :name="c.user.name" :staff="c.user.is_staff" />
                    <div class="text-sm">
                        <p class="font-medium">
                            {{ c.user.name }}
                            <span v-if="c.user.is_staff" class="ml-1 rounded bg-brand-50 px-1.5 py-0.5 text-[11px] font-medium text-brand-700">Tim IT</span>
                        </p>
                        <p class="text-slate-500" :title="formatDateTime(c.created_at)">{{ timeAgo(c.created_at) }}</p>
                    </div>
                    <span v-if="c.is_internal" class="ml-auto inline-flex items-center gap-1 text-xs font-medium text-amber-700"
                        ><Lock class="h-3.5 w-3.5" /> Catatan internal</span
                    >
                </header>
                <p class="mt-3 text-sm leading-6 whitespace-pre-line">{{ c.body }}</p>
                <ul v-if="c.attachments.length" class="mt-3 flex flex-wrap gap-2">
                    <li v-for="a in c.attachments" :key="a.id">
                        <a
                            :href="route('attachments.show', a.id)"
                            class="inline-flex items-center gap-1.5 rounded-md border border-slate-200 bg-white px-2.5 py-1.5 text-xs hover:bg-slate-50"
                        >
                            <FileText class="h-3.5 w-3.5 text-slate-400" /> {{ a.original_name }}
                        </a>
                    </li>
                </ul>
            </article>

            <!-- Form balasan -->
            <Card v-if="can.comment">
                <form class="space-y-3" @submit.prevent="sendReply">
                    <label for="reply" class="sr-only">Balasan</label>
                    <textarea
                        id="reply"
                        v-model="reply.body"
                        rows="4"
                        class="input"
                        :class="reply.is_internal ? 'border-amber-300 bg-amber-50/50' : ''"
                        :placeholder="reply.is_internal ? 'Catatan hanya untuk tim IT...' : 'Tulis balasan...'"
                    />
                    <p v-if="reply.errors.body" class="text-xs text-red-600">{{ reply.errors.body }}</p>
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div class="flex flex-wrap items-center gap-4">
                            <FileInput id="reply-files" v-model="reply.attachments" />
                            <label v-if="can.manage" class="flex items-center gap-1.5 text-sm text-slate-600">
                                <input v-model="reply.is_internal" type="checkbox" class="rounded border-slate-300" /> Catatan internal
                            </label>
                        </div>
                        <button type="submit" class="btn-primary" :disabled="reply.processing || !reply.body.trim()">
                            {{ reply.is_internal ? 'Simpan catatan' : 'Kirim balasan' }}
                        </button>
                    </div>
                </form>
            </Card>
            <p v-else class="rounded-lg bg-slate-100 px-4 py-3 text-center text-sm text-slate-500">
                Tiket ini sudah {{ ticket.status.label.toLowerCase() }} dan tidak bisa dibalas.
            </p>
        </div>

        <!-- Panel samping -->
        <aside class="space-y-4">
            <Card v-if="can.statuses.length" title="Tindakan">
                <div class="flex flex-col gap-2">
                    <button
                        v-for="s in can.statuses"
                        :key="s.value"
                        type="button"
                        :class="
                            ['resolved', 'closed'].includes(s.value) ? 'btn-primary' : s.value === 'cancelled' ? 'btn-secondary text-red-600' : 'btn-secondary'
                        "
                        @click="setStatus(s.value)"
                    >
                        {{ statusButton(s) }}
                    </button>
                </div>
            </Card>

            <Card v-if="can.rate" title="Bagaimana layanan kami?">
                <form class="space-y-3" @submit.prevent="sendRating">
                    <div class="flex gap-1" role="radiogroup" aria-label="Nilai 1 sampai 5" @mouseleave="hover = 0">
                        <button
                            v-for="n in 5"
                            :key="n"
                            type="button"
                            role="radio"
                            :aria-checked="rating.rating === n"
                            :aria-label="`${n} bintang`"
                            @click="rating.rating = n"
                            @mouseenter="hover = n"
                        >
                            <Star class="h-7 w-7" :class="n <= (hover || rating.rating) ? 'fill-amber-400 text-amber-400' : 'text-slate-300'" />
                        </button>
                    </div>
                    <textarea v-model="rating.comment" rows="2" class="input" placeholder="Komentar (opsional)" aria-label="Komentar penilaian" />
                    <button type="submit" class="btn-primary w-full" :disabled="!rating.rating || rating.processing">Kirim penilaian</button>
                </form>
            </Card>

            <Card title="Detail">
                <dl class="space-y-4 text-sm">
                    <div>
                        <dt class="text-xs text-slate-500">Teknisi</dt>
                        <dd v-if="can.manage" class="mt-1">
                            <select class="input" :value="ticket.assignee?.id ?? ''" aria-label="Tugaskan ke" @change="assignTo">
                                <option value="">Belum ditugaskan</option>
                                <option v-for="a in agents" :key="a.id" :value="a.id">{{ a.name }}</option>
                            </select>
                        </dd>
                        <dd v-else class="mt-1 font-medium">{{ ticket.assignee?.name ?? 'Menunggu penugasan' }}</dd>
                    </div>
                    <div v-if="can.manage">
                        <dt class="text-xs text-slate-500">Prioritas</dt>
                        <dd class="mt-1">
                            <select class="input" :value="ticket.priority.value" aria-label="Prioritas" @change="setPriority">
                                <option v-for="p in priorities" :key="p.value" :value="p.value">{{ p.label }}</option>
                            </select>
                        </dd>
                    </div>
                    <div class="grid grid-cols-2 gap-3 border-t border-slate-100 pt-4">
                        <div>
                            <dt class="text-xs text-slate-500">Respons pertama</dt>
                            <dd class="mt-1"><SlaBadge :sla="ticket.sla.response" label="Tenggat respons" /></dd>
                            <dd class="mt-1 text-xs text-slate-500">{{ formatDateTime(ticket.first_responded_at ?? ticket.sla.response.due_at) }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs text-slate-500">Penyelesaian</dt>
                            <dd class="mt-1"><SlaBadge :sla="ticket.sla.resolution" label="Tenggat penyelesaian" /></dd>
                            <dd class="mt-1 text-xs text-slate-500">{{ formatDateTime(ticket.resolved_at ?? ticket.sla.resolution.due_at) }}</dd>
                        </div>
                    </div>
                    <p class="text-xs text-slate-400">SLA dihitung dalam jam kerja (Sen–Jum 08.00–17.00 WIB) dan dijeda saat menunggu pelapor.</p>
                    <div v-if="ticket.satisfaction_rating" class="border-t border-slate-100 pt-4">
                        <dt class="text-xs text-slate-500">Penilaian pelapor</dt>
                        <dd class="mt-1 flex gap-0.5">
                            <Star
                                v-for="n in 5"
                                :key="n"
                                class="h-4 w-4"
                                :class="n <= ticket.satisfaction_rating ? 'fill-amber-400 text-amber-400' : 'text-slate-300'"
                            />
                        </dd>
                        <dd v-if="ticket.satisfaction_comment" class="mt-1 text-slate-600 italic">"{{ ticket.satisfaction_comment }}"</dd>
                    </div>
                </dl>
            </Card>

            <Card title="Riwayat">
                <ol class="space-y-3 border-l border-slate-200 pl-4 text-xs">
                    <li v-for="a in activities" :key="a.id" class="relative">
                        <span class="absolute top-1 -left-[1.31rem] h-2 w-2 rounded-full bg-slate-300" />
                        <p>
                            <span class="font-medium text-slate-700">{{ a.user ?? 'Sistem' }}</span> {{ activityText(a) }}
                        </p>
                        <p class="text-slate-400">{{ formatDateTime(a.created_at) }}</p>
                    </li>
                </ol>
            </Card>
        </aside>
    </div>
</template>
