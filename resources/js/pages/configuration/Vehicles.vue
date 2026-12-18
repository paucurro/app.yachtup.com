<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { Pencil, Plus, Trash2, Truck } from '@lucide/vue';
import { ref } from 'vue';
import VehicleController from '@/actions/App/Http/Controllers/Catalog/VehicleController';
import ConfirmAction from '@/components/app/ConfirmAction.vue';
import DataGrid from '@/components/app/DataGrid.vue';
import PageContainer from '@/components/app/PageContainer.vue';
import PageHeader from '@/components/app/PageHeader.vue';
import { Button } from '@/components/ui/button';
import { index as configurationIndex } from '@/routes/configuration';
import { index } from '@/routes/vehicles';
import { useFilters } from '@/composables/useFilters';
import type { GridColumn, Option, Paginated, Vehicle } from '@/types';
import VehicleFormDialog from './VehicleFormDialog.vue';

const props = defineProps<{
    vehicles: Paginated<Vehicle>;
    filters: { sort: string };
    types: Option<string>[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Configuration', href: configurationIndex() },
            { title: 'Vehicles', href: index() },
        ],
    },
});

const filters = useFilters({ ...props.filters }, { reset: ['vehicles'] });

const columns: GridColumn[] = [
    { key: 'name', label: 'Name', sortable: true, class: 'min-w-56' },
    { key: 'plate', label: 'Plate', sortable: true },
    { key: 'type', label: 'Type', sortable: true },
    { key: 'actions', label: 'Actions', align: 'right', class: 'w-28' },
];

const dialogOpen = ref(false);
const editing = ref<Vehicle | null>(null);
const dialogKey = ref(0);

function openForm(vehicle: Vehicle | null) {
    editing.value = vehicle;
    dialogKey.value++;
    dialogOpen.value = true;
}
</script>

<template>
    <Head :title="$t('Vehicles')" />

    <PageContainer width="full" fill>
        <PageHeader
            :title="$t('Vehicles')"
            :description="
                $t('Vans, cars and tenders used to travel to the boats.')
            "
        >
            <template #actions>
                <Button @click="openForm(null)">
                    <Plus />
                    {{ $t('New vehicle') }}
                </Button>
            </template>
        </PageHeader>

        <DataGrid
            v-model:sort="filters.sort"
            data="vehicles"
            :paginator="vehicles"
            :columns="columns"
            :empty-icon="Truck"
            :empty-title="$t('No vehicles yet.')"
        >
            <template #cell-name="{ row }">
                <span class="font-medium">{{ row.name }}</span>
            </template>
            <template #cell-plate="{ row }">
                <span class="font-mono">{{ row.plate }}</span>
            </template>
            <template #cell-type="{ row }">{{ row.type_label }}</template>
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
                        :action="VehicleController.destroy(row.id)"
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
                            <span class="font-mono">{{ row.plate }}</span>
                            · {{ row.type_label }}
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

    <VehicleFormDialog
        :key="dialogKey"
        v-model:open="dialogOpen"
        :vehicle="editing"
        :types="types"
    />
</template>
