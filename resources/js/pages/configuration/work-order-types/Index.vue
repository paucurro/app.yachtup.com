<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { ClipboardList, Pencil, Plus, Trash2 } from '@lucide/vue';
import WorkOrderTypeController from '@/actions/App/Http/Controllers/Catalog/WorkOrderTypeController';
import ConfirmAction from '@/components/app/ConfirmAction.vue';
import EmptyState from '@/components/app/EmptyState.vue';
import PageContainer from '@/components/app/PageContainer.vue';
import PageHeader from '@/components/app/PageHeader.vue';
import StatusBadge from '@/components/StatusBadge.vue';
import { Button } from '@/components/ui/button';
import { index as configurationIndex } from '@/routes/configuration';
import { create, edit, index } from '@/routes/work-order-types';
import type { WorkOrderType } from '@/types';

defineProps<{
    workOrderTypes: { data: WorkOrderType[] };
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Configuration', href: configurationIndex() },
            { title: 'Job types', href: index() },
        ],
    },
});
</script>

<template>
    <Head :title="$t('Job types')" />

    <PageContainer width="narrow">
        <PageHeader
            :title="$t('Job types')"
            :description="
                $t(
                    'Each type sets the colour in the calendar and the report form.',
                )
            "
        >
            <template #actions>
                <Button as-child>
                    <Link :href="create()">
                        <Plus />
                        {{ $t('New job type') }}
                    </Link>
                </Button>
            </template>
        </PageHeader>

        <EmptyState
            v-if="workOrderTypes.data.length === 0"
            :icon="ClipboardList"
            :title="$t('No job types yet.')"
        />

        <ul v-else class="divide-y rounded-xl border bg-card">
            <li
                v-for="workOrderType in workOrderTypes.data"
                :key="workOrderType.id"
                class="flex flex-wrap items-center gap-3 p-4"
                :class="{ 'opacity-70': !workOrderType.active }"
            >
                <span
                    class="size-4 shrink-0 rounded-full"
                    :style="{ backgroundColor: workOrderType.color }"
                    aria-hidden="true"
                />
                <div class="min-w-0 flex-1">
                    <p class="truncate font-medium">
                        {{ workOrderType.name }}
                    </p>
                    <p class="text-sm text-muted-foreground">
                        {{
                            workOrderType.mode === 'campos'
                                ? $t(':count fields', {
                                      count: workOrderType.fields_schema.length,
                                  })
                                : workOrderType.mode_label
                        }}
                    </p>
                </div>
                <StatusBadge
                    v-if="!workOrderType.active"
                    :label="$t('Inactive')"
                    tone="neutral"
                />
                <Button variant="ghost" size="icon" as-child>
                    <Link
                        :href="edit(workOrderType.id)"
                        :aria-label="$t('Edit')"
                    >
                        <Pencil />
                    </Link>
                </Button>
                <ConfirmAction
                    :action="WorkOrderTypeController.destroy(workOrderType.id)"
                    :title="$t('Delete :name?', { name: workOrderType.name })"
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
</template>
