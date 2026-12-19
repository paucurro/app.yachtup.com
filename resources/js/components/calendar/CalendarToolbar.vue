<script setup lang="ts">
import { ChevronLeft, ChevronRight } from '@lucide/vue';
import { computed } from 'vue';
import { Button } from '@/components/ui/button';
import { formatDay, formatDayRange } from '@/lib/i18n';
import { cn } from '@/lib/utils';
import type { CalendarBoardData, CalendarViewValue, Option } from '@/types';

/**
 * Day / Week / 2 weeks / Month selector, "Today" and arrows, like a desktop calendar.
 */
const props = withDefaults(
    defineProps<{
        period: CalendarBoardData['period'];
        views: Option<string>[];
        large?: boolean;
    }>(),
    { large: false },
);

const emit = defineEmits<{
    navigate: [view: CalendarViewValue, date: string];
}>();

const title = computed(() => {
    const { view, from, to } = props.period;

    if (view === 'day') {
        return formatDay(from, {
            weekday: 'long',
            day: 'numeric',
            month: 'long',
            year: 'numeric',
        });
    }

    if (view === 'month') {
        return formatDay(from, { month: 'long', year: 'numeric' });
    }

    return formatDayRange(from, to);
});

const showsToday = computed(
    () =>
        props.period.from <= props.period.today &&
        props.period.today <= props.period.to,
);
</script>

<template>
    <div class="flex flex-wrap items-center gap-2">
        <div
            class="inline-flex rounded-lg border bg-muted p-1"
            role="group"
            :aria-label="$t('View')"
        >
            <button
                v-for="option in views"
                :key="option.value"
                type="button"
                :aria-pressed="period.view === option.value"
                :class="
                    cn(
                        'rounded-md px-3 font-medium transition-colors focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none',
                        large
                            ? 'h-12 px-5 text-lg'
                            : 'h-8 text-sm pointer-coarse:h-10',
                        period.view === option.value
                            ? 'bg-background text-foreground shadow-sm'
                            : 'text-muted-foreground hover:text-foreground',
                    )
                "
                @click="
                    emit(
                        'navigate',
                        option.value as CalendarViewValue,
                        period.date,
                    )
                "
            >
                {{ option.label }}
            </button>
        </div>

        <Button
            variant="outline"
            :size="large ? 'lg' : 'default'"
            :disabled="showsToday && period.date === period.today"
            @click="emit('navigate', period.view, period.today)"
        >
            {{ $t('Today') }}
        </Button>

        <div class="flex items-center">
            <Button
                variant="ghost"
                :size="large ? 'lg' : 'icon'"
                :aria-label="$t('Previous')"
                @click="emit('navigate', period.view, period.prev)"
            >
                <ChevronLeft />
            </Button>
            <Button
                variant="ghost"
                :size="large ? 'lg' : 'icon'"
                :aria-label="$t('Next')"
                @click="emit('navigate', period.view, period.next)"
            >
                <ChevronRight />
            </Button>
        </div>

        <h2
            :class="
                cn(
                    'font-semibold first-letter:uppercase',
                    large ? 'text-2xl' : 'text-lg',
                )
            "
            aria-live="polite"
        >
            {{ title }}
        </h2>
    </div>
</template>
