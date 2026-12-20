<script setup lang="ts">
import Card from '@/components/Card.vue';
import StatCard from '@/components/StatCard.vue';
import { formatMinutes } from '@/lib/format';
import { Head, router } from '@inertiajs/vue3';
import { Download } from 'lucide-vue-next';
import { computed, reactive } from 'vue';
import { route } from 'ziggy-js';

interface Summary {
    total: number;
    resolved: number;
    sla_response: number | null;
    sla_resolution: number | null;
    avg_response_minutes: number | null;
    avg_resolution_minutes: number | null;
    csat: number | null;
}
const props = defineProps<{
    filters: { from: string; to: string };
    summary: Summary;
    byCategory: (Summary & { name: string })[];
    byAgent: (Summary & { name: string })[];
}>();

const range = reactive({ ...props.filters });
const apply = () => router.get(route('reports.index'), range, { preserveState: true });
const exportUrl = computed(() => route('reports.export', range));
const pct = (v: number | null) => (v === null ? '-' : `${v}%`);
const tone = (v: number | null) => (v === null ? '' : v >= 90 ? 'text-emerald-600' : v >= 75 ? 'text-amber-600' : 'text-red-600');
</script>

<template>
    <Head title="Laporan" />
    <div class="mb-6 flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="text-2xl font-semibold">Laporan Layanan</h1>
            <p class="mt-1 text-sm text-slate-500">Waktu dihitung dalam jam kerja, sama seperti cara SLA diukur.</p>
        </div>
        <form class="flex flex-wrap items-end gap-2" @submit.prevent="apply">
            <label class="text-xs text-slate-500">Dari<input v-model="range.from" type="date" class="mt-1 input" /></label>
            <label class="text-xs text-slate-500">Sampai<input v-model="range.to" type="date" class="mt-1 input" /></label>
            <button type="submit" class="btn-secondary">Terapkan</button>
            <a :href="exportUrl" class="btn-primary"><Download class="h-4 w-4" /> Ekspor CSV</a>
        </form>
    </div>

    <div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
        <StatCard label="Tiket masuk" :value="summary.total" :hint="`${summary.resolved} diselesaikan`" />
        <StatCard
            label="Respons tepat SLA"
            :value="pct(summary.sla_response)"
            :tone="summary.sla_response !== null && summary.sla_response < 90 ? 'warning' : 'success'"
            :hint="`rata-rata ${formatMinutes(summary.avg_response_minutes)}`"
        />
        <StatCard
            label="Penyelesaian tepat SLA"
            :value="pct(summary.sla_resolution)"
            :tone="summary.sla_resolution !== null && summary.sla_resolution < 90 ? 'warning' : 'success'"
            :hint="`rata-rata ${formatMinutes(summary.avg_resolution_minutes)}`"
        />
        <StatCard label="Kepuasan (CSAT)" :value="summary.csat !== null ? `${summary.csat} / 5` : '-'" />
    </div>

    <Card
        v-for="section in [
            { title: 'Per kategori', rows: byCategory },
            { title: 'Per teknisi', rows: byAgent },
        ]"
        :key="section.title"
        :title="section.title"
        flush
        class="mt-6"
    >
        <div class="overflow-x-auto">
            <table class="table-base">
                <thead class="bg-slate-50/70">
                    <tr>
                        <th>Nama</th>
                        <th class="text-right">Masuk</th>
                        <th class="text-right">Selesai</th>
                        <th class="text-right">SLA respons</th>
                        <th class="text-right">SLA selesai</th>
                        <th class="text-right">Rata-rata selesai</th>
                        <th class="text-right">CSAT</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 tabular-nums">
                    <tr v-for="r in section.rows" :key="r.name">
                        <td class="font-medium">{{ r.name }}</td>
                        <td class="text-right">{{ r.total }}</td>
                        <td class="text-right">{{ r.resolved }}</td>
                        <td class="text-right" :class="tone(r.sla_response)">{{ pct(r.sla_response) }}</td>
                        <td class="text-right" :class="tone(r.sla_resolution)">{{ pct(r.sla_resolution) }}</td>
                        <td class="text-right">{{ formatMinutes(r.avg_resolution_minutes) }}</td>
                        <td class="text-right">{{ r.csat ?? '-' }}</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </Card>
</template>
