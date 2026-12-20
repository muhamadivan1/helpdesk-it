<script setup lang="ts">
import Card from '@/components/Card.vue';
import EmptyState from '@/components/EmptyState.vue';
import type { Category, SharedProps } from '@/types';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { Eye, Plus, Search } from 'lucide-vue-next';
import { computed, reactive, watch } from 'vue';
import { route } from 'ziggy-js';

interface ArticleItem {
    title: string;
    slug: string;
    excerpt: string;
    category: string | null;
    views: number;
    is_published: boolean;
}
const props = defineProps<{
    articles: { data: ArticleItem[]; total: number; links: { url: string | null; label: string; active: boolean }[] };
    filters: { q: string; category: number | null };
    categories: Category[];
}>();

const isStaff = computed(() => usePage<SharedProps>().props.auth.user!.role !== 'requester');
const form = reactive({ q: props.filters.q, category: props.filters.category });
let t: ReturnType<typeof setTimeout>;
watch(form, () => {
    clearTimeout(t);
    t = setTimeout(
        () => router.get(route('kb.index'), { q: form.q || undefined, category: form.category || undefined }, { preserveState: true, replace: true }),
        300,
    );
});
</script>

<template>
    <Head title="Basis Pengetahuan" />
    <div class="mb-6 flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="text-2xl font-semibold">Basis Pengetahuan</h1>
            <p class="mt-1 text-sm text-slate-500">Panduan swalayan untuk masalah IT yang sering terjadi.</p>
        </div>
        <Link v-if="isStaff" :href="route('kb.create')" class="btn-primary"><Plus class="h-4 w-4" /> Tulis Artikel</Link>
    </div>

    <div class="mb-6 flex flex-wrap gap-3">
        <div class="relative min-w-64 flex-1">
            <Search class="pointer-events-none absolute top-2.5 left-3 h-4 w-4 text-slate-400" />
            <input v-model="form.q" type="search" class="input pl-9" placeholder="Cari solusi, contoh: VPN, printer, password" aria-label="Cari artikel" />
        </div>
        <select v-model="form.category" class="input w-auto" aria-label="Kategori">
            <option :value="null">Semua kategori</option>
            <option v-for="c in categories" :key="c.id" :value="c.id">{{ c.name }}</option>
        </select>
    </div>

    <div v-if="articles.data.length" class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
        <Link
            v-for="a in articles.data"
            :key="a.slug"
            :href="route('kb.show', a.slug)"
            class="group flex flex-col rounded-xl border border-slate-200 bg-white p-5 shadow-xs transition hover:border-brand-500"
        >
            <p class="text-xs font-medium text-brand-700">
                {{ a.category ?? 'Umum' }}<span v-if="!a.is_published" class="ml-2 rounded bg-amber-100 px-1.5 py-0.5 text-amber-800">Draf</span>
            </p>
            <h2 class="mt-2 font-semibold group-hover:text-brand-700">{{ a.title }}</h2>
            <p class="mt-2 line-clamp-3 flex-1 text-sm text-slate-500">{{ a.excerpt }}</p>
            <p class="mt-4 inline-flex items-center gap-1 text-xs text-slate-400"><Eye class="h-3.5 w-3.5" /> {{ a.views }} kali dibaca</p>
        </Link>
    </div>
    <Card v-else><EmptyState title="Artikel tidak ditemukan" text="Coba kata kunci lain, atau buat tiket bila masalah belum terjawab." /></Card>
</template>
