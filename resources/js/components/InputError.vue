<script setup lang="ts">
import { CircleAlert } from '@lucide/vue';

defineProps<{
    message?: string;
}>();
</script>

<template>
    <p
        v-if="message"
        role="alert"
        class="flex items-start gap-1.5 text-sm font-medium text-destructive"
    >
        <CircleAlert class="mt-0.5 size-4 shrink-0" aria-hidden="true" />
        <span>{{ message }}</span>
    </p>
</template>
