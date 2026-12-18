<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { ChevronRight, Clock, MapPin } from '@lucide/vue';
import { computed } from 'vue';
import StatusBadge from '@/components/StatusBadge.vue';
import { formatDay, trans } from '@/lib/i18n';
import { show } from '@/routes/my-jobs';
import type { MyAssignment } from '@/types';

/**
 * One planned job in the technician's lists: when, where and how the report goes.
 */
const props = defineProps<{
    assignment: MyAssignment;
    showDate?: boolean;
}>();

const time = computed(() => {
    const { starts_at: start, ends_at: end } = props.assignment;

    if (!start) {
        return trans('No set time');
    }

    return end ? `${start}–${end}` : start;
});

const place = computed(() =>
    [
        props.assignment.boat.port,
        props.assignment.boat.pontoon &&
            `${trans('Pontoon')} ${props.assignment.boat.pontoon}`,
        props.assignment.boat.berth &&
            `${trans('Berth')} ${props.assignment.boat.berth}`,
    ]
        .filter(Boolean)
        .join(' · '),
);
</script>

<template>
    <Link
        :href="show(assignment.id)"
        class="group flex items-center gap-3 rounded-xl border bg-card p-4 transition-colors hover:bg-accent/50 focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
    >
        <span
            class="w-1.5 self-stretch rounded-full"
            :style="{ backgroundColor: assignment.work_order.type?.color }"
            aria-hidden="true"
        />
        <div class="grid min-w-0 flex-1 gap-1.5">
            <div
                class="flex flex-wrap items-center gap-x-3 gap-y-1 text-sm text-muted-foreground"
            >
                <span class="inline-flex items-center gap-1 font-medium">
                    <Clock class="size-4" aria-hidden="true" />
                    <template v-if="showDate"
                        >{{ formatDay(assignment.date) }} ·
                    </template>
                    {{ time }}
                </span>
                <span>{{ assignment.work_order.code }}</span>
            </div>
            <p class="text-base leading-snug font-semibold">
                {{ assignment.boat.name }}
                <span class="font-normal text-muted-foreground">
                    · {{ assignment.work_order.title }}</span
                >
            </p>
            <p
                v-if="place"
                class="inline-flex items-center gap-1 text-sm text-muted-foreground"
            >
                <MapPin class="size-4 shrink-0" aria-hidden="true" />
                <span class="truncate">{{ place }}</span>
            </p>
            <div>
                <StatusBadge
                    v-if="assignment.report"
                    :label="assignment.report.status.label"
                    :tone="assignment.report.status.tone"
                />
                <StatusBadge v-else :label="$t('Report not started')" />
            </div>
        </div>
        <ChevronRight
            class="size-5 shrink-0 text-muted-foreground transition-transform group-hover:translate-x-0.5"
            aria-hidden="true"
        />
    </Link>
</template>
