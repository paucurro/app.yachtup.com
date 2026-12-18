<script setup lang="ts">
import {
    Car,
    Pencil,
    Plus,
    ShoppingCart,
    Square,
    Trash2,
    UtensilsCrossed,
    Wrench,
} from '@lucide/vue';
import type { LucideIcon } from '@lucide/vue';
import { useNow } from '@vueuse/core';
import { computed } from 'vue';
import { Button } from '@/components/ui/button';
import { formatDuration } from '@/lib/i18n';
import { cn } from '@/lib/utils';
import type { Option, TimeEntry, TimeEntryType } from '@/types';

/**
 * The four slot buttons. Pressing one closes the running slot and starts the new one;
 * "Stop" closes it without starting another.
 */
const props = defineProps<{
    entries: TimeEntry[];
    entryTypes: Option<string>[];
    canEdit: boolean;
    isReportDay: boolean;
    busy: boolean;
}>();

const emit = defineEmits<{
    start: [type: TimeEntryType];
    stop: [];
    add: [];
    edit: [entry: TimeEntry];
    remove: [entry: TimeEntry];
}>();

const icons: Record<TimeEntryType, LucideIcon> = {
    desplazamiento: Car,
    parada_compra: ShoppingCart,
    parada_comida: UtensilsCrossed,
    trabajo_in_situ: Wrench,
};

const now = useNow({ interval: 30_000 });

const running = computed(() => props.entries.find((entry) => !entry.ended_at));

function minutesOf(entry: TimeEntry): number {
    if (entry.minutes !== null) {
        return entry.minutes;
    }

    return Math.max(
        0,
        Math.floor(
            (now.value.getTime() - new Date(entry.started_at).getTime()) /
                60_000,
        ),
    );
}

const totals = computed(() => {
    const byType = new Map<string, number>();

    for (const entry of props.entries) {
        byType.set(
            entry.type,
            (byType.get(entry.type) ?? 0) + minutesOf(entry),
        );
    }

    return props.entryTypes
        .filter((type) => byType.has(type.value))
        .map((type) => ({
            label: type.label,
            minutes: byType.get(type.value) ?? 0,
        }));
});

const total = computed(() =>
    props.entries.reduce((sum, entry) => sum + minutesOf(entry), 0),
);

const time = (iso: string | null) => (iso ? iso.slice(11, 16) : '…');
</script>

<template>
    <section
        class="grid gap-4 rounded-xl border bg-card p-4 md:p-6"
        aria-labelledby="time-heading"
    >
        <div class="flex items-center justify-between gap-3">
            <h2 id="time-heading" class="font-semibold">{{ $t('Time') }}</h2>
            <span v-if="total" class="text-sm text-muted-foreground">
                {{ $t('Total') }}: {{ formatDuration(total) }}
            </span>
        </div>

        <div
            v-if="running"
            class="flex flex-wrap items-center justify-between gap-3 rounded-lg border border-info/40 bg-info/10 p-3"
            role="status"
        >
            <div class="grid gap-0.5">
                <span class="text-sm font-semibold">
                    {{ $t('Running: :type', { type: running.type_label }) }}
                </span>
                <span class="text-sm text-muted-foreground">
                    {{ $t('Since :time', { time: time(running.started_at) }) }}
                    · {{ formatDuration(minutesOf(running)) }}
                </span>
            </div>
            <Button
                v-if="canEdit && isReportDay"
                variant="outline"
                size="lg"
                :disabled="busy"
                @click="emit('stop')"
            >
                <Square class="fill-current" />
                {{ $t('Stop') }}
            </Button>
        </div>

        <div v-if="canEdit && isReportDay" class="grid grid-cols-2 gap-3">
            <Button
                v-for="type in entryTypes"
                :key="type.value"
                variant="outline"
                :aria-pressed="running?.type === type.value"
                :disabled="busy || running?.type === type.value"
                :class="
                    cn(
                        'h-auto min-h-16 flex-col gap-1.5 py-3 text-sm whitespace-normal',
                        running?.type === type.value &&
                            'border-primary bg-primary/10 text-foreground disabled:opacity-100',
                    )
                "
                @click="emit('start', type.value as TimeEntryType)"
            >
                <component
                    :is="icons[type.value as TimeEntryType]"
                    class="size-6!"
                />
                {{ type.label }}
            </Button>
        </div>
        <p v-else-if="canEdit" class="text-sm text-muted-foreground">
            {{
                $t(
                    'The buttons only work on the day of the report. Add the slots by hand.',
                )
            }}
        </p>

        <ol v-if="entries.length" class="divide-y rounded-lg border">
            <li
                v-for="entry in entries"
                :key="entry.id"
                class="flex items-center gap-3 px-3 py-2"
            >
                <component
                    :is="icons[entry.type]"
                    class="size-5 shrink-0 text-muted-foreground"
                    aria-hidden="true"
                />
                <div class="grid min-w-0 flex-1 text-sm">
                    <span class="font-medium">{{ entry.type_label }}</span>
                    <span class="text-muted-foreground tabular-nums">
                        {{ time(entry.started_at) }}–{{
                            time(entry.ended_at)
                        }}
                        · {{ formatDuration(minutesOf(entry)) }}
                    </span>
                    <span
                        v-if="entry.vehicle"
                        class="truncate text-muted-foreground"
                    >
                        {{ entry.vehicle }} ·
                        {{ entry.is_driver ? $t('Driver') : $t('Passenger') }}
                    </span>
                </div>
                <template v-if="canEdit">
                    <Button
                        variant="ghost"
                        size="icon"
                        :aria-label="$t('Correct the slot')"
                        @click="emit('edit', entry)"
                    >
                        <Pencil />
                    </Button>
                    <Button
                        variant="ghost"
                        size="icon"
                        :aria-label="$t('Delete')"
                        :disabled="busy"
                        @click="emit('remove', entry)"
                    >
                        <Trash2 class="text-destructive" />
                    </Button>
                </template>
            </li>
        </ol>

        <ul
            v-if="totals.length > 1"
            class="flex flex-wrap gap-x-4 gap-y-1 text-sm text-muted-foreground"
        >
            <li v-for="item in totals" :key="item.label">
                {{ item.label }}: {{ formatDuration(item.minutes) }}
            </li>
        </ul>

        <div v-if="canEdit">
            <Button variant="outline" @click="emit('add')">
                <Plus />
                {{ $t('Add a slot by hand') }}
            </Button>
        </div>
    </section>
</template>
