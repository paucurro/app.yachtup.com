<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { ChevronRight, Plus, Sailboat } from '@lucide/vue';
import { computed } from 'vue';
import DataGrid from '@/components/app/DataGrid.vue';
import NativeSelect from '@/components/app/NativeSelect.vue';
import PageContainer from '@/components/app/PageContainer.vue';
import PageHeader from '@/components/app/PageHeader.vue';
import SearchInput from '@/components/app/SearchInput.vue';
import { Button } from '@/components/ui/button';
import { useFilters } from '@/composables/useFilters';
import { trans } from '@/lib/i18n';
import { create, index, show } from '@/routes/boats';
import type { Boat, GridColumn, Option, Paginated } from '@/types';

const props = defineProps<{
    boats: Paginated<Boat>;
    filters: { sort: string; search: string; port: string };
    ports: Option<number>[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Boats', href: index() }],
    },
});

const filters = useFilters({ ...props.filters }, { reset: ['boats'] });

const columns: GridColumn[] = [
    { key: 'name', label: 'Boat', sortable: true, class: 'min-w-48' },
    { key: 'registration', label: 'Registration' },
    { key: 'model', label: 'Model', sortable: true },
    { key: 'client', label: 'Client', sortable: true },
    { key: 'mooring', label: 'Mooring', sortable: true },
];

const portOptions = computed<Option<string>[]>(() => [
    { value: '', label: trans('All ports') },
    ...props.ports.map((port) => ({
        value: String(port.value),
        label: port.label,
    })),
]);

const mooring = (boat: Boat) =>
    [boat.port?.name, boat.pontoon, boat.berth].filter(Boolean).join(' · ');
</script>

<template>
    <Head :title="$t('Boats')" />

    <PageContainer width="full" fill>
        <PageHeader :title="$t('Boats')">
            <template #actions>
                <Button as-child>
                    <Link :href="create()">
                        <Plus />
                        {{ $t('New boat') }}
                    </Link>
                </Button>
            </template>
        </PageHeader>

        <div class="flex flex-col gap-3 sm:flex-row">
            <SearchInput
                v-model="filters.search"
                :placeholder="$t('Boat, model, registration or client…')"
            />
            <NativeSelect
                v-model="filters.port"
                :options="portOptions"
                :aria-label="$t('Port')"
                class="sm:w-72"
            />
        </div>

        <DataGrid
            v-model:sort="filters.sort"
            data="boats"
            :paginator="boats"
            :columns="columns"
            :empty-icon="Sailboat"
            :empty-title="
                filters.search || filters.port
                    ? $t('No results found.')
                    : $t('No boats yet.')
            "
        >
            <template #cell-name="{ row }">
                <Link
                    :href="show(row.id)"
                    class="font-medium after:absolute after:inset-0 hover:underline"
                >
                    {{ row.name }}
                </Link>
            </template>
            <template #cell-registration="{ row }">
                <span class="whitespace-nowrap text-muted-foreground">{{
                    row.registration
                }}</span>
            </template>
            <template #cell-client="{ row }">{{ row.client?.name }}</template>
            <template #cell-mooring="{ row }">{{ mooring(row) }}</template>

            <template #card="{ row }">
                <Link
                    :href="show(row.id)"
                    class="flex items-center gap-3 rounded-xl border bg-card p-4"
                >
                    <div class="min-w-0 flex-1">
                        <p class="truncate font-medium">{{ row.name }}</p>
                        <p class="truncate text-sm text-muted-foreground">
                            {{
                                [row.model, row.client?.name]
                                    .filter(Boolean)
                                    .join(' · ')
                            }}
                        </p>
                        <p class="truncate text-sm text-muted-foreground">
                            {{ mooring(row) }}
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
