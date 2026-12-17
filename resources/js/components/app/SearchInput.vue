<script setup lang="ts">
import { Search, X } from '@lucide/vue';
import { Input } from '@/components/ui/input';

const model = defineModel<string>({ default: '' });

defineProps<{
    placeholder?: string;
}>();
</script>

<template>
    <div class="relative w-full sm:max-w-xs">
        <Search
            class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground"
            aria-hidden="true"
        />
        <Input
            v-model="model"
            type="search"
            class="pr-10 pl-9"
            :placeholder="placeholder ?? $t('Search')"
            :aria-label="placeholder ?? $t('Search')"
        />
        <button
            v-if="model"
            type="button"
            class="absolute inset-y-0 right-0 flex w-10 items-center justify-center text-muted-foreground hover:text-foreground"
            :aria-label="$t('Clear search')"
            @click="model = ''"
        >
            <X class="size-4" />
        </button>
    </div>
</template>
