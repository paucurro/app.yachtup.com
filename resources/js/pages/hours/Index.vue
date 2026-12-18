<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { Clock, FileSpreadsheet } from '@lucide/vue';
import { computed } from 'vue';
import EmptyState from '@/components/app/EmptyState.vue';
import FormField from '@/components/app/FormField.vue';
import NativeSelect from '@/components/app/NativeSelect.vue';
import PageContainer from '@/components/app/PageContainer.vue';
import PageHeader from '@/components/app/PageHeader.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { useFilters } from '@/composables/useFilters';
import { formatDuration, trans } from '@/lib/i18n';
import { exportMethod, index } from '@/routes/hours';
import type { Option } from '@/types';

type HoursRow = {
    key: number;
    name: string;
    detail: string | null;
    minutes: Record<string, number>;
    total: number;
    days: number;
    reports: number;
};

const props = defineProps<{
    filters: { from: string; to: string; user: string; group: string };
    rows: HoursRow[];
    types: Option<string>[];
    technicians: Option<string>[];
}>();

defineOptions({
    layout: { breadcrumbs: [{ title: 'Hours report', href: index() }] },
});

const filters = useFilters({ ...props.filters });

const technicianOptions = computed<Option<string>[]>(() => [
    { value: '', label: trans('All technicians') },
    ...props.technicians,
]);

const groupOptions = computed<Option<string>[]>(() => [
    { value: 'technician', label: trans('By technician') },
    { value: 'job', label: trans('By job') },
]);

const totals = computed(() => {
    const minutes: Record<string, number> = {};

    for (const type of props.types) {
        minutes[type.value] = props.rows.reduce(
            (sum, row) => sum + (row.minutes[type.value] ?? 0),
            0,
        );
    }

    return {
        minutes,
        total: props.rows.reduce((sum, row) => sum + row.total, 0),
    };
});

const exportUrl = computed(
    () =>
        exportMethod({
            query: {
                from: filters.from,
                to: filters.to,
                user: filters.user || undefined,
                group: filters.group,
            },
        }).url,
);
</script>

<template>
    <Head :title="$t('Hours report')" />

    <PageContainer width="wide">
        <PageHeader
            :title="$t('Hours report')"
            :description="
                $t(
                    'Hours of the reports in the period. Slots still running are not counted.',
                )
            "
        >
            <template #actions>
                <Button as-child>
                    <a :href="exportUrl">
                        <FileSpreadsheet />
                        {{ $t('Download Excel') }}
                    </a>
                </Button>
            </template>
        </PageHeader>

        <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
            <FormField :label="$t('From')" for="hours-from">
                <Input id="hours-from" v-model="filters.from" type="date" />
            </FormField>
            <FormField :label="$t('To')" for="hours-to">
                <Input id="hours-to" v-model="filters.to" type="date" />
            </FormField>
            <FormField :label="$t('Technician')" for="hours-user">
                <NativeSelect
                    id="hours-user"
                    v-model="filters.user"
                    :options="technicianOptions"
                />
            </FormField>
            <FormField :label="$t('Group')" for="hours-group">
                <NativeSelect
                    id="hours-group"
                    v-model="filters.group"
                    :options="groupOptions"
                />
            </FormField>
        </div>

        <div v-if="rows.length" class="overflow-x-auto rounded-xl border">
            <table class="w-full text-sm">
                <thead class="bg-muted/50 text-left">
                    <tr>
                        <th class="px-3 py-2 font-medium">
                            {{
                                filters.group === 'job'
                                    ? $t('Job')
                                    : $t('Technician')
                            }}
                        </th>
                        <th
                            v-for="type in types"
                            :key="type.value"
                            class="px-3 py-2 text-right font-medium"
                        >
                            {{ type.label }}
                        </th>
                        <th class="px-3 py-2 text-right font-medium">
                            {{ $t('Total') }}
                        </th>
                        <th class="px-3 py-2 text-right font-medium">
                            {{ $t('Days') }}
                        </th>
                        <th class="px-3 py-2 text-right font-medium">
                            {{ $t('Reports') }}
                        </th>
                    </tr>
                </thead>
                <tbody class="divide-y">
                    <tr v-for="row in rows" :key="row.key">
                        <td class="px-3 py-2">
                            <span class="font-medium">{{ row.name }}</span>
                            <span
                                v-if="row.detail"
                                class="block text-xs text-muted-foreground"
                                >{{ row.detail }}</span
                            >
                        </td>
                        <td
                            v-for="type in types"
                            :key="type.value"
                            class="px-3 py-2 text-right whitespace-nowrap tabular-nums"
                        >
                            {{
                                row.minutes[type.value]
                                    ? formatDuration(row.minutes[type.value])
                                    : '—'
                            }}
                        </td>
                        <td
                            class="px-3 py-2 text-right font-semibold whitespace-nowrap tabular-nums"
                        >
                            {{ formatDuration(row.total) }}
                        </td>
                        <td class="px-3 py-2 text-right tabular-nums">
                            {{ row.days }}
                        </td>
                        <td class="px-3 py-2 text-right tabular-nums">
                            {{ row.reports }}
                        </td>
                    </tr>
                </tbody>
                <tfoot class="border-t-2 bg-muted/30 font-semibold">
                    <tr>
                        <td class="px-3 py-2">{{ $t('Total') }}</td>
                        <td
                            v-for="type in types"
                            :key="type.value"
                            class="px-3 py-2 text-right whitespace-nowrap tabular-nums"
                        >
                            {{ formatDuration(totals.minutes[type.value]) }}
                        </td>
                        <td
                            class="px-3 py-2 text-right whitespace-nowrap tabular-nums"
                        >
                            {{ formatDuration(totals.total) }}
                        </td>
                        <td colspan="2" />
                    </tr>
                </tfoot>
            </table>
        </div>
        <EmptyState
            v-else
            :icon="Clock"
            :title="$t('No hours in this period')"
            :description="$t('Try another period or technician.')"
        />
    </PageContainer>
</template>
