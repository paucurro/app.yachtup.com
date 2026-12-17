<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { ChevronRight, Plus, Sailboat } from '@lucide/vue';
import { computed } from 'vue';
import EmptyState from '@/components/app/EmptyState.vue';
import NativeSelect from '@/components/app/NativeSelect.vue';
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
import { trans } from '@/lib/i18n';
import { create, index, show } from '@/routes/boats';
import type { Boat, Option, Paginated } from '@/types';

const props = defineProps<{
    boats: Paginated<Boat>;
    filters: { search: string; port: string };
    ports: Option<number>[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Boats', href: index() }],
    },
});

const filters = useFilters({ ...props.filters });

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

    <PageContainer>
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

        <EmptyState
            v-if="boats.data.length === 0"
            :icon="Sailboat"
            :title="
                filters.search || filters.port
                    ? $t('No results found.')
                    : $t('No boats yet.')
            "
        />

        <template v-else>
            <div class="hidden rounded-xl border md:block">
                <Table>
                    <TableHeader>
                        <TableRow>
                            <TableHead>{{ $t('Boat') }}</TableHead>
                            <TableHead>{{ $t('Model') }}</TableHead>
                            <TableHead>{{ $t('Client') }}</TableHead>
                            <TableHead>{{ $t('Mooring') }}</TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        <TableRow
                            v-for="boat in boats.data"
                            :key="boat.id"
                            class="relative"
                        >
                            <TableCell class="font-medium">
                                <Link
                                    :href="show(boat.id)"
                                    class="after:absolute after:inset-0 hover:underline"
                                >
                                    {{ boat.name }}
                                </Link>
                                <span
                                    v-if="boat.registration"
                                    class="block text-xs font-normal text-muted-foreground"
                                    >{{ boat.registration }}</span
                                >
                            </TableCell>
                            <TableCell>{{ boat.model }}</TableCell>
                            <TableCell>{{ boat.client?.name }}</TableCell>
                            <TableCell>{{ mooring(boat) }}</TableCell>
                        </TableRow>
                    </TableBody>
                </Table>
            </div>

            <ul class="grid gap-3 md:hidden">
                <li v-for="boat in boats.data" :key="boat.id">
                    <Link
                        :href="show(boat.id)"
                        class="flex items-center gap-3 rounded-xl border bg-card p-4"
                    >
                        <div class="min-w-0 flex-1">
                            <p class="truncate font-medium">{{ boat.name }}</p>
                            <p class="truncate text-sm text-muted-foreground">
                                {{ boat.client?.name }}
                            </p>
                            <p class="truncate text-sm text-muted-foreground">
                                {{ mooring(boat) }}
                            </p>
                        </div>
                        <ChevronRight
                            class="size-5 text-muted-foreground"
                            aria-hidden="true"
                        />
                    </Link>
                </li>
            </ul>

            <ResourcePagination :paginator="boats" />
        </template>
    </PageContainer>
</template>
