<script setup lang="ts">
import { Head, router, usePoll } from '@inertiajs/vue3';
import { useIntervalFn } from '@vueuse/core';
import { onBeforeUnmount, onMounted, ref } from 'vue';
import CalendarBoard from '@/components/calendar/CalendarBoard.vue';
import CalendarToolbar from '@/components/calendar/CalendarToolbar.vue';
import { useI18n } from '@/lib/i18n';
import type { CalendarBoardData, CalendarViewValue, Option } from '@/types';
import logo from '../../../images/logo.png';

/**
 * Fixed workshop screen: the calendar in read only, in large type. It refreshes on its own,
 * and after a while untouched it goes back to its default view and today.
 */
const props = defineProps<{
    screen: {
        name: string;
        default_view: CalendarViewValue;
        idle_seconds: number;
    };
    board: CalendarBoardData;
    views: Option<string>[];
}>();

const { locale } = useI18n();

function navigate(view: CalendarViewValue, date: string) {
    router.get(
        window.location.pathname,
        { view, date },
        { preserveState: true, preserveScroll: true, replace: true },
    );
}

// Fresh data every minute; the moved jobs appear without touching the screen.
usePoll(60_000, { only: ['board'] });

// Back to the default view and today after the screen has been left alone.
let idleTimer: ReturnType<typeof setTimeout> | undefined;

function resetIdle() {
    clearTimeout(idleTimer);
    idleTimer = setTimeout(() => {
        const period = props.board.period;

        if (
            period.view !== props.screen.default_view ||
            period.date !== period.today
        ) {
            router.get(
                window.location.pathname,
                {},
                { preserveState: true, replace: true },
            );
        }
    }, props.screen.idle_seconds * 1000);
}

const clock = ref('');

function tick() {
    clock.value = new Intl.DateTimeFormat(locale.value, {
        hour: '2-digit',
        minute: '2-digit',
        timeZone: 'Europe/Madrid',
    }).format(new Date());
}

useIntervalFn(tick, 10_000, { immediateCallback: true });

onMounted(() => {
    ['pointerdown', 'keydown', 'wheel'].forEach((event) =>
        window.addEventListener(event, resetIdle, { passive: true }),
    );
    resetIdle();
});

onBeforeUnmount(() => {
    clearTimeout(idleTimer);
    ['pointerdown', 'keydown', 'wheel'].forEach((event) =>
        window.removeEventListener(event, resetIdle),
    );
});
</script>

<template>
    <Head :title="screen.name" />

    <div class="flex h-svh flex-col gap-4 bg-background p-4 text-foreground">
        <header class="flex flex-wrap items-center justify-between gap-4">
            <div class="flex items-center gap-4">
                <img :src="logo" alt="YachtUp" class="h-10 w-auto" />
                <h1 class="text-xl font-semibold text-muted-foreground">
                    {{ screen.name }}
                </h1>
            </div>
            <CalendarToolbar
                :period="board.period"
                :views="views"
                large
                @navigate="navigate"
            />
            <p
                class="text-4xl font-semibold tabular-nums"
                :aria-label="$t('Current time')"
            >
                {{ clock }}
            </p>
        </header>

        <CalendarBoard :board="board" large />
    </div>
</template>
