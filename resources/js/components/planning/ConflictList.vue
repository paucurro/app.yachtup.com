<script setup lang="ts">
import { Ban, CircleAlert, Info } from '@lucide/vue';
import { computed } from 'vue';
import type { PlanningConflict } from '@/types';

/**
 * Planning clashes, each with an icon and a word (never colour alone): what blocks
 * first, then the warnings.
 */
const props = defineProps<{
    conflicts: PlanningConflict[];
}>();

const sorted = computed(() =>
    [...props.conflicts].sort(
        (a, b) =>
            Number(b.blocking) - Number(a.blocking) ||
            a.date.localeCompare(b.date),
    ),
);
</script>

<template>
    <ul
        v-if="sorted.length"
        class="grid max-h-56 gap-1.5 overflow-y-auto rounded-lg border p-2 text-sm"
        aria-live="polite"
    >
        <li
            v-for="(conflict, index) in sorted"
            :key="index"
            :class="[
                'flex items-start gap-2 rounded-md px-2 py-1.5',
                conflict.blocking
                    ? 'bg-destructive/10 text-destructive'
                    : conflict.kind === 'duplicate'
                      ? 'bg-muted text-muted-foreground'
                      : 'bg-warning/15 text-warning-foreground',
            ]"
        >
            <Ban
                v-if="conflict.blocking"
                class="mt-0.5 size-4 shrink-0"
                aria-hidden="true"
            />
            <Info
                v-else-if="conflict.kind === 'duplicate'"
                class="mt-0.5 size-4 shrink-0"
                aria-hidden="true"
            />
            <CircleAlert
                v-else
                class="mt-0.5 size-4 shrink-0"
                aria-hidden="true"
            />
            <span>
                <strong class="font-semibold">{{
                    conflict.blocking
                        ? $t('Blocks')
                        : conflict.kind === 'duplicate'
                          ? $t('Already planned')
                          : $t('Warning')
                }}</strong>
                · {{ conflict.message }}
            </span>
        </li>
    </ul>
</template>
