<script setup lang="ts">
import { Check } from '@lucide/vue';
import type { TechnicianOption } from '@/types';

/**
 * Pick several technicians with big touch targets; each shows its calendar colour.
 */
defineProps<{
    technicians: TechnicianOption[];
    invalid?: boolean;
}>();

const selected = defineModel<number[]>({ required: true });

function toggle(id: number) {
    selected.value = selected.value.includes(id)
        ? selected.value.filter((value) => value !== id)
        : [...selected.value, id];
}
</script>

<template>
    <div
        class="flex flex-wrap gap-2"
        role="group"
        :aria-invalid="invalid || undefined"
    >
        <button
            v-for="technician in technicians"
            :key="technician.value"
            type="button"
            :aria-pressed="selected.includes(technician.value)"
            :class="[
                'inline-flex min-h-11 items-center gap-2 rounded-full border px-3 text-sm font-medium transition-colors focus-visible:ring-[3px] focus-visible:ring-ring/50 focus-visible:outline-none',
                selected.includes(technician.value)
                    ? 'border-primary bg-primary/10 text-foreground'
                    : 'bg-background text-muted-foreground hover:bg-accent',
            ]"
            @click="toggle(technician.value)"
        >
            <span
                class="size-3 shrink-0 rounded-full"
                :style="{ backgroundColor: technician.color ?? '' }"
                aria-hidden="true"
            />
            {{ technician.label }}
            <Check
                v-if="selected.includes(technician.value)"
                class="size-4 text-primary"
                aria-hidden="true"
            />
        </button>
    </div>
</template>
