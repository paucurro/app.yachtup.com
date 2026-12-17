<script setup lang="ts">
import { cn } from '@/lib/utils';

const props = withDefaults(
    defineProps<{ width?: 'narrow' | 'default' | 'wide'; class?: string }>(),
    { width: 'default', class: undefined },
);

const widths = {
    narrow: 'max-w-3xl',
    default: 'max-w-6xl',
    wide: 'max-w-screen-2xl',
};
</script>

<template>
    <div
        :class="
            cn(
                'mx-auto flex w-full flex-col gap-6 p-4 md:p-6',
                widths[props.width],
                props.class,
            )
        "
    >
        <slot />
    </div>
</template>
