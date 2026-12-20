<script setup lang="ts">
import type { Option } from '@/types';

defineProps<{ status: Option }>();

const tones: Record<string, string> = {
    open: 'bg-sky-50 text-sky-700 ring-sky-600/20',
    in_progress: 'bg-indigo-50 text-indigo-700 ring-indigo-600/20',
    waiting_user: 'bg-amber-50 text-amber-800 ring-amber-600/20',
    resolved: 'bg-emerald-50 text-emerald-700 ring-emerald-600/20',
    closed: 'bg-slate-100 text-slate-600 ring-slate-500/20',
    cancelled: 'bg-slate-100 text-slate-500 ring-slate-500/20',
};
</script>

<template>
    <span class="inline-flex items-center rounded-full px-2 py-0.5 text-xs font-medium whitespace-nowrap ring-1 ring-inset" :class="tones[status.value]">
        {{ status.label }}
    </span>
</template>
