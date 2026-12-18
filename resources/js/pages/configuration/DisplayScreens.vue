<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { useClipboard } from '@vueuse/core';
import {
    Copy,
    ExternalLink,
    KeyRound,
    MonitorSmartphone,
    Pencil,
    Plus,
    Trash2,
} from '@lucide/vue';
import { ref } from 'vue';
import { toast } from 'vue-sonner';
import DisplayScreenController from '@/actions/App/Http/Controllers/Catalog/DisplayScreenController';
import ConfirmAction from '@/components/app/ConfirmAction.vue';
import DataGrid from '@/components/app/DataGrid.vue';
import PageContainer from '@/components/app/PageContainer.vue';
import PageHeader from '@/components/app/PageHeader.vue';
import StatusBadge from '@/components/StatusBadge.vue';
import { Button } from '@/components/ui/button';
import { useFilters } from '@/composables/useFilters';
import { formatDate, trans } from '@/lib/i18n';
import { index as configurationIndex } from '@/routes/configuration';
import { index } from '@/routes/display-screens';
import type { DisplayScreen, GridColumn, Option, Paginated } from '@/types';
import DisplayScreenFormDialog from './DisplayScreenFormDialog.vue';

const props = defineProps<{
    screens: Paginated<DisplayScreen>;
    filters: { sort: string };
    views: Option<string>[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Configuration', href: configurationIndex() },
            { title: 'Screens', href: index() },
        ],
    },
});

const filters = useFilters({ ...props.filters }, { reset: ['screens'] });

const columns: GridColumn[] = [
    { key: 'name', label: 'Name', sortable: true, class: 'min-w-56' },
    { key: 'default_view', label: 'Default view' },
    { key: 'status', label: 'Status' },
    {
        key: 'last_seen_at',
        label: 'Last seen',
        sortable: true,
        descendingFirst: true,
    },
    { key: 'actions', label: 'Actions', align: 'right', class: 'w-52' },
];

const { copy } = useClipboard({ legacy: true });

async function copyLink(screen: DisplayScreen) {
    await copy(screen.url);
    toast.success(trans('Link copied.'));
}

const dialogOpen = ref(false);
const editing = ref<DisplayScreen | null>(null);
const dialogKey = ref(0);

function openForm(screen: DisplayScreen | null) {
    editing.value = screen;
    dialogKey.value++;
    dialogOpen.value = true;
}
</script>

<template>
    <Head :title="$t('Screens')" />

    <PageContainer width="full" fill>
        <PageHeader
            :title="$t('Screens')"
            :description="
                $t(
                    'Shows the calendar in read only through a secret link, without logging in.',
                )
            "
        >
            <template #actions>
                <Button @click="openForm(null)">
                    <Plus />
                    {{ $t('New screen') }}
                </Button>
            </template>
        </PageHeader>

        <DataGrid
            v-model:sort="filters.sort"
            data="screens"
            :paginator="screens"
            :columns="columns"
            :empty-icon="MonitorSmartphone"
            :empty-title="$t('No screens yet.')"
        >
            <template #cell-name="{ row }">
                <span class="font-medium">{{ row.name }}</span>
            </template>
            <template #cell-default_view="{ row }">{{
                row.default_view_label
            }}</template>
            <template #cell-status="{ row }">
                <StatusBadge
                    :label="row.active ? $t('Active') : $t('Inactive')"
                    :tone="row.active ? 'success' : 'neutral'"
                />
            </template>
            <template #cell-last_seen_at="{ row }">
                <span class="whitespace-nowrap text-muted-foreground">{{
                    row.last_seen_at ? formatDate(row.last_seen_at, true) : '—'
                }}</span>
            </template>
            <template #cell-actions="{ row }">
                <div class="flex justify-end">
                    <Button
                        variant="ghost"
                        size="icon"
                        :aria-label="$t('Copy link')"
                        @click="copyLink(row)"
                    >
                        <Copy />
                    </Button>
                    <Button
                        variant="ghost"
                        size="icon"
                        as-child
                        :aria-label="$t('Open')"
                    >
                        <a :href="row.url" target="_blank" rel="noopener">
                            <ExternalLink />
                        </a>
                    </Button>
                    <ConfirmAction
                        :action="
                            DisplayScreenController.regenerateToken(row.id)
                        "
                        :title="
                            $t('Create a new link for :name?', {
                                name: row.name,
                            })
                        "
                        :description="
                            $t(
                                'The current link stops working at once; open the new one on the screen.',
                            )
                        "
                        :confirm-label="$t('New link')"
                        :destructive="false"
                    >
                        <Button
                            variant="ghost"
                            size="icon"
                            :aria-label="$t('New link')"
                        >
                            <KeyRound />
                        </Button>
                    </ConfirmAction>
                    <Button
                        variant="ghost"
                        size="icon"
                        :aria-label="$t('Edit')"
                        @click="openForm(row)"
                    >
                        <Pencil />
                    </Button>
                    <ConfirmAction
                        :action="DisplayScreenController.destroy(row.id)"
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
                    <p class="min-w-0 flex-1 truncate font-medium">
                        {{ row.name }}
                    </p>
                    <StatusBadge
                        :label="row.active ? $t('Active') : $t('Inactive')"
                        :tone="row.active ? 'success' : 'neutral'"
                    />
                    <Button
                        variant="ghost"
                        size="icon"
                        :aria-label="$t('Copy link')"
                        @click="copyLink(row)"
                    >
                        <Copy />
                    </Button>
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

    <DisplayScreenFormDialog
        :key="dialogKey"
        v-model:open="dialogOpen"
        :screen="editing"
        :views="views"
    />
</template>
