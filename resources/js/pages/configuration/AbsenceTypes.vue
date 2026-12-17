<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { CalendarOff, Pencil, Plus, Trash2 } from '@lucide/vue';
import { ref } from 'vue';
import AbsenceTypeController from '@/actions/App/Http/Controllers/Catalog/AbsenceTypeController';
import ConfirmAction from '@/components/app/ConfirmAction.vue';
import EmptyState from '@/components/app/EmptyState.vue';
import PageContainer from '@/components/app/PageContainer.vue';
import PageHeader from '@/components/app/PageHeader.vue';
import StatusBadge from '@/components/StatusBadge.vue';
import { Button } from '@/components/ui/button';
import { index } from '@/routes/absence-types';
import { index as configurationIndex } from '@/routes/configuration';
import type { AbsenceType } from '@/types';
import AbsenceTypeFormDialog from './AbsenceTypeFormDialog.vue';

defineProps<{
    absenceTypes: { data: AbsenceType[] };
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Configuration', href: configurationIndex() },
            { title: 'Absence types', href: index() },
        ],
    },
});

const dialogOpen = ref(false);
const editing = ref<AbsenceType | null>(null);
const dialogKey = ref(0);

function openForm(absenceType: AbsenceType | null) {
    editing.value = absenceType;
    dialogKey.value++;
    dialogOpen.value = true;
}
</script>

<template>
    <Head :title="$t('Absence types')" />

    <PageContainer width="narrow">
        <PageHeader
            :title="$t('Absence types')"
            :description="
                $t('Holidays, sick leave… and whether they block planning.')
            "
        >
            <template #actions>
                <Button @click="openForm(null)">
                    <Plus />
                    {{ $t('New absence type') }}
                </Button>
            </template>
        </PageHeader>

        <EmptyState
            v-if="absenceTypes.data.length === 0"
            :icon="CalendarOff"
            :title="$t('No absence types yet.')"
        />

        <ul v-else class="divide-y rounded-xl border bg-card">
            <li
                v-for="absenceType in absenceTypes.data"
                :key="absenceType.id"
                class="flex flex-wrap items-center gap-3 p-4"
            >
                <span
                    class="size-4 shrink-0 rounded-full"
                    :style="{ backgroundColor: absenceType.color }"
                    aria-hidden="true"
                />
                <p class="min-w-0 flex-1 truncate font-medium">
                    {{ absenceType.name }}
                </p>
                <StatusBadge
                    :label="
                        absenceType.blocks_assignment
                            ? $t('Blocks planning')
                            : $t('Warning only')
                    "
                    :tone="absenceType.blocks_assignment ? 'danger' : 'warning'"
                />
                <Button
                    variant="ghost"
                    size="icon"
                    :aria-label="$t('Edit')"
                    @click="openForm(absenceType)"
                >
                    <Pencil />
                </Button>
                <ConfirmAction
                    :action="AbsenceTypeController.destroy(absenceType.id)"
                    :title="$t('Delete :name?', { name: absenceType.name })"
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

    <AbsenceTypeFormDialog
        :key="dialogKey"
        v-model:open="dialogOpen"
        :absence-type="editing"
    />
</template>
