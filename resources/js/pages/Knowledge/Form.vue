<script setup lang="ts">
import Card from '@/components/Card.vue';
import FormField from '@/components/FormField.vue';
import type { Category } from '@/types';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { route } from 'ziggy-js';

const props = defineProps<{
    article: { title: string; slug: string; category_id: number | null; body: string; is_published: boolean } | null;
    categories: Category[];
}>();

const form = useForm({
    title: props.article?.title ?? '',
    category_id: props.article?.category_id ?? null,
    body: props.article?.body ?? '',
    is_published: props.article?.is_published ?? true,
});
const submit = () => (props.article ? form.put(route('kb.update', props.article.slug)) : form.post(route('kb.store')));
</script>

<template>
    <Head :title="article ? 'Ubah Artikel' : 'Tulis Artikel'" />
    <h1 class="mb-6 text-2xl font-semibold">{{ article ? 'Ubah Artikel' : 'Tulis Artikel' }}</h1>
    <Card class="max-w-3xl">
        <form class="space-y-5" @submit.prevent="submit">
            <FormField label="Judul" for="title" :error="form.errors.title">
                <input id="title" v-model="form.title" class="input" />
            </FormField>
            <FormField label="Kategori" for="category" :error="form.errors.category_id">
                <select id="category" v-model="form.category_id" class="input">
                    <option :value="null">Umum</option>
                    <option v-for="c in categories" :key="c.id" :value="c.id">{{ c.name }}</option>
                </select>
            </FormField>
            <FormField label="Isi artikel" for="body" :error="form.errors.body" hint="Mendukung Markdown: ## Judul, **tebal**, daftar 1. 2. 3., tabel.">
                <textarea id="body" v-model="form.body" rows="16" class="input font-mono" />
            </FormField>
            <label class="flex items-center gap-2 text-sm"
                ><input v-model="form.is_published" type="checkbox" class="rounded border-slate-300" /> Terbitkan (terlihat oleh semua pengguna)</label
            >
            <div class="flex justify-end gap-2 border-t border-slate-100 pt-5">
                <Link :href="article ? route('kb.show', article.slug) : route('kb.index')" class="btn-secondary">Batal</Link>
                <button type="submit" class="btn-primary" :disabled="form.processing">Simpan</button>
            </div>
        </form>
    </Card>
</template>
