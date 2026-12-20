<script setup lang="ts">
import Card from '@/components/Card.vue';
import FormField from '@/components/FormField.vue';
import Modal from '@/components/Modal.vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import { Plus } from 'lucide-vue-next';
import { ref } from 'vue';
import { route } from 'ziggy-js';

interface Row {
    id: number;
    name: string;
    description: string | null;
    default_agent_id: number | null;
    default_agent: string | null;
    is_active: boolean;
    tickets_count: number;
}
defineProps<{ categories: Row[]; agents: { id: number; name: string }[] }>();

const open = ref(false);
const editing = ref<Row | null>(null);
const form = useForm({ name: '', description: '', default_agent_id: null as number | null, is_active: true });
function openForm(row: Row | null) {
    editing.value = row;
    form.clearErrors();
    Object.assign(
        form,
        row
            ? { name: row.name, description: row.description ?? '', default_agent_id: row.default_agent_id, is_active: row.is_active }
            : { name: '', description: '', default_agent_id: null, is_active: true },
    );
    open.value = true;
}
const submit = () => {
    const opts = { preserveScroll: true, onSuccess: () => (open.value = false) };
    if (editing.value) form.put(route('admin.categories.update', editing.value.id), opts);
    else form.post(route('admin.categories.store'), opts);
};
const remove = (row: Row) => router.delete(route('admin.categories.destroy', row.id), { preserveScroll: true });
</script>

<template>
    <Head title="Kategori" />
    <div class="mb-6 flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="text-2xl font-semibold">Kategori</h1>
            <p class="mt-1 text-sm text-slate-500">
                Atur teknisi default agar tiket langsung sampai ke orang yang tepat. Tanpa teknisi default, tiket dibagi ke teknisi dengan beban paling sedikit.
            </p>
        </div>
        <button type="button" class="btn-primary" @click="openForm(null)"><Plus class="h-4 w-4" /> Tambah Kategori</button>
    </div>
    <Card flush>
        <div class="overflow-x-auto">
            <table class="table-base">
                <thead class="bg-slate-50/70">
                    <tr>
                        <th>Kategori</th>
                        <th>Teknisi default</th>
                        <th class="text-right">Tiket</th>
                        <th>Status</th>
                        <th />
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <tr v-for="c in categories" :key="c.id">
                        <td>
                            <p class="font-medium">{{ c.name }}</p>
                            <p class="text-xs text-slate-500">{{ c.description }}</p>
                        </td>
                        <td class="text-slate-600">{{ c.default_agent ?? 'Otomatis (beban terendah)' }}</td>
                        <td class="text-right tabular-nums">{{ c.tickets_count }}</td>
                        <td>
                            <span class="text-xs font-medium" :class="c.is_active ? 'text-emerald-600' : 'text-slate-400'">{{
                                c.is_active ? 'Aktif' : 'Nonaktif'
                            }}</span>
                        </td>
                        <td class="text-right whitespace-nowrap">
                            <button type="button" class="text-sm text-brand-700 hover:underline" @click="openForm(c)">Ubah</button>
                            <button v-if="!c.tickets_count" type="button" class="ml-3 text-sm text-red-600 hover:underline" @click="remove(c)">Hapus</button>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </Card>

    <Modal :show="open" :title="editing ? 'Ubah Kategori' : 'Tambah Kategori'" @close="open = false">
        <form class="space-y-4" @submit.prevent="submit">
            <FormField label="Nama" for="c-name" :error="form.errors.name"><input id="c-name" v-model="form.name" class="input" /></FormField>
            <FormField label="Deskripsi" for="c-desc" :error="form.errors.description"
                ><input id="c-desc" v-model="form.description" class="input"
            /></FormField>
            <FormField label="Teknisi default" for="c-agent" :error="form.errors.default_agent_id">
                <select id="c-agent" v-model="form.default_agent_id" class="input">
                    <option :value="null">Otomatis (beban terendah)</option>
                    <option v-for="a in agents" :key="a.id" :value="a.id">{{ a.name }}</option>
                </select>
            </FormField>
            <label class="flex items-center gap-2 text-sm"
                ><input v-model="form.is_active" type="checkbox" class="rounded border-slate-300" /> Aktif (bisa dipilih saat membuat tiket)</label
            >
            <div class="flex justify-end gap-2 border-t border-slate-100 pt-4">
                <button type="button" class="btn-secondary" @click="open = false">Batal</button>
                <button type="submit" class="btn-primary" :disabled="form.processing">Simpan</button>
            </div>
        </form>
    </Modal>
</template>
