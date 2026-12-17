<script setup lang="ts">
import { CircleCheck } from '@lucide/vue';

defineProps<{
    message: string;
}>();
</script>

<template>
    <div
        role="status"
        class="flex items-start gap-2 rounded-lg border border-success/30 bg-success/10 px-3 py-2 text-sm font-medium text-success-foreground"
    >
        <CircleCheck class="mt-0.5 size-4 shrink-0" aria-hidden="true" />
        <span>{{ message }}</span>
    </div>
</template>
