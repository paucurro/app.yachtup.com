<script setup lang="ts">
import { computed } from 'vue';
import { cn } from '@/lib/utils';

export type StatusTone = 'neutral' | 'info' | 'success' | 'warning' | 'danger';

/**
 * A status always shows its text: colour alone is never the only signal.
 */
const props = withDefaults(
    defineProps<{
        label: string;
        tone?: StatusTone;
        class?: string;
    }>(),
    { tone: 'neutral', class: undefined },
);

const toneClasses: Record<StatusTone, string> = {
    neutral: 'border-border bg-muted text-foreground',
    info: 'border-info/30 bg-info/10 text-info-foreground',
    success: 'border-success/30 bg-success/10 text-success-foreground',
    warning: 'border-warning/40 bg-warning/15 text-warning-foreground',
    danger: 'border-destructive/30 bg-destructive/10 text-destructive',
};

const dotClasses: Record<StatusTone, string> = {
    neutral: 'bg-muted-foreground',
    info: 'bg-info',
    success: 'bg-success',
    warning: 'bg-warning',
    danger: 'bg-destructive',
};

const classes = computed(() =>
    cn(
        'inline-flex items-center gap-1.5 rounded-full border px-2.5 py-0.5 text-xs font-semibold whitespace-nowrap',
        toneClasses[props.tone],
        props.class,
    ),
);
</script>

<template>
    <span :class="classes">
        <span
            :class="cn('size-2 rounded-full', dotClasses[tone])"
            aria-hidden="true"
        />
        {{ label }}
    </span>
</template>
