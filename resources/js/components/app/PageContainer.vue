<script setup lang="ts">
import { cn } from '@/lib/utils';

/**
 * Page body. `fill` (for lists) fixes the height to the window on desktop, so the
 * list scrolls inside its own box with the header and filters always in view.
 */
const props = withDefaults(
    defineProps<{
        width?: 'narrow' | 'default' | 'wide' | 'full';
        fill?: boolean;
        class?: string;
    }>(),
    { width: 'default', fill: false, class: undefined },
);

const widths = {
    narrow: 'max-w-3xl',
    default: 'max-w-6xl',
    wide: 'max-w-screen-2xl',
    full: 'max-w-none',
};
</script>

<template>
    <div
        :class="
            cn(
                'mx-auto flex w-full flex-col gap-6 p-4 md:p-6',
                widths[props.width],
                props.fill &&
                    'md:h-[calc(100svh-5rem)] md:min-h-[28rem] md:group-has-data-[collapsible=icon]/sidebar-wrapper:h-[calc(100svh-4rem)]',
                props.class,
            )
        "
    >
        <slot />
    </div>
</template>
