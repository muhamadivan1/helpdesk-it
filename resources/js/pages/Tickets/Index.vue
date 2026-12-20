<script setup lang="ts">
import Card from '@/components/Card.vue';
import EmptyState from '@/components/EmptyState.vue';
import Pagination from '@/components/Pagination.vue';
import TicketTable from '@/components/TicketTable.vue';
import type { Category, Option, Paginated, SharedProps, Ticket } from '@/types';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { Plus, Search } from 'lucide-vue-next';
import { computed, reactive, watch } from 'vue';
import { route } from 'ziggy-js';

const props = defineProps<{
    tickets: Paginated<Ticket>;
    filters: { status: string; q?: string; priority?: string; category?: number; assignee?: string };
    options: { statuses: Option[]; priorities: Option[]; categories: Category[] };
}>();

const isStaff = computed(() => usePage<SharedProps>().props.auth.user!.role !== 'requester');
const form = reactive({ ...props.filters });

const tabs = [
    { value: 'active', label: 'Aktif' },
    { value: 'waiting_user', label: 'Menunggu pelapor' },
    { value: 'resolved', label: 'Selesai' },
    { value: 'all', label: 'Semua' },
];

// Terapkan filter: request ulang ke server (URL ikut berubah, bisa di-bookmark)
let debounce: ReturnType<typeof setTimeout>;
watch(
    form,
    () => {
        clearTimeout(debounce);
        debounce = setTimeout(() => {
            const query = Object.fromEntries(Object.entries(form).filter(([, v]) => v !== '' && v !== null && v !== undefined));
            router.get(route('tickets.index'), query, { preserveState: true, preserveScroll: true, replace: true });
        }, 300);
    },
    { deep: true },
);
</script>

<template>
    <Head title="Tiket" />
    <div class="mb-6 flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="text-2xl font-semibold">{{ isStaff ? 'Tiket' : 'Tiket Saya' }}</h1>
            <p class="mt-1 text-sm text-slate-500">
                {{ isStaff ? 'Tiket aktif diurutkan dari yang paling mendesak dan tenggatnya terdekat.' : 'Pantau semua laporan yang pernah Anda buat.' }}
            </p>
        </div>
        <Link :href="route('tickets.create')" class="btn-primary"><Plus class="h-4 w-4" /> Buat Tiket</Link>
    </div>

    <Card flush>
        <div class="flex flex-wrap gap-1 border-b border-slate-100 px-3 pt-2" role="tablist">
            <button
                v-for="t in tabs"
                :key="t.value"
                role="tab"
                :aria-selected="form.status === t.value"
                class="-mb-px border-b-2 px-3 py-2 text-sm font-medium"
                :class="form.status === t.value ? 'border-brand-600 text-brand-700' : 'border-transparent text-slate-500 hover:text-slate-700'"
                @click="form.status = t.value"
            >
                {{ t.label }}
            </button>
        </div>

        <div class="flex flex-wrap gap-3 p-4">
            <div class="relative min-w-56 flex-1">
                <Search class="pointer-events-none absolute top-2.5 left-3 h-4 w-4 text-slate-400" />
                <input v-model="form.q" type="search" placeholder="Cari kode atau judul tiket..." aria-label="Cari tiket" class="input pl-9" />
            </div>
            <select v-model="form.priority" aria-label="Filter prioritas" class="input w-auto">
                <option :value="undefined">Semua prioritas</option>
                <option v-for="p in options.priorities" :key="p.value" :value="p.value">{{ p.label }}</option>
            </select>
            <select v-model="form.category" aria-label="Filter kategori" class="input w-auto">
                <option :value="undefined">Semua kategori</option>
                <option v-for="c in options.categories" :key="c.id" :value="c.id">{{ c.name }}</option>
            </select>
            <select v-if="isStaff" v-model="form.assignee" aria-label="Filter penugasan" class="input w-auto">
                <option :value="undefined">Semua teknisi</option>
                <option value="me">Ditugaskan ke saya</option>
                <option value="unassigned">Belum ditugaskan</option>
            </select>
        </div>

        <TicketTable v-if="tickets.data.length" :tickets="tickets.data" :show-requester="isStaff" show-assignee />
        <EmptyState v-else title="Tidak ada tiket" text="Coba ubah filter atau kata kunci pencarian." />
        <Pagination v-if="tickets.meta" :links="tickets.meta.links" :from="tickets.meta.from" :to="tickets.meta.to" :total="tickets.meta.total" />
    </Card>
</template>
