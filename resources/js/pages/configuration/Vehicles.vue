<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { Pencil, Plus, Trash2, Truck } from '@lucide/vue';
import { ref } from 'vue';
import VehicleController from '@/actions/App/Http/Controllers/Catalog/VehicleController';
import ConfirmAction from '@/components/app/ConfirmAction.vue';
import EmptyState from '@/components/app/EmptyState.vue';
import PageContainer from '@/components/app/PageContainer.vue';
import PageHeader from '@/components/app/PageHeader.vue';
import { Button } from '@/components/ui/button';
import { index as configurationIndex } from '@/routes/configuration';
import { index } from '@/routes/vehicles';
import type { Option, Vehicle } from '@/types';
import VehicleFormDialog from './VehicleFormDialog.vue';

defineProps<{
    vehicles: { data: Vehicle[] };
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

    <PageContainer width="narrow">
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

        <EmptyState
            v-if="vehicles.data.length === 0"
            :icon="Truck"
            :title="$t('No vehicles yet.')"
        />

        <ul v-else class="divide-y rounded-xl border bg-card">
            <li
                v-for="vehicle in vehicles.data"
                :key="vehicle.id"
                class="flex items-center gap-3 p-4"
            >
                <div class="min-w-0 flex-1">
                    <p class="truncate font-medium">{{ vehicle.name }}</p>
                    <p class="text-sm text-muted-foreground">
                        <span class="font-mono">{{ vehicle.plate }}</span>
                        · {{ vehicle.type_label }}
                    </p>
                </div>
                <Button
                    variant="ghost"
                    size="icon"
                    :aria-label="$t('Edit')"
                    @click="openForm(vehicle)"
                >
                    <Pencil />
                </Button>
                <ConfirmAction
                    :action="VehicleController.destroy(vehicle.id)"
                    :title="$t('Delete :name?', { name: vehicle.name })"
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
            </li>
        </ul>
    </PageContainer>

    <VehicleFormDialog
        :key="dialogKey"
        v-model:open="dialogOpen"
        :vehicle="editing"
        :types="types"
    />
</template>
