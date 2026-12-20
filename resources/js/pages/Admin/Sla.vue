<script setup lang="ts">
import Card from '@/components/Card.vue';
import { formatMinutes } from '@/lib/format';
import { Head, useForm } from '@inertiajs/vue3';
import { route } from 'ziggy-js';

const props = defineProps<{
    policies: { priority: string; label: string; response_minutes: number; resolution_minutes: number }[];
    businessHours: { start: string; end: string; minutes_per_day: number };
}>();

const form = useForm({
    policies: props.policies.map((p) => ({ priority: p.priority, response_minutes: p.response_minutes, resolution_minutes: p.resolution_minutes })),
});
const label = (i: number) => props.policies[i].label;
// Konversi menit jam kerja ke "hari kerja" agar mudah dipahami
const workDays = (m: number) => (m / props.businessHours.minutes_per_day).toFixed(1).replace('.0', '');
</script>

<template>
    <Head title="Kebijakan SLA" />
    <h1 class="text-2xl font-semibold">Kebijakan SLA</h1>
    <p class="mt-1 mb-6 max-w-2xl text-sm text-slate-500">
        Target dalam <strong>menit jam kerja</strong> ({{ businessHours.start }}–{{ businessHours.end }} WIB, Senin–Jumat =
        {{ formatMinutes(businessHours.minutes_per_day) }} per hari). Perubahan berlaku untuk tiket baru dan tiket yang prioritasnya diubah.
    </p>
    <Card class="max-w-3xl" flush>
        <form @submit.prevent="form.put(route('admin.sla.update'), { preserveScroll: true })">
            <div class="overflow-x-auto">
                <table class="table-base">
                    <thead class="bg-slate-50/70">
                        <tr>
                            <th>Prioritas</th>
                            <th>Respons pertama (menit)</th>
                            <th>Penyelesaian (menit)</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <tr v-for="(p, i) in form.policies" :key="p.priority">
                            <td class="font-medium">{{ label(i) }}</td>
                            <td>
                                <input v-model.number="p.response_minutes" type="number" min="5" class="input w-32" :aria-label="`Respons ${label(i)}`" />
                                <p class="mt-1 text-xs text-slate-500">{{ formatMinutes(p.response_minutes) }}</p>
                                <p v-if="form.errors[`policies.${i}.response_minutes`]" class="text-xs text-red-600">
                                    {{ form.errors[`policies.${i}.response_minutes`] }}
                                </p>
                            </td>
                            <td>
                                <input
                                    v-model.number="p.resolution_minutes"
                                    type="number"
                                    min="15"
                                    class="input w-32"
                                    :aria-label="`Penyelesaian ${label(i)}`"
                                />
                                <p class="mt-1 text-xs text-slate-500">
                                    {{ formatMinutes(p.resolution_minutes) }} ≈ {{ workDays(p.resolution_minutes) }} hari kerja
                                </p>
                                <p v-if="form.errors[`policies.${i}.resolution_minutes`]" class="text-xs text-red-600">
                                    {{ form.errors[`policies.${i}.resolution_minutes`] }}
                                </p>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <div class="flex justify-end border-t border-slate-100 p-4">
                <button type="submit" class="btn-primary" :disabled="form.processing">Simpan kebijakan</button>
            </div>
        </form>
    </Card>
</template>
