<script setup lang="ts">
import type { Option } from '@/types';

defineProps<{ priority: Option }>();

const dots: Record<string, string> = {
    low: 'bg-slate-400',
    medium: 'bg-sky-500',
    high: 'bg-orange-500',
    urgent: 'bg-red-600',
};
</script>

<template>
    <span class="inline-flex items-center gap-1.5 text-xs font-medium whitespace-nowrap text-slate-700">
        <span class="h-2 w-2 rounded-full" :class="dots[priority.value]" aria-hidden="true" />
        {{ priority.label }}
    </span>
</template>
