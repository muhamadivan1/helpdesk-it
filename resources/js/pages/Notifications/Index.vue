<script setup lang="ts">
import Card from '@/components/Card.vue';
import EmptyState from '@/components/EmptyState.vue';
import { timeAgo } from '@/lib/format';
import { Head, Link, router } from '@inertiajs/vue3';
import { route } from 'ziggy-js';

defineProps<{
    notifications: {
        data: { id: string; read: boolean; created_at: string; data: { code: string; title: string; message: string } }[];
    };
}>();
</script>

<template>
    <Head title="Notifikasi" />
    <div class="mb-6 flex items-end justify-between gap-4">
        <h1 class="text-2xl font-semibold">Notifikasi</h1>
        <button type="button" class="btn-secondary" @click="router.post(route('notifications.read-all'), {}, { preserveScroll: true })">
            Tandai semua dibaca
        </button>
    </div>
    <Card flush>
        <ul v-if="notifications.data.length" class="divide-y divide-slate-100">
            <li v-for="n in notifications.data" :key="n.id">
                <Link :href="route('notifications.open', n.id)" class="flex gap-3 px-5 py-4 hover:bg-slate-50">
                    <span class="mt-1.5 h-2 w-2 shrink-0 rounded-full" :class="n.read ? 'bg-transparent' : 'bg-brand-600'" />
                    <span class="min-w-0 flex-1">
                        <span class="block text-sm" :class="n.read ? 'text-slate-600' : 'font-medium text-ink'">{{ n.data.message }}</span>
                        <span class="block truncate text-xs text-slate-500"
                            ><span class="font-mono">{{ n.data.code }}</span> · {{ n.data.title }}</span
                        >
                    </span>
                    <span class="text-xs whitespace-nowrap text-slate-400">{{ timeAgo(n.created_at) }}</span>
                </Link>
            </li>
        </ul>
        <EmptyState v-else title="Belum ada notifikasi" />
    </Card>
</template>
