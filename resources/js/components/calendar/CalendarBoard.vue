<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { CalendarHeart, Plus, Users } from '@lucide/vue';
import { computed } from 'vue';
import EmptyState from '@/components/app/EmptyState.vue';
import { formatDay } from '@/lib/i18n';
import { cn } from '@/lib/utils';
import type { BoardAssignment, BoardDay, CalendarBoardData } from '@/types';

/**
 * Technicians down the side, days across the top. Each cell lists the technician's
 * absences and jobs that day. Shared by the calendar and the workshop screen.
 */
const props = withDefaults(
    defineProps<{
        board: CalendarBoardData;
        /** Link of a job block, or null when it is not clickable. */
        assignmentHref?: (assignment: BoardAssignment) => string | null;
        /** Shows a "+" in each cell to plan from the calendar. */
        canPlan?: boolean;
        /** Larger text for the workshop screen. */
        large?: boolean;
    }>(),
    { assignmentHref: () => null, canPlan: false, large: false },
);

const emit = defineEmits<{ plan: [userId: number, date: string] }>();

const view = computed(() => props.board.period.view);
const compact = computed(() => view.value === 'month');

const gridStyle = computed(() => {
    const dayWidth =
        view.value === 'day'
            ? 'minmax(16rem, 1fr)'
            : view.value === 'week'
              ? 'minmax(8rem, 1fr)'
              : view.value === '2weeks'
                ? 'minmax(6.5rem, 1fr)'
                : 'minmax(3.25rem, 1fr)';

    return {
        gridTemplateColumns: `${props.large ? '12rem' : '9.5rem'} repeat(${props.board.days.length}, ${dayWidth})`,
    };
});

function headerLabel(day: BoardDay): string {
    if (view.value === 'month') {
        return formatDay(day.date, { weekday: 'narrow', day: 'numeric' });
    }

    if (view.value === 'day') {
        return formatDay(day.date, {
            weekday: 'long',
            day: 'numeric',
            month: 'long',
        });
    }

    return formatDay(day.date, {
        weekday: 'short',
        day: 'numeric',
        month: 'short',
    });
}

function hours(assignment: BoardAssignment): string | null {
    return assignment.starts_at
        ? `${assignment.starts_at}–${assignment.ends_at}`
        : null;
}

const columnClass = (day: BoardDay) =>
    cn(
        (day.is_weekend || day.holidays.length > 0) && 'bg-muted/60',
        day.is_today && 'bg-primary/5',
    );
</script>

<template>
    <div class="min-h-0 flex-1">
        <EmptyState
            v-if="!board.rows.length"
            :icon="Users"
            :title="$t('There are no active technicians.')"
        />

        <div
            v-else
            class="h-full overflow-auto rounded-xl border bg-card"
            role="region"
            :aria-label="$t('Calendar')"
            tabindex="0"
        >
            <div class="grid min-w-fit" :style="gridStyle" role="table">
                <div role="row" class="contents">
                    <div
                        role="columnheader"
                        class="sticky top-0 left-0 z-30 border-r border-b bg-muted px-3 py-2 text-sm font-medium text-muted-foreground"
                    >
                        {{ $t('Technician') }}
                    </div>
                    <div
                        v-for="day in board.days"
                        :key="day.date"
                        role="columnheader"
                        :class="
                            cn(
                                'sticky top-0 z-20 border-r border-b bg-muted px-2 py-2 text-center last:border-r-0',
                                day.is_today &&
                                    'bg-primary text-primary-foreground',
                            )
                        "
                    >
                        <span
                            :class="
                                cn(
                                    'block font-semibold first-letter:uppercase',
                                    large ? 'text-lg' : 'text-sm',
                                )
                            "
                        >
                            {{ headerLabel(day) }}
                        </span>
                        <span
                            v-for="holiday in day.holidays"
                            :key="holiday"
                            :title="holiday"
                            :class="
                                cn(
                                    'mt-0.5 flex items-center justify-center gap-1 text-xs font-medium',
                                    day.is_today
                                        ? 'text-primary-foreground'
                                        : 'text-destructive',
                                )
                            "
                        >
                            <CalendarHeart
                                class="size-3.5 shrink-0"
                                aria-hidden="true"
                            />
                            <span :class="compact ? 'sr-only' : 'truncate'">{{
                                holiday
                            }}</span>
                        </span>
                    </div>
                </div>

                <div
                    v-for="row in board.rows"
                    :key="row.user.id"
                    role="row"
                    class="contents"
                >
                    <div
                        role="rowheader"
                        class="sticky left-0 z-10 flex items-start gap-2 border-r border-b bg-card px-3 py-2"
                    >
                        <span
                            class="mt-1 size-3 shrink-0 rounded-full"
                            :style="{ backgroundColor: row.user.color ?? '' }"
                            aria-hidden="true"
                        />
                        <span
                            :class="
                                cn('font-medium', large ? 'text-lg' : 'text-sm')
                            "
                            >{{ row.user.name }}</span
                        >
                    </div>

                    <div
                        v-for="day in board.days"
                        :key="day.date"
                        role="cell"
                        :class="
                            cn(
                                'group relative flex min-h-16 flex-col gap-1 border-r border-b p-1 last:border-r-0',
                                columnClass(day),
                            )
                        "
                    >
                        <div
                            v-for="absence in row.cells[day.date]?.absences ??
                            []"
                            :key="`a${absence.id}`"
                            class="flex items-center gap-1 rounded-md border border-dashed px-1.5 py-0.5 text-xs font-medium"
                            :style="{
                                borderColor: absence.color,
                                backgroundColor: `${absence.color}1f`,
                            }"
                            :title="absence.label"
                        >
                            <span
                                class="size-2 shrink-0 rounded-full"
                                :style="{ backgroundColor: absence.color }"
                                aria-hidden="true"
                            />
                            <span class="truncate">
                                {{ absence.label
                                }}<template v-if="absence.half_day">
                                    · ½</template
                                >
                            </span>
                        </div>

                        <component
                            :is="assignmentHref(assignment) ? Link : 'div'"
                            v-for="assignment in row.cells[day.date]
                                ?.assignments ?? []"
                            :key="assignment.id"
                            :href="assignmentHref(assignment) ?? undefined"
                            :title="`${assignment.code} · ${assignment.title} · ${assignment.boat}${assignment.port ? ` (${assignment.port})` : ''}`"
                            :class="
                                cn(
                                    'block rounded-md border-l-4 bg-background px-1.5 py-1 text-left shadow-xs',
                                    assignmentHref(assignment) &&
                                        'transition-colors hover:bg-accent focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none',
                                    large ? 'text-base' : 'text-xs',
                                )
                            "
                            :style="{ borderLeftColor: assignment.color }"
                        >
                            <template v-if="compact">
                                <span class="block truncate font-semibold">{{
                                    assignment.boat
                                }}</span>
                            </template>
                            <template v-else>
                                <span
                                    v-if="hours(assignment)"
                                    class="block font-semibold tabular-nums"
                                    >{{ hours(assignment) }}</span
                                >
                                <span class="block truncate font-semibold">{{
                                    assignment.boat
                                }}</span>
                                <span
                                    v-if="assignment.port"
                                    class="block truncate text-muted-foreground"
                                    >{{ assignment.port }}</span
                                >
                                <span
                                    :class="
                                        cn(
                                            'block truncate text-muted-foreground',
                                            view === 'day' ? '' : 'sr-only',
                                        )
                                    "
                                    >{{ assignment.code }} ·
                                    {{ assignment.title }} ·
                                    {{ assignment.type }}</span
                                >
                            </template>
                        </component>

                        <button
                            v-if="canPlan"
                            type="button"
                            class="mt-auto flex h-7 w-full items-center justify-center rounded-md text-muted-foreground opacity-0 transition-opacity group-hover:opacity-100 hover:bg-accent focus-visible:opacity-100 focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none pointer-coarse:h-9 pointer-coarse:opacity-60"
                            :aria-label="
                                $t('Plan :name on :day', {
                                    name: row.user.name,
                                    day: formatDay(day.date),
                                })
                            "
                            @click="emit('plan', row.user.id, day.date)"
                        >
                            <Plus class="size-4" />
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
