<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { CalendarOff, Pencil, Plus, Trash2 } from '@lucide/vue';
import { computed, ref } from 'vue';
import AbsenceController from '@/actions/App/Http/Controllers/Office/AbsenceController';
import ConfirmAction from '@/components/app/ConfirmAction.vue';
import DataGrid from '@/components/app/DataGrid.vue';
import NativeSelect from '@/components/app/NativeSelect.vue';
import PageContainer from '@/components/app/PageContainer.vue';
import PageHeader from '@/components/app/PageHeader.vue';
import StatusBadge from '@/components/StatusBadge.vue';
import { Button } from '@/components/ui/button';
import { useFilters } from '@/composables/useFilters';
import { formatDayRange, trans } from '@/lib/i18n';
import { index, show } from '@/routes/absences';
import type {
    Absence,
    AbsenceTypeOption,
    GridColumn,
    Option,
    Paginated,
    TechnicianOption,
} from '@/types';
import AbsenceFormDialog from './AbsenceFormDialog.vue';

const props = defineProps<{
    absences: Paginated<Absence>;
    filters: { sort: string; period: string; user: string; type: string };
    technicians: TechnicianOption[];
    types: AbsenceTypeOption[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Absences', href: index() }],
    },
});

const filters = useFilters({ ...props.filters }, { reset: ['absences'] });

const columns: GridColumn[] = [
    { key: 'user', label: 'Technician', sortable: true, class: 'min-w-48' },
    { key: 'type', label: 'Type', sortable: true },
    { key: 'starts_on', label: 'Dates', sortable: true },
    { key: 'days', label: 'Days', align: 'right' },
    { key: 'affected', label: 'Planned jobs' },
    { key: 'notes', label: 'Notes', class: 'min-w-48' },
    { key: 'actions', label: 'Actions', align: 'right', class: 'w-28' },
];

const periodOptions = computed<Option<string>[]>(() => [
    { value: 'upcoming', label: trans('Current and upcoming') },
    { value: 'past', label: trans('Past') },
    { value: 'all', label: trans('All') },
]);

const technicianOptions = computed<Option<string>[]>(() => [
    { value: '', label: trans('All technicians') },
    ...props.technicians.map((technician) => ({
        value: String(technician.value),
        label: technician.label,
    })),
]);

const typeOptions = computed<Option<string>[]>(() => [
    { value: '', label: trans('All types') },
    ...props.types.map((type) => ({
        value: String(type.value),
        label: type.label,
    })),
]);

function daysLabel(absence: Absence): string {
    return absence.half_day
        ? trans('Half day')
        : trans(':count days', { count: absence.days });
}

const dialogOpen = ref(false);
const editing = ref<Absence | null>(null);
const dialogKey = ref(0);

function openForm(absence: Absence | null) {
    editing.value = absence;
    dialogKey.value++;
    dialogOpen.value = true;
}
</script>

<template>
    <Head :title="$t('Absences')" />

    <PageContainer width="full" fill>
        <PageHeader
            :title="$t('Absences')"
            :description="$t('Holidays, sick leave and other days off.')"
        >
            <template #actions>
                <Button @click="openForm(null)">
                    <Plus />
                    {{ $t('New absence') }}
                </Button>
            </template>
        </PageHeader>

        <div class="flex flex-col gap-3 lg:flex-row">
            <NativeSelect
                v-model="filters.period"
                :options="periodOptions"
                :aria-label="$t('Period')"
                class="lg:w-56"
            />
            <NativeSelect
                v-model="filters.user"
                :options="technicianOptions"
                :aria-label="$t('Technician')"
                class="lg:w-64"
            />
            <NativeSelect
                v-model="filters.type"
                :options="typeOptions"
                :aria-label="$t('Absence type')"
                class="lg:w-56"
            />
        </div>

        <DataGrid
            v-model:sort="filters.sort"
            data="absences"
            :paginator="absences"
            :columns="columns"
            :empty-icon="CalendarOff"
            :empty-title="$t('No absences.')"
        >
            <template #cell-user="{ row }">
                <span class="flex items-center gap-2 font-medium">
                    <span
                        class="size-2.5 shrink-0 rounded-full"
                        :style="{ backgroundColor: row.user?.color ?? '' }"
                        aria-hidden="true"
                    />
                    {{ row.user?.name }}
                </span>
            </template>
            <template #cell-type="{ row }">
                <span
                    v-if="row.type"
                    class="inline-flex items-center gap-2 whitespace-nowrap"
                >
                    <span
                        class="size-2.5 shrink-0 rounded-full"
                        :style="{ backgroundColor: row.type.color }"
                        aria-hidden="true"
                    />
                    {{ row.type.name }}
                </span>
            </template>
            <template #cell-starts_on="{ row }">
                <span class="whitespace-nowrap">{{
                    formatDayRange(row.starts_on, row.ends_on)
                }}</span>
            </template>
            <template #cell-days="{ row }">
                <span class="whitespace-nowrap">{{ daysLabel(row) }}</span>
            </template>
            <template #cell-affected="{ row }">
                <Link
                    v-if="row.affected_count"
                    :href="show(row.id)"
                    class="relative z-10 inline-flex"
                >
                    <StatusBadge
                        :label="
                            $t(':count planned jobs', {
                                count: row.affected_count,
                            })
                        "
                        tone="warning"
                    />
                </Link>
            </template>
            <template #cell-notes="{ row }">
                <span class="line-clamp-2 text-muted-foreground">{{
                    row.notes
                }}</span>
            </template>
            <template #cell-actions="{ row }">
                <div class="flex justify-end">
                    <Button
                        variant="ghost"
                        size="icon"
                        :aria-label="$t('Edit')"
                        @click="openForm(row)"
                    >
                        <Pencil />
                    </Button>
                    <ConfirmAction
                        :action="AbsenceController.destroy(row.id)"
                        :title="$t('Delete this absence?')"
                        :description="$t('This action cannot be undone.')"
                    >
                        <Button
                            variant="ghost"
                            size="icon"
                            :aria-label="$t('Delete')"
                        >
                            <Trash2 class="text-destructive" />
                        </Button>
                    </ConfirmAction>
                </div>
            </template>

            <template #card="{ row }">
                <div class="grid gap-2 rounded-xl border bg-card p-4">
                    <div class="flex items-center justify-between gap-2">
                        <span class="flex items-center gap-2 font-medium">
                            <span
                                class="size-2.5 shrink-0 rounded-full"
                                :style="{
                                    backgroundColor: row.user?.color ?? '',
                                }"
                                aria-hidden="true"
                            />
                            {{ row.user?.name }}
                        </span>
                        <Button
                            variant="ghost"
                            size="icon"
                            :aria-label="$t('Edit')"
                            @click="openForm(row)"
                        >
                            <Pencil />
                        </Button>
                    </div>
                    <div class="flex flex-wrap items-center gap-2 text-sm">
                        <StatusBadge
                            v-if="row.type"
                            :label="row.type.name"
                            :tone="
                                row.type.blocks_assignment
                                    ? 'danger'
                                    : 'warning'
                            "
                        />
                        <span>{{
                            formatDayRange(row.starts_on, row.ends_on)
                        }}</span>
                        <span class="text-muted-foreground"
                            >· {{ daysLabel(row) }}</span
                        >
                    </div>
                    <Link
                        v-if="row.affected_count"
                        :href="show(row.id)"
                        class="inline-flex min-h-11 items-center"
                    >
                        <StatusBadge
                            :label="
                                $t(':count planned jobs', {
                                    count: row.affected_count,
                                })
                            "
                            tone="warning"
                        />
                    </Link>
                </div>
            </template>
        </DataGrid>
    </PageContainer>

    <AbsenceFormDialog
        :key="dialogKey"
        v-model:open="dialogOpen"
        :absence="editing"
        :technicians="technicians"
        :types="types"
    />
</template>
