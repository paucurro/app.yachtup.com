<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { ChevronRight, Contact, Plus } from '@lucide/vue';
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
import { create, index, show } from '@/routes/clients';
import type { Client, Paginated } from '@/types';

const props = defineProps<{
    clients: Paginated<Client>;
    filters: { search: string };
}>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Clients', href: index() }],
    },
});

const filters = useFilters({ search: props.filters.search });
</script>

<template>
    <Head :title="$t('Clients')" />

    <PageContainer>
        <PageHeader :title="$t('Clients')">
            <template #actions>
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

        <EmptyState
            v-if="clients.data.length === 0"
            :icon="Contact"
            :title="
                filters.search ? $t('No results found.') : $t('No clients yet.')
            "
        />

        <template v-else>
            <div class="hidden rounded-xl border md:block">
                <Table>
                    <TableHeader>
                        <TableRow>
                            <TableHead>{{ $t('Name') }}</TableHead>
                            <TableHead>{{ $t('Tax ID') }}</TableHead>
                            <TableHead>{{ $t('Phone') }}</TableHead>
                            <TableHead>{{ $t('City') }}</TableHead>
                            <TableHead class="text-right">{{
                                $t('Contacts')
                            }}</TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        <TableRow
                            v-for="client in clients.data"
                            :key="client.id"
                            class="relative"
                        >
                            <TableCell class="font-medium">
                                <Link
                                    :href="show(client.id)"
                                    class="after:absolute after:inset-0 hover:underline"
                                >
                                    {{ client.name }}
                                </Link>
                            </TableCell>
                            <TableCell>{{ client.tax_id }}</TableCell>
                            <TableCell>{{ client.phone }}</TableCell>
                            <TableCell>{{ client.city }}</TableCell>
                            <TableCell class="text-right">
                                {{ client.contacts_count }}
                            </TableCell>
                        </TableRow>
                    </TableBody>
                </Table>
            </div>

            <ul class="grid gap-3 md:hidden">
                <li v-for="client in clients.data" :key="client.id">
                    <Link
                        :href="show(client.id)"
                        class="flex items-center gap-3 rounded-xl border bg-card p-4"
                    >
                        <div class="min-w-0 flex-1">
                            <p class="truncate font-medium">
                                {{ client.name }}
                            </p>
                            <p class="truncate text-sm text-muted-foreground">
                                {{
                                    [client.city, client.phone]
                                        .filter(Boolean)
                                        .join(' · ')
                                }}
                            </p>
                        </div>
                        <ChevronRight
                            class="size-5 text-muted-foreground"
                            aria-hidden="true"
                        />
                    </Link>
                </li>
            </ul>

            <ResourcePagination :paginator="clients" />
        </template>
    </PageContainer>
</template>
