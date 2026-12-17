<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { Anchor, Pencil, Plus, Trash2 } from '@lucide/vue';
import { ref } from 'vue';
import PortController from '@/actions/App/Http/Controllers/Catalog/PortController';
import ConfirmAction from '@/components/app/ConfirmAction.vue';
import EmptyState from '@/components/app/EmptyState.vue';
import PageContainer from '@/components/app/PageContainer.vue';
import PageHeader from '@/components/app/PageHeader.vue';
import ResourcePagination from '@/components/app/ResourcePagination.vue';
import SearchInput from '@/components/app/SearchInput.vue';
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
import { index } from '@/routes/ports';
import type { Paginated, Port } from '@/types';
import PortFormDialog from './PortFormDialog.vue';

const props = defineProps<{
    ports: Paginated<Port>;
    filters: { search: string };
}>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Ports', href: index() }],
    },
});

const filters = useFilters({ search: props.filters.search });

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

    <PageContainer>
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

        <EmptyState
            v-if="ports.data.length === 0"
            :icon="Anchor"
            :title="
                filters.search ? $t('No results found.') : $t('No ports yet.')
            "
        />

        <template v-else>
            <!-- Desktop -->
            <div class="hidden rounded-xl border md:block">
                <Table>
                    <TableHeader>
                        <TableRow>
                            <TableHead>{{ $t('Name') }}</TableHead>
                            <TableHead>{{ $t('Locality') }}</TableHead>
                            <TableHead>{{ $t('Notes') }}</TableHead>
                            <TableHead class="w-28 text-right">
                                <span class="sr-only">{{ $t('Actions') }}</span>
                            </TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        <TableRow v-for="port in ports.data" :key="port.id">
                            <TableCell class="font-medium">
                                {{ port.name }}
                            </TableCell>
                            <TableCell>{{ port.locality }}</TableCell>
                            <TableCell class="text-muted-foreground">
                                {{ port.notes }}
                            </TableCell>
                            <TableCell class="text-right">
                                <Button
                                    variant="ghost"
                                    size="icon"
                                    :aria-label="$t('Edit')"
                                    @click="openForm(port)"
                                >
                                    <Pencil />
                                </Button>
                                <ConfirmAction
                                    :action="PortController.destroy(port.id)"
                                    :title="
                                        $t('Delete :name?', { name: port.name })
                                    "
                                    :description="
                                        $t('This action cannot be undone.')
                                    "
                                >
                                    <Button
                                        variant="ghost"
                                        size="icon"
                                        :aria-label="$t('Delete')"
                                    >
                                        <Trash2 class="text-destructive" />
                                    </Button>
                                </ConfirmAction>
                            </TableCell>
                        </TableRow>
                    </TableBody>
                </Table>
            </div>

            <!-- Mobile -->
            <ul class="grid gap-3 md:hidden">
                <li
                    v-for="port in ports.data"
                    :key="port.id"
                    class="flex items-center gap-3 rounded-xl border bg-card p-4"
                >
                    <div class="min-w-0 flex-1">
                        <p class="truncate font-medium">{{ port.name }}</p>
                        <p class="text-sm text-muted-foreground">
                            {{ port.locality }}
                            <template v-if="port.notes">
                                · {{ port.notes }}</template
                            >
                        </p>
                    </div>
                    <Button
                        variant="ghost"
                        size="icon"
                        :aria-label="$t('Edit')"
                        @click="openForm(port)"
                    >
                        <Pencil />
                    </Button>
                </li>
            </ul>

            <ResourcePagination :paginator="ports" />
        </template>
    </PageContainer>

    <PortFormDialog
        :key="dialogKey"
        v-model:open="dialogOpen"
        :port="editing"
    />
</template>
