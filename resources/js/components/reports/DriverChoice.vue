<script setup lang="ts">
import FormField from '@/components/app/FormField.vue';
import NativeSelect from '@/components/app/NativeSelect.vue';
import type { Option } from '@/types';

/**
 * Vehicle and "who drives" of a travel slot. Both are required.
 */
defineProps<{
    vehicles: Option<number>[];
    idPrefix: string;
    errors?: Record<string, string | undefined>;
}>();

const vehicleId = defineModel<number | null>('vehicleId', { required: true });
const isDriver = defineModel<boolean | null>('isDriver', { required: true });
</script>

<template>
    <div class="grid gap-4">
        <FormField
            :label="$t('Vehicle')"
            :for="`${idPrefix}-vehicle`"
            :error="errors?.vehicle_id"
            required
        >
            <NativeSelect
                :id="`${idPrefix}-vehicle`"
                v-model="vehicleId"
                :options="vehicles"
                :placeholder="$t('Choose a vehicle')"
                :aria-invalid="!!errors?.vehicle_id"
            />
        </FormField>
        <fieldset class="grid gap-2">
            <legend class="mb-2 text-sm font-medium">
                {{ $t('Who drives?') }}
                <span class="text-destructive" aria-hidden="true">*</span>
            </legend>
            <div class="grid grid-cols-2 gap-2">
                <label
                    v-for="choice in [
                        { value: true, label: $t('I drive') },
                        { value: false, label: $t('I am a passenger') },
                    ]"
                    :key="String(choice.value)"
                    class="flex min-h-11 cursor-pointer items-center gap-2 rounded-lg border px-3 py-2 text-sm font-medium has-checked:border-primary has-checked:bg-primary/5"
                >
                    <input
                        v-model="isDriver"
                        type="radio"
                        :name="`${idPrefix}-driver`"
                        :value="choice.value"
                        class="size-4 accent-primary"
                    />
                    {{ choice.label }}
                </label>
            </div>
            <p v-if="errors?.is_driver" class="text-sm text-destructive">
                {{ errors.is_driver }}
            </p>
        </fieldset>
    </div>
</template>
