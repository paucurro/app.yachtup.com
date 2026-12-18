<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { ChevronRight, ClipboardList, Plus } from '@lucide/vue';
import { computed } from 'vue';
import EmptyState from '@/components/app/EmptyState.vue';
import NativeSelect from '@/components/app/NativeSelect.vue';
import PageContainer from '@/components/app/PageContainer.vue';
import PageHeader from '@/components/app/PageHeader.vue';
import ResourcePagination from '@/components/app/ResourcePagination.vue';
import SearchInput from '@/components/app/SearchInput.vue';
import StatusBadge from '@/components/StatusBadge.vue';
import { Button } from '@/components/ui/button';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import { useFilters } from '@/composables/useFilters';
import { formatDate, trans } from '@/lib/i18n';
import { create, index, show } from '@/routes/work-orders';
import type { Option, Paginated, WorkOrder } from '@/types';

const props = defineProps<{
    workOrders: Paginated<WorkOrder>;
    filters: { search: string; status: string; type: string };
    statuses: Option<string>[];
    types: Option<number>[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Jobs', href: index() }],
    },
});

const filters = useFilters({ ...props.filters });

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

const boatLine = (workOrder: WorkOrder) =>
    [workOrder.boat?.name, workOrder.boat?.port].filter(Boolean).join(' · ');
</script>

<template>
    <Head :title="$t('Jobs')" />

    <PageContainer>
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

        <EmptyState
            v-if="workOrders.data.length === 0"
            :icon="ClipboardList"
            :title="
                filters.search || filters.status || filters.type
                    ? $t('No results found.')
                    : $t('No jobs yet.')
            "
        />

        <template v-else>
            <div class="hidden rounded-xl border md:block">
                <Table>
                    <TableHeader>
                        <TableRow>
                            <TableHead>{{ $t('Job') }}</TableHead>
                            <TableHead>{{ $t('Client') }}</TableHead>
                            <TableHead>{{ $t('Boat') }}</TableHead>
                            <TableHead>{{ $t('Type') }}</TableHead>
                            <TableHead>{{ $t('Status') }}</TableHead>
                            <TableHead class="text-right">{{
                                $t('Created')
                            }}</TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        <TableRow
                            v-for="workOrder in workOrders.data"
                            :key="workOrder.id"
                            class="relative"
                        >
                            <TableCell class="max-w-80">
                                <Link
                                    :href="show(workOrder.id)"
                                    class="block truncate font-medium after:absolute after:inset-0 hover:underline"
                                >
                                    {{ workOrder.title }}
                                </Link>
                                <span
                                    class="block font-mono text-xs text-muted-foreground"
                                    >{{ workOrder.code }}</span
                                >
                            </TableCell>
                            <TableCell>{{ workOrder.client?.name }}</TableCell>
                            <TableCell>{{ boatLine(workOrder) }}</TableCell>
                            <TableCell>
                                <span
                                    v-if="workOrder.type"
                                    class="inline-flex items-center gap-2"
                                >
                                    <span
                                        class="size-2.5 shrink-0 rounded-full"
                                        :style="{
                                            backgroundColor:
                                                workOrder.type.color,
                                        }"
                                        aria-hidden="true"
                                    />
                                    {{ workOrder.type.name }}
                                </span>
                            </TableCell>
                            <TableCell>
                                <StatusBadge
                                    :label="workOrder.status.label"
                                    :tone="workOrder.status.tone"
                                />
                            </TableCell>
                            <TableCell
                                class="text-right whitespace-nowrap text-muted-foreground"
                            >
                                {{ formatDate(workOrder.created_at) }}
                            </TableCell>
                        </TableRow>
                    </TableBody>
                </Table>
            </div>

            <ul class="grid gap-3 md:hidden">
                <li v-for="workOrder in workOrders.data" :key="workOrder.id">
                    <Link
                        :href="show(workOrder.id)"
                        class="flex items-center gap-3 rounded-xl border bg-card p-4"
                    >
                        <div class="grid min-w-0 flex-1 gap-1">
                            <div
                                class="flex items-center justify-between gap-2"
                            >
                                <span
                                    class="font-mono text-xs text-muted-foreground"
                                    >{{ workOrder.code }}</span
                                >
                                <StatusBadge
                                    :label="workOrder.status.label"
                                    :tone="workOrder.status.tone"
                                />
                            </div>
                            <p class="truncate font-medium">
                                {{ workOrder.title }}
                            </p>
                            <p class="truncate text-sm text-muted-foreground">
                                {{ workOrder.client?.name }} ·
                                {{ boatLine(workOrder) }}
                            </p>
                        </div>
                        <ChevronRight
                            class="size-5 shrink-0 text-muted-foreground"
                            aria-hidden="true"
                        />
                    </Link>
                </li>
            </ul>

            <ResourcePagination :paginator="workOrders" />
        </template>
    </PageContainer>
</template>
