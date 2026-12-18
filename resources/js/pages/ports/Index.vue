<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { Anchor, Pencil, Plus, Trash2 } from '@lucide/vue';
import { ref } from 'vue';
import PortController from '@/actions/App/Http/Controllers/Catalog/PortController';
import ConfirmAction from '@/components/app/ConfirmAction.vue';
import DataGrid from '@/components/app/DataGrid.vue';
import PageContainer from '@/components/app/PageContainer.vue';
import PageHeader from '@/components/app/PageHeader.vue';
import SearchInput from '@/components/app/SearchInput.vue';
import { Button } from '@/components/ui/button';
import { useFilters } from '@/composables/useFilters';
import { index } from '@/routes/ports';
import type { GridColumn, Paginated, Port } from '@/types';
import PortFormDialog from './PortFormDialog.vue';

const props = defineProps<{
    ports: Paginated<Port>;
    filters: { sort: string; search: string };
}>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Ports', href: index() }],
    },
});

const filters = useFilters({ ...props.filters }, { reset: ['ports'] });

const columns: GridColumn[] = [
    { key: 'name', label: 'Name', sortable: true, class: 'min-w-56' },
    { key: 'locality', label: 'Locality', sortable: true },
    { key: 'notes', label: 'Notes', sortable: true },
    {
        key: 'boats_count',
        label: 'Boats',
        sortable: true,
        descendingFirst: true,
        align: 'right',
    },
    { key: 'actions', label: 'Actions', align: 'right', class: 'w-28' },
];

const dialogOpen = ref(false);
const editing = ref<Port | null>(null);
const dialogKey = ref(0);

function openForm(port: Port | null) {
    editing.value = port;
    dialogKey.value++;
    dialogOpen.value = true;
}
</script>

<template>
    <Head :title="$t('Ports')" />

    <PageContainer width="full" fill>
        <PageHeader
            :title="$t('Ports')"
            :description="$t('Ports and marinas where the boats are moored.')"
        >
            <template #actions>
                <Button @click="openForm(null)">
                    <Plus />
                    {{ $t('New port') }}
                </Button>
            </template>
        </PageHeader>

        <SearchInput v-model="filters.search" />

        <DataGrid
            v-model:sort="filters.sort"
            data="ports"
            :paginator="ports"
            :columns="columns"
            :empty-icon="Anchor"
            :empty-title="
                filters.search ? $t('No results found.') : $t('No ports yet.')
            "
        >
            <template #cell-name="{ row }">
                <span class="font-medium">{{ row.name }}</span>
            </template>
            <template #cell-notes="{ row }">
                <span class="text-muted-foreground">{{ row.notes }}</span>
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
                        :action="PortController.destroy(row.id)"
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
                    class="flex items-center gap-3 rounded-xl border bg-card p-4"
                >
                    <div class="min-w-0 flex-1">
                        <p class="truncate font-medium">{{ row.name }}</p>
                        <p class="text-sm text-muted-foreground">
                            {{
                                [row.locality, row.notes]
                                    .filter(Boolean)
                                    .join(' · ')
                            }}
                        </p>
                    </div>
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

    <PortFormDialog
        :key="dialogKey"
        v-model:open="dialogOpen"
        :port="editing"
    />
</template>
