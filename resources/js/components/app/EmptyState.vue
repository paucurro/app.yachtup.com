<script setup lang="ts">
import { Inbox } from '@lucide/vue';
import type { LucideIcon } from '@lucide/vue';

withDefaults(
    defineProps<{
        title: string;
        description?: string;
        icon?: LucideIcon;
    }>(),
    { description: undefined, icon: () => Inbox },
);
</script>

<template>
    <div
        class="flex flex-col items-center gap-3 rounded-xl border border-dashed p-8 text-center"
    >
        <component
            :is="icon"
            class="size-10 text-muted-foreground"
            aria-hidden="true"
        />
        <p class="font-medium">{{ title }}</p>
        <p v-if="description" class="max-w-sm text-sm text-muted-foreground">
            {{ description }}
        </p>
        <slot />
    </div>
</template>
