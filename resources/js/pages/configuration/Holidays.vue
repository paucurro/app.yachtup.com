<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { CalendarHeart, Pencil, Plus, Trash2 } from '@lucide/vue';
import { ref } from 'vue';
import HolidayController from '@/actions/App/Http/Controllers/Catalog/HolidayController';
import ConfirmAction from '@/components/app/ConfirmAction.vue';
import DataGrid from '@/components/app/DataGrid.vue';
import NativeSelect from '@/components/app/NativeSelect.vue';
import PageContainer from '@/components/app/PageContainer.vue';
import PageHeader from '@/components/app/PageHeader.vue';
import StatusBadge from '@/components/StatusBadge.vue';
import { Button } from '@/components/ui/button';
import { useFilters } from '@/composables/useFilters';
import { formatDay } from '@/lib/i18n';
import { index as configurationIndex } from '@/routes/configuration';
import { index } from '@/routes/holidays';
import type { GridColumn, Holiday, Option, Paginated } from '@/types';
import HolidayFormDialog from './HolidayFormDialog.vue';

const props = defineProps<{
    holidays: Paginated<Holiday>;
    filters: { sort: string; year: string };
    years: Option<string>[];
    scopes: Option<string>[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Configuration', href: configurationIndex() },
            { title: 'Holidays', href: index() },
        ],
    },
});

const filters = useFilters({ ...props.filters }, { reset: ['holidays'] });

const columns: GridColumn[] = [
    { key: 'date', label: 'Date', sortable: true, class: 'w-48' },
    { key: 'name', label: 'Name', sortable: true, class: 'min-w-56' },
    { key: 'scope', label: 'Scope', sortable: true },
    { key: 'actions', label: 'Actions', align: 'right', class: 'w-28' },
];

const scopeTone = (holiday: Holiday) =>
    holiday.scope === 'local' ? 'neutral' : 'info';

const dialogOpen = ref(false);
const editing = ref<Holiday | null>(null);
const dialogKey = ref(0);

function openForm(holiday: Holiday | null) {
    editing.value = holiday;
    dialogKey.value++;
    dialogOpen.value = true;
}
</script>

<template>
    <Head :title="$t('Holidays')" />

    <PageContainer width="full" fill>
        <PageHeader
            :title="$t('Holidays')"
            :description="
                $t(
                    'Shown on the calendar. Planning on a holiday gives a warning.',
                )
            "
        >
            <template #actions>
                <NativeSelect
                    v-model="filters.year"
                    :options="years"
                    :aria-label="$t('Year')"
                    class="w-28"
                />
                <Button @click="openForm(null)">
                    <Plus />
                    {{ $t('New holiday') }}
                </Button>
            </template>
        </PageHeader>

        <DataGrid
            v-model:sort="filters.sort"
            data="holidays"
            :paginator="holidays"
            :columns="columns"
            :empty-icon="CalendarHeart"
            :empty-title="$t('No holidays this year.')"
        >
            <template #cell-date="{ row }">
                <span
                    class="inline-block whitespace-nowrap first-letter:uppercase"
                    >{{ formatDay(row.date) }}</span
                >
            </template>
            <template #cell-name="{ row }">
                <span class="font-medium">{{ row.name }}</span>
                <span
                    v-if="row.locality"
                    class="block text-xs text-muted-foreground"
                    >{{ row.locality }}</span
                >
            </template>
            <template #cell-scope="{ row }">
                <StatusBadge :label="row.scope_label" :tone="scopeTone(row)" />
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
                        :action="HolidayController.destroy(row.id)"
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
                    <div class="grid min-w-0 flex-1 gap-0.5">
                        <p
                            class="text-sm text-muted-foreground first-letter:uppercase"
                        >
                            {{ formatDay(row.date) }}
                        </p>
                        <p class="truncate font-medium">
                            {{ row.name }}
                            <span
                                v-if="row.locality"
                                class="font-normal text-muted-foreground"
                                >· {{ row.locality }}</span
                            >
                        </p>
                    </div>
                    <StatusBadge
                        :label="row.scope_label"
                        :tone="scopeTone(row)"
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

    <HolidayFormDialog
        :key="dialogKey"
        v-model:open="dialogOpen"
        :holiday="editing"
        :scopes="scopes"
        :year="filters.year"
    />
</template>
