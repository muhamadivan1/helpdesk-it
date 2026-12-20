<script setup lang="ts">
import PriorityBadge from '@/components/PriorityBadge.vue';
import SlaBadge from '@/components/SlaBadge.vue';
import StatusBadge from '@/components/StatusBadge.vue';
import { timeAgo } from '@/lib/format';
import type { Ticket } from '@/types';
import { Link } from '@inertiajs/vue3';
import { MessageSquare } from 'lucide-vue-next';

defineProps<{ tickets: Ticket[]; showRequester?: boolean; showAssignee?: boolean }>();
</script>

<template>
    <div class="overflow-x-auto">
        <table class="table-base">
            <thead class="bg-slate-50/70">
                <tr>
                    <th>Tiket</th>
                    <th>Status</th>
                    <th>Prioritas</th>
                    <th class="hidden md:table-cell">SLA</th>
                    <th v-if="showRequester" class="hidden lg:table-cell">Pelapor</th>
                    <th v-if="showAssignee" class="hidden lg:table-cell">Teknisi</th>
                    <th class="hidden sm:table-cell">Dibuat</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                <tr v-for="t in tickets" :key="t.id" class="hover:bg-slate-50/60">
                    <td class="max-w-md min-w-52">
                        <Link :href="route('tickets.show', t.id)" class="font-medium text-ink hover:text-brand-700">{{ t.title }}</Link>
                        <p class="mt-0.5 flex flex-wrap items-center gap-x-2 text-xs text-slate-500">
                            <span class="font-mono whitespace-nowrap">{{ t.code }}</span>
                            <span v-if="t.category" class="whitespace-nowrap">· {{ t.category.name }}</span>
                            <span v-if="t.comments_count" class="inline-flex items-center gap-0.5"
                                ><MessageSquare class="h-3 w-3" />{{ t.comments_count }}</span
                            >
                        </p>
                    </td>
                    <td><StatusBadge :status="t.status" /></td>
                    <td><PriorityBadge :priority="t.priority" /></td>
                    <td class="hidden md:table-cell">
                        <SlaBadge :sla="t.sla.resolution.status === 'none' ? t.sla.response : t.sla.resolution" label="Tenggat penyelesaian" />
                    </td>
                    <td v-if="showRequester" class="hidden text-slate-600 lg:table-cell">{{ t.requester?.name }}</td>
                    <td v-if="showAssignee" class="hidden text-slate-600 lg:table-cell">{{ t.assignee?.name ?? '—' }}</td>
                    <td class="hidden text-xs whitespace-nowrap text-slate-500 sm:table-cell">{{ timeAgo(t.created_at) }}</td>
                </tr>
            </tbody>
        </table>
    </div>
</template>
