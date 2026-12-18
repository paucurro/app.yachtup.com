<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { ChevronRight, Contact, FileSpreadsheet, Plus } from '@lucide/vue';
import DataGrid from '@/components/app/DataGrid.vue';
import PageContainer from '@/components/app/PageContainer.vue';
import PageHeader from '@/components/app/PageHeader.vue';
import SearchInput from '@/components/app/SearchInput.vue';
import { Button } from '@/components/ui/button';
import { useFilters } from '@/composables/useFilters';
import { create, index, show } from '@/routes/clients';
import { create as createImport } from '@/routes/clients/import';
import type { Client, GridColumn, Paginated } from '@/types';

const props = defineProps<{
    clients: Paginated<Client>;
    filters: { sort: string; search: string };
}>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Clients', href: index() }],
    },
});

const filters = useFilters({ ...props.filters }, { reset: ['clients'] });

const columns: GridColumn[] = [
    { key: 'factusol_code', label: 'Code', sortable: true },
    { key: 'name', label: 'Name', sortable: true, class: 'min-w-64' },
    { key: 'tax_id', label: 'Tax ID', sortable: true },
    { key: 'phone', label: 'Phone' },
    { key: 'email', label: 'Email' },
    { key: 'city', label: 'City', sortable: true },
    {
        key: 'contacts_count',
        label: 'Contacts',
        sortable: true,
        descendingFirst: true,
        align: 'right',
    },
];
</script>

<template>
    <Head :title="$t('Clients')" />

    <PageContainer width="full" fill>
        <PageHeader :title="$t('Clients')">
            <template #actions>
                <Button variant="outline" as-child>
                    <Link :href="createImport()">
                        <FileSpreadsheet />
                        {{ $t('Import from Factusol') }}
                    </Link>
                </Button>
                <Button as-child>
                    <Link :href="create()">
                        <Plus />
                        {{ $t('New client') }}
                    </Link>
                </Button>
            </template>
        </PageHeader>

        <SearchInput
            v-model="filters.search"
            :placeholder="$t('Name, tax ID, phone, email…')"
        />

        <DataGrid
            v-model:sort="filters.sort"
            data="clients"
            :paginator="clients"
            :columns="columns"
            :empty-icon="Contact"
            :empty-title="
                filters.search ? $t('No results found.') : $t('No clients yet.')
            "
        >
            <template #cell-factusol_code="{ row }">
                <span class="font-mono text-xs text-muted-foreground">{{
                    row.factusol_code
                }}</span>
            </template>
            <template #cell-name="{ row }">
                <Link
                    :href="show(row.id)"
                    class="font-medium after:absolute after:inset-0 hover:underline"
                >
                    {{ row.name }}
                </Link>
            </template>
            <template #cell-phone="{ row }">
                <span class="whitespace-nowrap">{{ row.phone }}</span>
            </template>
            <template #cell-email="{ row }">
                <span class="block max-w-72 truncate">{{ row.email }}</span>
            </template>

            <template #card="{ row }">
                <Link
                    :href="show(row.id)"
                    class="flex items-center gap-3 rounded-xl border bg-card p-4"
                >
                    <div class="min-w-0 flex-1">
                        <p class="truncate font-medium">{{ row.name }}</p>
                        <p class="truncate text-sm text-muted-foreground">
                            {{
                                [row.city, row.phone]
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
