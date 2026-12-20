<script setup lang="ts">
import type { SharedProps } from '@/types';
import { formatDate } from '@/lib/format';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { ArrowLeft, Pencil, Trash2 } from 'lucide-vue-next';
import { computed, ref } from 'vue';
import { route } from 'ziggy-js';

const props = defineProps<{
    article: { title: string; slug: string; html: string; category: string | null; author: string; views: number; is_published: boolean; updated_at: string };
}>();
const isStaff = computed(() => usePage<SharedProps>().props.auth.user!.role !== 'requester');
// Konfirmasi dua langkah (tanpa window.confirm)
const confirming = ref(false);
const remove = () => {
    if (!confirming.value) return (confirming.value = true);
    router.delete(route('kb.destroy', props.article.slug));
};
</script>

<template>
    <Head :title="article.title" />
    <Link :href="route('kb.index')" class="mb-4 inline-flex items-center gap-1 text-sm text-slate-500 hover:text-slate-700"
        ><ArrowLeft class="h-4 w-4" /> Basis Pengetahuan</Link
    >
    <article class="mx-auto max-w-3xl rounded-xl border border-slate-200 bg-white p-6 shadow-xs sm:p-10">
        <p class="text-sm font-medium text-brand-700">
            {{ article.category ?? 'Umum' }}
            <span v-if="!article.is_published" class="ml-2 rounded bg-amber-100 px-1.5 py-0.5 text-xs text-amber-800">Draf</span>
        </p>
        <h1 class="mt-2 text-3xl font-semibold">{{ article.title }}</h1>
        <p class="mt-2 text-sm text-slate-500">Oleh {{ article.author }} · diperbarui {{ formatDate(article.updated_at) }} · {{ article.views }} kali dibaca</p>
        <!-- HTML dari Markdown sudah dibersihkan di server (html_input: strip) -->
        <div class="prose-kb mt-6 text-slate-700" v-html="article.html" />
        <div class="mt-10 flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 pt-6">
            <p class="text-sm text-slate-500">Masalah belum teratasi?</p>
            <div class="flex gap-2">
                <template v-if="isStaff">
                    <Link :href="route('kb.edit', article.slug)" class="btn-secondary"><Pencil class="h-4 w-4" /> Ubah</Link>
                    <button type="button" class="btn-secondary text-red-600" @click="remove">
                        <Trash2 class="h-4 w-4" /> {{ confirming ? 'Yakin hapus?' : 'Hapus' }}
                    </button>
                </template>
                <Link :href="route('tickets.create')" class="btn-primary">Buat Tiket</Link>
            </div>
        </div>
    </article>
</template>
