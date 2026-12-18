<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { AlertTriangle, Receipt } from '@lucide/vue';
import { computed, ref, watch } from 'vue';
import BillingDialog from '@/components/billing/BillingDialog.vue';
import DataGrid from '@/components/app/DataGrid.vue';
import PageContainer from '@/components/app/PageContainer.vue';
import PageHeader from '@/components/app/PageHeader.vue';
import SearchInput from '@/components/app/SearchInput.vue';
import { Button } from '@/components/ui/button';
import { useFilters } from '@/composables/useFilters';
import { formatDate, formatDay, formatDuration, formatMoney } from '@/lib/i18n';
import { cn } from '@/lib/utils';
import { index } from '@/routes/billing';
import { show } from '@/routes/work-orders';
import type { GridColumn, Paginated, WorkOrder } from '@/types';

type Tab = 'por_facturar' | 'por_cobrar' | 'cobrados';

const props = defineProps<{
    workOrders: Paginated<WorkOrder>;
    filters: { tab: Tab; sort: string; search: string };
    tabs: { value: Tab; label: string; count: number }[];
    pendingAmount: number;
}>();

defineOptions({
    layout: { breadcrumbs: [{ title: 'Billing', href: index() }] },
});

const filters = useFilters({ ...props.filters }, { reset: ['workOrders'] });

// Each tab has its own default order.
watch(
    () => filters.tab,
    () => (filters.sort = ''),
);

const columns = computed<GridColumn[]>(() => {
    const base: GridColumn[] = [
        { key: 'code', label: 'Code', sortable: true, descendingFirst: true },
        { key: 'title', label: 'Job', class: 'min-w-64' },
        { key: 'client', label: 'Client', sortable: true },
        {
            key: 'worked_minutes',
            label: 'Hours',
            sortable: true,
            descendingFirst: true,
            align: 'right',
        },
    ];

    if (filters.tab === 'por_facturar') {
        return [
            ...base,
            {
                key: 'finished_at',
                label: 'Finished',
                sortable: true,
                align: 'right',
            },
            { key: 'action', label: '', align: 'right' },
        ];
    }

    return [
        ...base,
        { key: 'invoice_number', label: 'Invoice', sortable: true },
        {
            key: 'invoiced_on',
            label: 'Invoice date',
            sortable: true,
            align: 'right',
        },
        {
            key: 'invoiced_amount',
            label: 'Amount',
            sortable: true,
            descendingFirst: true,
            align: 'right',
        },
        filters.tab === 'por_cobrar'
            ? { key: 'action', label: '', align: 'right' }
            : {
                  key: 'paid_on',
                  label: 'Payment date',
                  sortable: true,
                  descendingFirst: true,
                  align: 'right',
              },
    ];
});

const dialogOpen = ref(false);
const selected = ref<WorkOrder | null>(null);
const mode = computed(() =>
    filters.tab === 'por_facturar' ? 'invoice' : 'collect',
);

function openDialog(workOrder: WorkOrder) {
    selected.value = workOrder;
    dialogOpen.value = true;
}
</script>

<template>
    <Head :title="$t('Billing')" />

    <PageContainer width="full" fill>
        <PageHeader
            :title="$t('Billing')"
            :description="
                pendingAmount > 0
                    ? $t('Invoiced and not yet collected: :amount', {
                          amount: formatMoney(pendingAmount),
                      })
                    : undefined
            "
        />

        <div class="flex flex-col gap-3 lg:flex-row lg:items-center">
            <div
                class="inline-flex rounded-lg border bg-muted/40 p-1"
                role="tablist"
                :aria-label="$t('Billing')"
            >
                <button
                    v-for="tab in tabs"
                    :key="tab.value"
                    type="button"
                    role="tab"
                    :aria-selected="filters.tab === tab.value"
                    :class="
                        cn(
                            'inline-flex min-h-9 items-center gap-2 rounded-md px-3 text-sm font-medium pointer-coarse:min-h-11',
                            filters.tab === tab.value
                                ? 'bg-background shadow-sm'
                                : 'text-muted-foreground hover:text-foreground',
                        )
                    "
                    @click="filters.tab = tab.value"
                >
                    {{ tab.label }}
                    <span
                        class="rounded-full bg-muted px-1.5 text-xs tabular-nums"
                        >{{ tab.count }}</span
                    >
                </button>
            </div>
            <SearchInput
                v-model="filters.search"
                :placeholder="$t('Code, title, client, boat or invoice…')"
            />
        </div>

        <DataGrid
            v-model:sort="filters.sort"
            data="workOrders"
            :paginator="workOrders"
            :columns="columns"
            :empty-icon="Receipt"
            :empty-title="$t('Nothing here.')"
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
                <span class="block text-xs text-muted-foreground">
                    {{ row.boat?.name }}
                </span>
            </template>
            <template #cell-client="{ row }">{{ row.client?.name }}</template>
            <template #cell-worked_minutes="{ row }">
                <span class="whitespace-nowrap tabular-nums">
                    {{ formatDuration(row.worked_minutes ?? 0) }}
                </span>
                <span
                    v-if="row.unsigned_reports_count"
                    class="mt-0.5 flex items-center justify-end gap-1 text-xs whitespace-nowrap text-warning-foreground"
                >
                    <AlertTriangle class="size-3.5" aria-hidden="true" />
                    {{
                        $t(':count unsigned of :total', {
                            count: row.unsigned_reports_count,
                            total: row.reports_count ?? 0,
                        })
                    }}
                </span>
            </template>
            <template #cell-finished_at="{ row }">
                <span class="whitespace-nowrap text-muted-foreground">{{
                    row.finished_at ? formatDate(row.finished_at) : '—'
                }}</span>
            </template>
            <template #cell-invoice_number="{ row }">
                <span class="font-mono text-xs">{{ row.invoice_number }}</span>
            </template>
            <template #cell-invoiced_on="{ row }">
                <span class="whitespace-nowrap">{{
                    row.invoiced_on ? formatDay(row.invoiced_on) : '—'
                }}</span>
            </template>
            <template #cell-invoiced_amount="{ row }">
                <span class="whitespace-nowrap tabular-nums">{{
                    row.invoiced_amount === null
                        ? '—'
                        : formatMoney(row.invoiced_amount)
                }}</span>
            </template>
            <template #cell-paid_on="{ row }">
                <span class="whitespace-nowrap">{{
                    row.paid_on ? formatDay(row.paid_on) : '—'
                }}</span>
            </template>
            <template #cell-action="{ row }">
                <Button
                    size="sm"
                    variant="outline"
                    class="relative z-10"
                    @click="openDialog(row)"
                >
                    {{
                        filters.tab === 'por_facturar'
                            ? $t('Record invoice')
                            : $t('Mark as paid')
                    }}
                </Button>
            </template>

            <template #card="{ row }">
                <div class="grid gap-2 rounded-xl border bg-card p-4">
                    <div class="flex items-center justify-between gap-2">
                        <span class="font-mono text-xs text-muted-foreground">{{
                            row.code
                        }}</span>
                        <span class="text-sm tabular-nums">{{
                            formatDuration(row.worked_minutes ?? 0)
                        }}</span>
                    </div>
                    <Link :href="show(row.id)" class="font-medium">{{
                        row.title
                    }}</Link>
                    <p class="text-sm text-muted-foreground">
                        {{
                            [row.client?.name, row.invoice_number]
                                .filter(Boolean)
                                .join(' · ')
                        }}
                        <template v-if="row.invoiced_amount !== null">
                            · {{ formatMoney(row.invoiced_amount) }}</template
                        >
                    </p>
                    <Button
                        v-if="filters.tab !== 'cobrados'"
                        variant="outline"
                        @click="openDialog(row)"
                    >
                        {{
                            filters.tab === 'por_facturar'
                                ? $t('Record invoice')
                                : $t('Mark as paid')
                        }}
                    </Button>
                </div>
            </template>
        </DataGrid>

        <BillingDialog
            v-model:open="dialogOpen"
            :work-order="selected"
            :mode="mode"
        />
    </PageContainer>
</template>
