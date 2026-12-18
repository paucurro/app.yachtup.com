<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { CalendarCheck } from '@lucide/vue';
import { computed } from 'vue';
import EmptyState from '@/components/app/EmptyState.vue';
import PageContainer from '@/components/app/PageContainer.vue';
import PageHeader from '@/components/app/PageHeader.vue';
import AssignmentCard from '@/components/my-jobs/AssignmentCard.vue';
import { formatDay, todayInMadrid } from '@/lib/i18n';
import { index } from '@/routes/my-jobs';
import type { MyAssignment } from '@/types';

const props = defineProps<{
    today: { data: MyAssignment[] };
    upcoming: { data: MyAssignment[] };
    pending: { data: MyAssignment[] };
    upcomingDays: number;
}>();

defineOptions({
    layout: { breadcrumbs: [{ title: 'My jobs', href: index() }] },
});

/** Upcoming jobs grouped by day. */
const upcomingByDay = computed(() => {
    const days = new Map<string, MyAssignment[]>();

    for (const assignment of props.upcoming.data) {
        days.set(assignment.date, [
            ...(days.get(assignment.date) ?? []),
            assignment,
        ]);
    }

    return [...days.entries()];
});
</script>

<template>
    <Head :title="$t('My jobs')" />

    <PageContainer width="narrow">
        <PageHeader
            :title="$t('My jobs')"
            :description="
                formatDay(todayInMadrid(), {
                    weekday: 'long',
                    day: 'numeric',
                    month: 'long',
                })
            "
        />

        <section
            v-if="pending.data.length"
            class="grid gap-3"
            aria-labelledby="pending-heading"
        >
            <h2 id="pending-heading" class="text-lg font-semibold">
                {{ $t('Reports to finish') }}
            </h2>
            <AssignmentCard
                v-for="assignment in pending.data"
                :key="assignment.id"
                :assignment="assignment"
                show-date
            />
        </section>

        <section class="grid gap-3" aria-labelledby="today-heading">
            <h2 id="today-heading" class="text-lg font-semibold">
                {{ $t('Today') }}
            </h2>
            <AssignmentCard
                v-for="assignment in today.data"
                :key="assignment.id"
                :assignment="assignment"
            />
            <EmptyState
                v-if="!today.data.length"
                :icon="CalendarCheck"
                :title="$t('Nothing planned for today')"
                :description="
                    $t('Jobs assigned to you by the office will appear here.')
                "
            />
        </section>

        <section class="grid gap-3" aria-labelledby="upcoming-heading">
            <h2 id="upcoming-heading" class="text-lg font-semibold">
                {{ $t('Next :days days', { days: upcomingDays }) }}
            </h2>
            <p
                v-if="!upcomingByDay.length"
                class="text-sm text-muted-foreground"
            >
                {{ $t('No jobs planned yet.') }}
            </p>
            <div
                v-for="[day, assignments] in upcomingByDay"
                :key="day"
                class="grid gap-2"
            >
                <h3
                    class="text-sm font-medium text-muted-foreground first-letter:uppercase"
                >
                    {{
                        formatDay(day, {
                            weekday: 'long',
                            day: 'numeric',
                            month: 'long',
                        })
                    }}
                </h3>
                <AssignmentCard
                    v-for="assignment in assignments"
                    :key="assignment.id"
                    :assignment="assignment"
                />
            </div>
        </section>
    </PageContainer>
</template>
