<script setup lang="ts">
import Card from '@/components/Card.vue';
import EmptyState from '@/components/EmptyState.vue';
import StatCard from '@/components/StatCard.vue';
import TicketTable from '@/components/TicketTable.vue';
import { formatShortDay } from '@/lib/format';
import type { SharedProps, Ticket } from '@/types';
import { Head, Link, usePage } from '@inertiajs/vue3';
import { BarElement, CategoryScale, Chart as ChartJS, Legend, LinearScale, LineElement, PointElement, Tooltip } from 'chart.js';
import { BookOpen, Plus } from 'lucide-vue-next';
import { computed } from 'vue';
import { Line } from 'vue-chartjs';
import { route } from 'ziggy-js';

ChartJS.register(CategoryScale, LinearScale, PointElement, LineElement, BarElement, Tooltip, Legend);

interface AdminStats {
    sla_response: number | null;
    sla_resolution: number | null;
    csat: number | null;
    trend: { date: string; created: number; resolved: number }[];
    by_category: { name: string; active: number }[];
    by_priority: Record<string, number>;
    workload: { name: string; role: string; active: number; resolved_30d: number }[];
}

const props = defineProps<{
    role: 'requester' | 'agent' | 'admin';
    counts: Record<string, number>;
    recent?: Ticket[];
    articles?: { title: string; slug: string; views: number }[];
    queue?: Ticket[];
    admin?: AdminStats;
}>();

const user = computed(() => usePage<SharedProps>().props.auth.user!);
const greeting = computed(() => {
    const h = Number(new Intl.DateTimeFormat('en-GB', { hour: 'numeric', hour12: false, timeZone: 'Asia/Jakarta' }).format(new Date()));
    return h < 11 ? 'Selamat pagi' : h < 15 ? 'Selamat siang' : h < 18 ? 'Selamat sore' : 'Selamat malam';
});

const trendData = computed(() => ({
    labels: props.admin?.trend.map((d) => formatShortDay(d.date)) ?? [],
    datasets: [
        { label: 'Masuk', data: props.admin?.trend.map((d) => d.created) ?? [], borderColor: '#2554e6', backgroundColor: '#2554e6', tension: 0.3 },
        { label: 'Selesai', data: props.admin?.trend.map((d) => d.resolved) ?? [], borderColor: '#10b981', backgroundColor: '#10b981', tension: 0.3 },
    ],
}));
const chartOptions = {
    responsive: true,
    maintainAspectRatio: false,
    animation: false as const,
    plugins: { legend: { position: 'bottom' as const, labels: { boxWidth: 10, font: { size: 11 } } } },
    scales: { y: { beginAtZero: true, ticks: { precision: 0 } }, x: { grid: { display: false } } },
};
const maxCategory = computed(() => Math.max(1, ...(props.admin?.by_category.map((c) => c.active) ?? [1])));
</script>

<template>
    <Head title="Dashboard" />
    <div class="mb-6 flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="text-2xl font-semibold">{{ greeting }}, {{ user.name.split(' ')[0] }}</h1>
            <p class="mt-1 text-sm text-slate-500">
                {{ role === 'requester' ? 'Butuh bantuan IT? Buat tiket atau cari solusinya di basis pengetahuan.' : 'Ringkasan antrean layanan hari ini.' }}
            </p>
        </div>
        <Link :href="route('tickets.create')" class="btn-primary"><Plus class="h-4 w-4" /> Buat Tiket</Link>
    </div>

    <!-- ========== PELAPOR ========== -->
    <template v-if="role === 'requester'">
        <div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
            <StatCard label="Sedang diproses" :value="counts.active" :href="route('tickets.index')" />
            <StatCard
                label="Menunggu jawaban Anda"
                :value="counts.waiting"
                :tone="counts.waiting ? 'warning' : 'default'"
                :href="route('tickets.index', { status: 'waiting_user' })"
            />
            <StatCard
                label="Selesai, perlu konfirmasi"
                :value="counts.resolved"
                :tone="counts.resolved ? 'success' : 'default'"
                :href="route('tickets.index', { status: 'resolved' })"
            />
            <StatCard label="Total tiket" :value="counts.total" :href="route('tickets.index', { status: 'all' })" />
        </div>
        <div class="mt-6 grid gap-6 lg:grid-cols-3">
            <Card title="Tiket terbaru" flush class="lg:col-span-2">
                <TicketTable v-if="recent?.length" :tickets="recent" show-assignee />
                <EmptyState v-else title="Belum ada tiket" text="Laporkan kendala IT pertama Anda.">
                    <Link :href="route('tickets.create')" class="btn-primary">Buat Tiket</Link>
                </EmptyState>
            </Card>
            <Card title="Solusi populer">
                <ul class="space-y-3">
                    <li v-for="a in articles" :key="a.slug">
                        <Link :href="route('kb.show', a.slug)" class="flex gap-2.5 text-sm hover:text-brand-700">
                            <BookOpen class="mt-0.5 h-4 w-4 shrink-0 text-slate-400" /> {{ a.title }}
                        </Link>
                    </li>
                </ul>
            </Card>
        </div>
    </template>

    <!-- ========== TEKNISI & ADMIN ========== -->
    <template v-else>
        <div class="grid grid-cols-2 gap-4 lg:grid-cols-5">
            <StatCard label="Ditugaskan ke saya" :value="counts.my_active" :href="route('tickets.index', { assignee: 'me' })" />
            <StatCard
                label="Belum ditugaskan"
                :value="counts.unassigned"
                :tone="counts.unassigned ? 'warning' : 'default'"
                :href="route('tickets.index', { assignee: 'unassigned' })"
            />
            <StatCard label="Lewat SLA" :value="counts.breached" :tone="counts.breached ? 'danger' : 'success'" hint="dari semua tiket aktif" />
            <StatCard label="Semua tiket aktif" :value="counts.all_active" :href="route('tickets.index')" />
            <StatCard label="Selesai hari ini" :value="counts.resolved_today" tone="success" />
        </div>

        <div v-if="admin" class="mt-6 grid gap-6 lg:grid-cols-3">
            <Card title="Tiket masuk vs selesai (14 hari)" class="lg:col-span-2">
                <div class="h-64"><Line :data="trendData" :options="chartOptions" /></div>
            </Card>
            <Card title="Kinerja 30 hari">
                <dl class="space-y-4">
                    <div
                        v-for="m in [
                            { label: 'Respons tepat SLA', value: admin.sla_response, suffix: '%' },
                            { label: 'Penyelesaian tepat SLA', value: admin.sla_resolution, suffix: '%' },
                            { label: 'Kepuasan pelapor (CSAT)', value: admin.csat, suffix: ' / 5' },
                        ]"
                        :key="m.label"
                    >
                        <dt class="text-xs text-slate-500">{{ m.label }}</dt>
                        <dd class="text-2xl font-semibold tabular-nums">
                            {{ m.value ?? '-' }}<span v-if="m.value !== null" class="text-base text-slate-400">{{ m.suffix }}</span>
                        </dd>
                    </div>
                </dl>
            </Card>
        </div>

        <div class="mt-6 grid gap-6 lg:grid-cols-3">
            <Card title="Antrean saya, tenggat terdekat" flush class="lg:col-span-2">
                <template #action
                    ><Link :href="route('tickets.index', { assignee: 'me' })" class="text-sm text-brand-700 hover:underline">Lihat semua</Link></template
                >
                <TicketTable v-if="queue?.length" :tickets="queue" show-requester />
                <EmptyState v-else title="Antrean kosong" text="Tidak ada tiket aktif yang ditugaskan ke Anda." />
            </Card>

            <Card v-if="admin" title="Tiket aktif per kategori">
                <ul class="space-y-3 text-sm">
                    <li v-for="c in admin.by_category" :key="c.name">
                        <div class="flex justify-between">
                            <span>{{ c.name }}</span><span class="font-semibold tabular-nums">{{ c.active }}</span>
                        </div>
                        <div class="mt-1 h-1.5 rounded-full bg-slate-100">
                            <div class="h-full rounded-full bg-brand-500" :style="{ width: `${(c.active / maxCategory) * 100}%` }" />
                        </div>
                    </li>
                </ul>
            </Card>
        </div>

        <Card v-if="admin" title="Beban kerja teknisi" flush class="mt-6">
            <div class="overflow-x-auto">
                <table class="table-base">
                    <thead class="bg-slate-50/70">
                        <tr>
                            <th>Nama</th>
                            <th>Peran</th>
                            <th class="text-right">Tiket aktif</th>
                            <th class="text-right">Selesai 30 hari</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <tr v-for="w in admin.workload" :key="w.name">
                            <td class="font-medium">{{ w.name }}</td>
                            <td class="text-slate-500">{{ w.role }}</td>
                            <td class="text-right tabular-nums">{{ w.active }}</td>
                            <td class="text-right tabular-nums">{{ w.resolved_30d }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </Card>
    </template>
</template>
