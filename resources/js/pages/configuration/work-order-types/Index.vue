<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { ClipboardList, Pencil, Plus, Trash2 } from '@lucide/vue';
import WorkOrderTypeController from '@/actions/App/Http/Controllers/Catalog/WorkOrderTypeController';
import ConfirmAction from '@/components/app/ConfirmAction.vue';
import DataGrid from '@/components/app/DataGrid.vue';
import PageContainer from '@/components/app/PageContainer.vue';
import PageHeader from '@/components/app/PageHeader.vue';
import StatusBadge from '@/components/StatusBadge.vue';
import { Button } from '@/components/ui/button';
import { trans } from '@/lib/i18n';
import { index as configurationIndex } from '@/routes/configuration';
import { create, edit, index } from '@/routes/work-order-types';
import { useFilters } from '@/composables/useFilters';
import type { GridColumn, Paginated, WorkOrderType } from '@/types';

const props = defineProps<{
    workOrderTypes: Paginated<WorkOrderType>;
    filters: { sort: string };
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Configuration', href: configurationIndex() },
            { title: 'Job types', href: index() },
        ],
    },
});

const filters = useFilters({ ...props.filters }, { reset: ['workOrderTypes'] });

const columns: GridColumn[] = [
    { key: 'name', label: 'Name', sortable: true, class: 'min-w-56' },
    { key: 'mode', label: 'Report', sortable: true },
    { key: 'active', label: 'Status', sortable: true },
    { key: 'actions', label: 'Actions', align: 'right', class: 'w-28' },
];

const reportLabel = (type: WorkOrderType) =>
    type.mode === 'campos'
        ? trans(':count fields', { count: type.fields_schema.length })
        : type.mode_label;
</script>

<template>
    <Head :title="$t('Job types')" />

    <PageContainer width="full" fill>
        <PageHeader
            :title="$t('Job types')"
            :description="
                $t(
                    'Each type sets the colour in the calendar and the report form.',
                )
            "
        >
            <template #actions>
                <Button as-child>
                    <Link :href="create()">
                        <Plus />
                        {{ $t('New job type') }}
                    </Link>
                </Button>
            </template>
        </PageHeader>

        <DataGrid
            v-model:sort="filters.sort"
            data="workOrderTypes"
            :paginator="workOrderTypes"
            :columns="columns"
            :empty-icon="ClipboardList"
            :empty-title="$t('No job types yet.')"
            :row-class="(type) => (type.active ? undefined : 'opacity-70')"
        >
            <template #cell-name="{ row }">
                <Link
                    :href="edit(row.id)"
                    class="flex items-center gap-3 font-medium after:absolute after:inset-0 hover:underline"
                >
                    <span
                        class="size-3.5 shrink-0 rounded-full"
                        :style="{ backgroundColor: row.color }"
                        aria-hidden="true"
                    />
                    {{ row.name }}
                </Link>
            </template>
            <template #cell-mode="{ row }">
                <span class="text-muted-foreground">{{
                    reportLabel(row)
                }}</span>
            </template>
            <template #cell-active="{ row }">
                <StatusBadge
                    :label="row.active ? $t('Active') : $t('Inactive')"
                    :tone="row.active ? 'success' : 'neutral'"
                />
            </template>
            <template #cell-actions="{ row }">
                <div class="relative z-10 flex justify-end">
                    <Button variant="ghost" size="icon" as-child>
                        <Link :href="edit(row.id)" :aria-label="$t('Edit')">
                            <Pencil />
                        </Link>
                    </Button>
                    <ConfirmAction
                        :action="WorkOrderTypeController.destroy(row.id)"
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
                    :class="{ 'opacity-70': !row.active }"
                >
                    <span
                        class="size-4 shrink-0 rounded-full"
                        :style="{ backgroundColor: row.color }"
                        aria-hidden="true"
                    />
                    <div class="min-w-0 flex-1">
                        <p class="truncate font-medium">{{ row.name }}</p>
                        <p class="text-sm text-muted-foreground">
                            {{ reportLabel(row) }}
                        </p>
                    </div>
                    <StatusBadge
                        v-if="!row.active"
                        :label="$t('Inactive')"
                        tone="neutral"
                    />
                    <Button variant="ghost" size="icon" as-child>
                        <Link :href="edit(row.id)" :aria-label="$t('Edit')">
                            <Pencil />
                        </Link>
                    </Button>
                </div>
            </template>
        </DataGrid>
    </PageContainer>
</template>
