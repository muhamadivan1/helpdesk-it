<script setup lang="ts">
import { formatDateTime, formatMinutes } from '@/lib/format';
import type { SlaPart } from '@/types';
import { computed } from 'vue';

const props = defineProps<{ sla: SlaPart; label?: string }>();

/** Tampilan status SLA: warna + teks singkat + tooltip tenggat. */
const view = computed(() => {
    const s = props.sla;
    switch (s.status) {
        case 'breached':
            return { text: 'Lewat SLA', cls: 'bg-red-50 text-red-700 ring-red-600/20' };
        case 'at_risk':
            return { text: `Sisa ${formatMinutes(s.remaining_minutes)}`, cls: 'bg-amber-50 text-amber-800 ring-amber-600/20' };
        case 'on_track':
            return { text: `Sisa ${formatMinutes(s.remaining_minutes)}`, cls: 'bg-slate-50 text-slate-600 ring-slate-500/20' };
        case 'met':
            return { text: 'Tepat waktu', cls: 'bg-emerald-50 text-emerald-700 ring-emerald-600/20' };
        case 'paused':
            return { text: 'Dijeda', cls: 'bg-slate-100 text-slate-500 ring-slate-500/20' };
        default:
            return null;
    }
});
</script>

<template>
    <span
        v-if="view"
        class="inline-flex items-center rounded px-1.5 py-0.5 text-xs font-medium whitespace-nowrap ring-1 ring-inset"
        :class="view.cls"
        :title="sla.due_at ? `${label ?? 'Tenggat'}: ${formatDateTime(sla.due_at)} (jam kerja)` : undefined"
    >
        {{ view.text }}
    </span>
    <span v-else class="text-xs text-slate-400">-</span>
</template>
