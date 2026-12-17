<script setup lang="ts">
import { Input } from '@/components/ui/input';

const model = defineModel<string>({ required: true });

defineProps<{
    id: string;
    invalid?: boolean;
}>();

const emit = defineEmits<{ change: [] }>();
</script>

<template>
    <div class="flex items-center gap-3">
        <input
            v-model="model"
            type="color"
            class="size-11 shrink-0 cursor-pointer rounded-md border border-input bg-transparent p-1"
            :aria-label="$t('Pick a colour')"
            @change="emit('change')"
        />
        <Input
            :id="id"
            v-model="model"
            class="font-mono uppercase"
            maxlength="7"
            :aria-invalid="invalid"
            @change="emit('change')"
        />
    </div>
</template>
