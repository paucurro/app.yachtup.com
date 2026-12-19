<script setup lang="ts">
import {
    CalendarPlus,
    CalendarRange,
    ClipboardCheck,
    Pencil,
    ShieldAlert,
    X,
} from '@lucide/vue';
import { computed, ref } from 'vue';
import WorkOrderAssignmentController from '@/actions/App/Http/Controllers/Office/WorkOrderAssignmentController';
import ConfirmAction from '@/components/app/ConfirmAction.vue';
import EmptyState from '@/components/app/EmptyState.vue';
import AssignTechniciansDialog from '@/components/planning/AssignTechniciansDialog.vue';
import MoveAssignmentDialog from '@/components/planning/MoveAssignmentDialog.vue';
import { Button } from '@/components/ui/button';
import { formatDay, todayInMadrid } from '@/lib/i18n';
import type { TechnicianOption, WorkOrderAssignment } from '@/types';

const props = defineProps<{
    workOrderId: number;
    assignments: WorkOrderAssignment[];
    technicians: TechnicianOption[];
    canPlan: boolean;
    canForce: boolean;
}>();

const today = todayInMadrid();

const days = computed(() => {
    const groups = new Map<string, WorkOrderAssignment[]>();

    for (const assignment of props.assignments) {
        groups.set(assignment.date, [
            ...(groups.get(assignment.date) ?? []),
            assignment,
        ]);
    }

    return [...groups.entries()].map(([date, items]) => ({ date, items }));
});

function hours(assignment: WorkOrderAssignment): string | null {
    return assignment.starts_at
        ? `${assignment.starts_at}–${assignment.ends_at}`
        : null;
}

const assignOpen = ref(false);
const assignKey = ref(0);

function openAssign() {
    assignKey.value++;
    assignOpen.value = true;
}

const moving = ref<WorkOrderAssignment | null>(null);
const moveOpen = ref(false);

function openMove(assignment: WorkOrderAssignment) {
    moving.value = assignment;
    moveOpen.value = true;
}
</script>

<template>
    <section
        class="grid content-start gap-4 rounded-xl border bg-card p-4 md:p-6"
    >
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="font-semibold">{{ $t('Planning') }}</h2>
            <Button v-if="canPlan" size="sm" @click="openAssign">
                <CalendarPlus />
                {{ $t('Plan technicians') }}
            </Button>
        </div>

        <EmptyState
            v-if="!days.length"
            :icon="CalendarRange"
            :title="$t('No technicians planned yet.')"
            :description="
                canPlan
                    ? $t(
                          'Choose technicians and days; the job becomes planned.',
                      )
                    : undefined
            "
        />

        <ol v-else class="grid gap-3">
            <li
                v-for="day in days"
                :key="day.date"
                :class="[
                    'grid gap-2 rounded-lg border p-3 sm:grid-cols-[10rem_1fr]',
                    day.date === today && 'border-primary',
                    day.date < today && 'opacity-75',
                ]"
            >
                <p class="text-sm font-medium first-letter:uppercase">
                    {{ formatDay(day.date) }}
                    <span
                        v-if="day.date === today"
                        class="block text-xs font-semibold text-primary"
                        >{{ $t('Today') }}</span
                    >
                </p>
                <ul class="flex flex-wrap gap-2">
                    <li
                        v-for="assignment in day.items"
                        :key="assignment.id"
                        class="flex min-h-11 items-center gap-2 rounded-full border bg-background py-1 pr-1 pl-3 text-sm"
                    >
                        <span
                            class="size-3 shrink-0 rounded-full"
                            :style="{
                                backgroundColor: assignment.user?.color ?? '',
                            }"
                            aria-hidden="true"
                        />
                        <span class="font-medium">{{
                            assignment.user?.name
                        }}</span>
                        <span
                            v-if="hours(assignment)"
                            class="text-muted-foreground tabular-nums"
                            >{{ hours(assignment) }}</span
                        >
                        <ShieldAlert
                            v-if="assignment.forced_reason"
                            class="size-4 text-destructive"
                            :aria-label="
                                $t('Forced by :name: :reason', {
                                    name: assignment.forced_by ?? '',
                                    reason: assignment.forced_reason,
                                })
                            "
                        >
                            <title>
                                {{
                                    $t('Forced by :name: :reason', {
                                        name: assignment.forced_by ?? '',
                                        reason: assignment.forced_reason,
                                    })
                                }}
                            </title>
                        </ShieldAlert>
                        <ClipboardCheck
                            v-if="assignment.has_report"
                            class="mr-2 size-4 text-muted-foreground"
                            :aria-label="
                                $t(
                                    'It has a report, so it can no longer be moved or removed.',
                                )
                            "
                        >
                            <title>
                                {{
                                    $t(
                                        'It has a report, so it can no longer be moved or removed.',
                                    )
                                }}
                            </title>
                        </ClipboardCheck>
                        <template v-else-if="canPlan">
                            <Button
                                variant="ghost"
                                size="icon"
                                class="size-9 rounded-full"
                                :aria-label="$t('Change planning')"
                                @click="openMove(assignment)"
                            >
                                <Pencil />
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
                                <Button
                                    variant="ghost"
                                    size="icon"
                                    class="size-9 rounded-full"
                                    :aria-label="$t('Remove')"
                                >
                                    <X class="text-destructive" />
                                </Button>
                            </ConfirmAction>
                        </template>
                    </li>
                </ul>
            </li>
        </ol>

        <AssignTechniciansDialog
            v-if="canPlan"
            :key="assignKey"
            v-model:open="assignOpen"
            :work-order-id="workOrderId"
            :technicians="technicians"
            :can-force="canForce"
        />

        <MoveAssignmentDialog
            v-if="moving"
            :key="moving.id"
            v-model:open="moveOpen"
            :assignment="moving"
            :technicians="technicians"
            :can-force="canForce"
        />
    </section>
</template>
