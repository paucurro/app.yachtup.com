<script setup lang="ts">
import { ChevronDown } from '@lucide/vue';
import type { HTMLAttributes } from 'vue';
import { cn } from '@/lib/utils';
import type { Option } from '@/types';

/**
 * Native <select>: on phones it opens the OS picker, which is easier with gloves or wet hands.
 */
defineOptions({ inheritAttrs: false });

const model = defineModel<string | number | null>();

const props = defineProps<{
    options: Option[];
    placeholder?: string;
    class?: HTMLAttributes['class'];
}>();
</script>

<template>
    <div :class="cn('relative', props.class)">
        <select
            v-model="model"
            v-bind="$attrs"
            class="h-9 w-full min-w-0 appearance-none rounded-md border border-input bg-transparent py-1 pr-9 pl-3 text-base shadow-xs transition-[color,box-shadow] outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 disabled:cursor-not-allowed disabled:opacity-50 aria-invalid:border-destructive aria-invalid:ring-destructive/20 md:text-sm dark:bg-input/30 pointer-coarse:h-11"
        >
            <option v-if="placeholder !== undefined" :value="null">
                {{ placeholder }}
            </option>
            <option
                v-for="option in options"
                :key="option.value"
                :value="option.value"
            >
                {{ option.label }}
            </option>
        </select>
        <ChevronDown
            class="pointer-events-none absolute top-1/2 right-3 size-4 -translate-y-1/2 text-muted-foreground"
            aria-hidden="true"
        />
    </div>
</template>
