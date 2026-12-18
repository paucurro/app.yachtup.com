<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { CalendarOff, Pencil, Plus, Trash2 } from '@lucide/vue';
import { ref } from 'vue';
import AbsenceTypeController from '@/actions/App/Http/Controllers/Catalog/AbsenceTypeController';
import ConfirmAction from '@/components/app/ConfirmAction.vue';
import DataGrid from '@/components/app/DataGrid.vue';
import PageContainer from '@/components/app/PageContainer.vue';
import PageHeader from '@/components/app/PageHeader.vue';
import StatusBadge from '@/components/StatusBadge.vue';
import { Button } from '@/components/ui/button';
import { index } from '@/routes/absence-types';
import { index as configurationIndex } from '@/routes/configuration';
import { useFilters } from '@/composables/useFilters';
import type { AbsenceType, GridColumn, Paginated } from '@/types';
import AbsenceTypeFormDialog from './AbsenceTypeFormDialog.vue';

const props = defineProps<{
    absenceTypes: Paginated<AbsenceType>;
    filters: { sort: string };
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Configuration', href: configurationIndex() },
            { title: 'Absence types', href: index() },
        ],
    },
});

const filters = useFilters({ ...props.filters }, { reset: ['absenceTypes'] });

const columns: GridColumn[] = [
    { key: 'name', label: 'Name', sortable: true, class: 'min-w-56' },
    { key: 'blocks_assignment', label: 'Planning', sortable: true },
    { key: 'actions', label: 'Actions', align: 'right', class: 'w-28' },
];

const dialogOpen = ref(false);
const editing = ref<AbsenceType | null>(null);
const dialogKey = ref(0);

function openForm(absenceType: AbsenceType | null) {
    editing.value = absenceType;
    dialogKey.value++;
    dialogOpen.value = true;
}
</script>

<template>
    <Head :title="$t('Absence types')" />

    <PageContainer width="full" fill>
        <PageHeader
            :title="$t('Absence types')"
            :description="
                $t('Holidays, sick leave… and whether they block planning.')
            "
        >
            <template #actions>
                <Button @click="openForm(null)">
                    <Plus />
                    {{ $t('New absence type') }}
                </Button>
            </template>
        </PageHeader>

        <DataGrid
            v-model:sort="filters.sort"
            data="absenceTypes"
            :paginator="absenceTypes"
            :columns="columns"
            :empty-icon="CalendarOff"
            :empty-title="$t('No absence types yet.')"
        >
            <template #cell-name="{ row }">
                <span class="flex items-center gap-3 font-medium">
                    <span
                        class="size-3.5 shrink-0 rounded-full"
                        :style="{ backgroundColor: row.color }"
                        aria-hidden="true"
                    />
                    {{ row.name }}
                </span>
            </template>
            <template #cell-blocks_assignment="{ row }">
                <StatusBadge
                    :label="
                        row.blocks_assignment
                            ? $t('Blocks planning')
                            : $t('Warning only')
                    "
                    :tone="row.blocks_assignment ? 'danger' : 'warning'"
                />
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
                        :action="AbsenceTypeController.destroy(row.id)"
                        :title="$t('Delete :name?', { name: row.name })"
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
                <div
                    class="flex flex-wrap items-center gap-3 rounded-xl border bg-card p-4"
                >
                    <span
                        class="size-4 shrink-0 rounded-full"
                        :style="{ backgroundColor: row.color }"
                        aria-hidden="true"
                    />
                    <p class="min-w-0 flex-1 truncate font-medium">
                        {{ row.name }}
                    </p>
                    <StatusBadge
                        :label="
                            row.blocks_assignment
                                ? $t('Blocks planning')
                                : $t('Warning only')
                        "
                        :tone="row.blocks_assignment ? 'danger' : 'warning'"
                    />
                    <Button
                        variant="ghost"
                        size="icon"
                        :aria-label="$t('Edit')"
                        @click="openForm(row)"
                    >
                        <Pencil />
                    </Button>
                </div>
            </template>
        </DataGrid>
    </PageContainer>

    <AbsenceTypeFormDialog
        :key="dialogKey"
        v-model:open="dialogOpen"
        :absence-type="editing"
    />
</template>
