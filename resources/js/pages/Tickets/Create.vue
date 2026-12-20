<script setup lang="ts">
import Card from '@/components/Card.vue';
import FileInput from '@/components/FileInput.vue';
import FormField from '@/components/FormField.vue';
import type { Category, Option } from '@/types';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { ArrowLeft, Lightbulb } from 'lucide-vue-next';
import { computed, watch } from 'vue';
import { route } from 'ziggy-js';

const props = defineProps<{
    options: { priorities: Option[]; categories: Category[] };
    suggestions?: { title: string; slug: string }[];
}>();

const form = useForm({
    title: '',
    category_id: '' as number | '',
    priority: 'medium',
    description: '',
    attachments: [] as File[],
});

const category = computed(() => props.options.categories.find((c) => c.id === form.category_id));
const priorityHelp: Record<string, string> = {
    low: 'Tidak mengganggu pekerjaan, bisa dijadwalkan.',
    medium: 'Pekerjaan terganggu tapi masih ada cara lain.',
    high: 'Pekerjaan Anda terhenti.',
    urgent: 'Banyak orang atau layanan penting terhenti.',
};

// Saran artikel: hanya prop "suggestions" yang diminta ulang ke server (partial reload)
let timer: ReturnType<typeof setTimeout>;
watch(
    () => form.title,
    (title) => {
        clearTimeout(timer);
        if (title.trim().length < 4) return;
        timer = setTimeout(() => router.reload({ only: ['suggestions'], data: { q: title } }), 400);
    },
);

const submit = () => form.post(route('tickets.store'), { forceFormData: true });
</script>

<template>
    <Head title="Buat Tiket" />
    <Link :href="route('tickets.index')" class="mb-4 inline-flex items-center gap-1 text-sm text-slate-500 hover:text-slate-700"
        ><ArrowLeft class="h-4 w-4" /> Kembali</Link
    >
    <h1 class="mb-6 text-2xl font-semibold">Buat Tiket Baru</h1>

    <div class="grid gap-6 lg:grid-cols-3">
        <Card class="lg:col-span-2">
            <form class="space-y-5" novalidate @submit.prevent="submit">
                <FormField label="Judul" for="title" :error="form.errors.title" hint="Singkat dan spesifik, contoh: Printer lantai 2 paper jam">
                    <input id="title" v-model="form.title" class="input" maxlength="150" autofocus />
                </FormField>

                <div class="grid gap-5 sm:grid-cols-2">
                    <FormField label="Kategori" for="category" :error="form.errors.category_id" :hint="category?.description ?? undefined">
                        <select id="category" v-model="form.category_id" class="input">
                            <option value="" disabled>Pilih kategori</option>
                            <option v-for="c in options.categories" :key="c.id" :value="c.id">{{ c.name }}</option>
                        </select>
                    </FormField>
                    <FormField label="Prioritas" for="priority" :error="form.errors.priority" :hint="priorityHelp[form.priority]">
                        <select id="priority" v-model="form.priority" class="input">
                            <option v-for="p in options.priorities" :key="p.value" :value="p.value">{{ p.label }}</option>
                        </select>
                    </FormField>
                </div>

                <FormField
                    label="Deskripsi"
                    for="description"
                    :error="form.errors.description"
                    hint="Apa yang terjadi, sejak kapan, dan pesan error yang muncul."
                >
                    <textarea id="description" v-model="form.description" rows="7" class="input" maxlength="5000" />
                </FormField>

                <div>
                    <FileInput id="attachments" v-model="form.attachments" />
                    <p v-for="(msg, key) in form.errors" v-show="String(key).startsWith('attachments')" :key="key" class="mt-1 text-xs text-red-600">
                        {{ msg }}
                    </p>
                    <p class="mt-1 text-xs text-slate-500">Maks. 3 file, 5 MB per file (gambar, PDF, dokumen, log).</p>
                </div>

                <div class="flex justify-end gap-2 border-t border-slate-100 pt-5">
                    <Link :href="route('tickets.index')" class="btn-secondary">Batal</Link>
                    <button type="submit" class="btn-primary" :disabled="form.processing">Kirim Tiket</button>
                </div>
            </form>
        </Card>

        <aside>
            <Card>
                <div class="flex gap-3">
                    <Lightbulb class="h-5 w-5 shrink-0 text-amber-500" />
                    <div class="text-sm">
                        <p class="font-medium">Coba solusi cepat dulu</p>
                        <p v-if="!suggestions?.length" class="mt-1 text-slate-500">
                            Saat Anda mengetik judul, artikel basis pengetahuan yang relevan akan muncul di sini.
                        </p>
                        <ul v-else class="mt-2 space-y-2">
                            <li v-for="s in suggestions" :key="s.slug">
                                <a :href="route('kb.show', s.slug)" target="_blank" class="text-brand-700 hover:underline">{{ s.title }}</a>
                            </li>
                        </ul>
                    </div>
                </div>
            </Card>
        </aside>
    </div>
</template>
