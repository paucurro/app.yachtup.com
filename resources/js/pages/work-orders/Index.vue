<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { ChevronRight, ClipboardList, Plus } from '@lucide/vue';
import { computed } from 'vue';
import DataGrid from '@/components/app/DataGrid.vue';
import NativeSelect from '@/components/app/NativeSelect.vue';
import PageContainer from '@/components/app/PageContainer.vue';
import PageHeader from '@/components/app/PageHeader.vue';
import SearchInput from '@/components/app/SearchInput.vue';
import StatusBadge from '@/components/StatusBadge.vue';
import { Button } from '@/components/ui/button';
import { useFilters } from '@/composables/useFilters';
import { formatDate, trans } from '@/lib/i18n';
import { create, index, show } from '@/routes/work-orders';
import type { GridColumn, Option, Paginated, WorkOrder } from '@/types';

const props = defineProps<{
    workOrders: Paginated<WorkOrder>;
    filters: { sort: string; search: string; status: string; type: string };
    statuses: Option<string>[];
    types: Option<number>[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Jobs', href: index() }],
    },
});

const filters = useFilters({ ...props.filters }, { reset: ['workOrders'] });

const columns: GridColumn[] = [
    { key: 'code', label: 'Code', sortable: true, descendingFirst: true },
    { key: 'title', label: 'Title', sortable: true, class: 'min-w-64' },
    { key: 'client', label: 'Client', sortable: true },
    { key: 'boat', label: 'Boat', sortable: true },
    { key: 'type', label: 'Type', sortable: true },
    { key: 'status', label: 'Status', sortable: true },
    {
        key: 'created_at',
        label: 'Created',
        sortable: true,
        descendingFirst: true,
        align: 'right',
    },
];

const statusOptions = computed<Option<string>[]>(() => [
    { value: '', label: trans('All statuses') },
    ...props.statuses,
]);

const typeOptions = computed<Option<string>[]>(() => [
    { value: '', label: trans('All types') },
    ...props.types.map((type) => ({
        value: String(type.value),
        label: type.label,
    })),
]);

const hasFilters = computed(
    () => !!(filters.search || filters.status || filters.type),
);
</script>

<template>
    <Head :title="$t('Jobs')" />

    <PageContainer width="full" fill>
        <PageHeader :title="$t('Jobs')">
            <template #actions>
                <Button as-child>
                    <Link :href="create()">
                        <Plus />
                        {{ $t('New job') }}
                    </Link>
                </Button>
            </template>
        </PageHeader>

        <div class="flex flex-col gap-3 lg:flex-row">
            <SearchInput
                v-model="filters.search"
                :placeholder="$t('Code, title, client or boat…')"
            />
            <NativeSelect
                v-model="filters.status"
                :options="statusOptions"
                :aria-label="$t('Status')"
                class="lg:w-56"
            />
            <NativeSelect
                v-model="filters.type"
                :options="typeOptions"
                :aria-label="$t('Job type')"
                class="lg:w-64"
            />
        </div>

        <DataGrid
            v-model:sort="filters.sort"
            data="workOrders"
            :paginator="workOrders"
            :columns="columns"
            :empty-icon="ClipboardList"
            :empty-title="
                hasFilters ? $t('No results found.') : $t('No jobs yet.')
            "
        >
            <template #cell-code="{ row }">
                <span class="font-mono text-xs whitespace-nowrap">{{
                    row.code
                }}</span>
            </template>
            <template #cell-title="{ row }">
                <Link
                    :href="show(row.id)"
                    class="font-medium after:absolute after:inset-0 hover:underline"
                >
                    {{ row.title }}
                </Link>
            </template>
            <template #cell-client="{ row }">{{ row.client?.name }}</template>
            <template #cell-boat="{ row }">
                {{ row.boat?.name }}
                <span
                    v-if="row.boat?.port"
                    class="block text-xs text-muted-foreground"
                    >{{ row.boat.port }}</span
                >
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
            <template #cell-status="{ row }">
                <StatusBadge
                    :label="row.status.label"
                    :tone="row.status.tone"
                />
            </template>
            <template #cell-created_at="{ row }">
                <span class="whitespace-nowrap text-muted-foreground">{{
                    formatDate(row.created_at)
                }}</span>
            </template>

            <template #card="{ row }">
                <Link
                    :href="show(row.id)"
                    class="flex items-center gap-3 rounded-xl border bg-card p-4"
                >
                    <div class="grid min-w-0 flex-1 gap-1">
                        <div class="flex items-center justify-between gap-2">
                            <span
                                class="font-mono text-xs text-muted-foreground"
                                >{{ row.code }}</span
                            >
                            <StatusBadge
                                :label="row.status.label"
                                :tone="row.status.tone"
                            />
                        </div>
                        <p class="truncate font-medium">{{ row.title }}</p>
                        <p class="truncate text-sm text-muted-foreground">
                            {{
                                [
                                    row.client?.name,
                                    row.boat?.name,
                                    row.boat?.port,
                                ]
                                    .filter(Boolean)
                                    .join(' · ')
                            }}
                        </p>
                    </div>
                    <ChevronRight
                        class="size-5 shrink-0 text-muted-foreground"
                        aria-hidden="true"
                    />
                </Link>
            </template>
        </DataGrid>
    </PageContainer>
</template>
