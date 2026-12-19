<script setup lang="ts">
import { Head, Link, setLayoutProps } from '@inertiajs/vue3';
import { CalendarCheck, CalendarClock, ClipboardCheck, X } from '@lucide/vue';
import { computed, ref } from 'vue';
import WorkOrderAssignmentController from '@/actions/App/Http/Controllers/Office/WorkOrderAssignmentController';
import ConfirmAction from '@/components/app/ConfirmAction.vue';
import EmptyState from '@/components/app/EmptyState.vue';
import PageContainer from '@/components/app/PageContainer.vue';
import PageHeader from '@/components/app/PageHeader.vue';
import MoveAssignmentDialog from '@/components/planning/MoveAssignmentDialog.vue';
import StatusBadge from '@/components/StatusBadge.vue';
import { Button } from '@/components/ui/button';
import { formatDay, formatDayRange, trans } from '@/lib/i18n';
import { index, show } from '@/routes/absences';
import { show as showWorkOrder } from '@/routes/work-orders';
import type { Absence, TechnicianOption, WorkOrderAssignment } from '@/types';

const props = defineProps<{
    absence: { data: Absence };
    affected: { data: WorkOrderAssignment[] };
    technicians: TechnicianOption[];
    can: { force: boolean };
}>();

const absence = computed(() => props.absence.data);
const affected = computed(() => props.affected.data);

setLayoutProps({
    breadcrumbs: [
        { title: 'Absences', href: index() },
        {
            title: props.absence.data.user?.name ?? '',
            href: show(props.absence.data.id),
        },
    ],
});

const moving = ref<WorkOrderAssignment | null>(null);
const moveOpen = ref(false);

function openMove(assignment: WorkOrderAssignment) {
    moving.value = assignment;
    moveOpen.value = true;
}

const hours = (assignment: WorkOrderAssignment) =>
    assignment.starts_at
        ? `${assignment.starts_at}–${assignment.ends_at}`
        : trans('No set time');
</script>

<template>
    <Head :title="$t('Absence of :name', { name: absence.user?.name ?? '' })" />

    <PageContainer width="narrow">
        <PageHeader
            :title="$t('Absence of :name', { name: absence.user?.name ?? '' })"
            :description="formatDayRange(absence.starts_on, absence.ends_on)"
        >
            <template #actions>
                <StatusBadge
                    v-if="absence.type"
                    :label="
                        absence.half_day
                            ? `${absence.type.name} · ${$t('Half day')}`
                            : absence.type.name
                    "
                    :tone="
                        absence.type.blocks_assignment && !absence.half_day
                            ? 'danger'
                            : 'warning'
                    "
                />
            </template>
        </PageHeader>

        <section class="grid gap-4">
            <div>
                <h2 class="font-semibold">{{ $t('Affected jobs') }}</h2>
                <p class="text-sm text-muted-foreground">
                    {{
                        $t(
                            'Days this technician is planned during the absence. Reassign them to someone else, move them to another day, or remove the technician.',
                        )
                    }}
                </p>
            </div>

            <EmptyState
                v-if="!affected.length"
                :icon="CalendarCheck"
                :title="$t('No planned jobs clash with this absence.')"
            >
                <Button variant="outline" as-child>
                    <Link :href="index()">{{ $t('Back to absences') }}</Link>
                </Button>
            </EmptyState>

            <ul v-else class="grid gap-3">
                <li
                    v-for="assignment in affected"
                    :key="assignment.id"
                    class="flex flex-wrap items-center gap-3 rounded-xl border bg-card p-4"
                >
                    <div class="grid min-w-0 flex-1 gap-0.5">
                        <p class="text-sm font-medium first-letter:uppercase">
                            {{ formatDay(assignment.date) }}
                            <span class="font-normal text-muted-foreground"
                                >· {{ hours(assignment) }}</span
                            >
                        </p>
                        <Link
                            v-if="assignment.work_order"
                            :href="showWorkOrder(assignment.work_order.id)"
                            class="truncate font-medium text-primary underline-offset-4 hover:underline"
                        >
                            {{ assignment.work_order.code }} ·
                            {{ assignment.work_order.title }}
                        </Link>
                        <p
                            v-if="assignment.work_order?.boat"
                            class="truncate text-sm text-muted-foreground"
                        >
                            {{ assignment.work_order.boat }}
                        </p>
                    </div>
                    <p
                        v-if="assignment.has_report"
                        class="flex items-center gap-2 text-sm text-muted-foreground"
                    >
                        <ClipboardCheck class="size-4" />
                        {{
                            $t(
                                'It has a report, so it can no longer be moved or removed.',
                            )
                        }}
                    </p>
                    <div v-else class="flex gap-2">
                        <Button variant="outline" @click="openMove(assignment)">
                            <CalendarClock />
                            {{ $t('Reassign or postpone') }}
                        </Button>
                        <ConfirmAction
                            :action="
                                WorkOrderAssignmentController.destroy(
                                    assignment.id,
                                )
                            "
                            :title="
                                $t('Remove :name from :day?', {
                                    name: assignment.user?.name ?? '',
                                    day: formatDay(assignment.date),
                                })
                            "
                            :confirm-label="$t('Remove')"
                        >
                            <Button variant="ghost" :aria-label="$t('Remove')">
                                <X class="text-destructive" />
                            </Button>
                        </ConfirmAction>
                    </div>
                </li>
            </ul>
        </section>
    </PageContainer>

    <MoveAssignmentDialog
        v-if="moving"
        :key="moving.id"
        v-model:open="moveOpen"
        :assignment="moving"
        :technicians="technicians"
        :can-force="can.force"
        :title="$t('Reassign or postpone')"
    />
</template>
