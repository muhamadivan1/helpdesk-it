<script setup lang="ts">
import { formatSize } from '@/lib/format';
import { Paperclip, X } from 'lucide-vue-next';

const files = defineModel<File[]>({ default: () => [] });
defineProps<{ id: string; max?: number }>();

function add(e: Event) {
    const input = e.target as HTMLInputElement;
    files.value = [...files.value, ...Array.from(input.files ?? [])];
    input.value = '';
}
const remove = (i: number) => (files.value = files.value.filter((_, idx) => idx !== i));
</script>

<template>
    <div>
        <label :for="id" class="inline-flex cursor-pointer items-center gap-1.5 rounded-md text-sm font-medium text-brand-700 hover:underline">
            <Paperclip class="h-4 w-4" /> Lampirkan file
        </label>
        <input :id="id" type="file" multiple class="sr-only" :disabled="files.length >= (max ?? 3)" @change="add" />
        <ul v-if="files.length" class="mt-2 space-y-1">
            <li v-for="(f, i) in files" :key="i" class="flex items-center justify-between rounded-md bg-slate-50 px-2.5 py-1.5 text-sm">
                <span class="truncate"
                    >{{ f.name }} <span class="text-slate-400">({{ formatSize(f.size) }})</span></span
                >
                <button type="button" class="text-slate-400 hover:text-red-600" :aria-label="`Hapus ${f.name}`" @click="remove(i)">
                    <X class="h-4 w-4" />
                </button>
            </li>
        </ul>
    </div>
</template>
