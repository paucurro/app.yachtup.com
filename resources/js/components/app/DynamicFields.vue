<script setup lang="ts">
import FormField from '@/components/app/FormField.vue';
import NativeSelect from '@/components/app/NativeSelect.vue';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Textarea } from '@/components/ui/textarea';
import type { FieldAnswer, FieldDefinition } from '@/types';

/**
 * Renders the report form of a job type from its fields schema.
 * Used by the job type editor (preview) and by the technician's report.
 */
const props = withDefaults(
    defineProps<{
        schema: FieldDefinition[];
        idPrefix: string;
        errors?: Record<string, string | undefined>;
        disabled?: boolean;
    }>(),
    { errors: () => ({}), disabled: false },
);

const answers = defineModel<Record<string, FieldAnswer>>({ required: true });

const emit = defineEmits<{ change: [key: string] }>();

function setAnswer(key: string, value: FieldAnswer) {
    answers.value = { ...answers.value, [key]: value };
    emit('change', key);
}

function textValue(key: string): string {
    const value = answers.value[key];

    return value === null || value === undefined ? '' : String(value);
}

const fieldId = (key: string) => `${props.idPrefix}-${key}`;
</script>

<template>
    <div class="grid gap-4">
        <template v-for="field in schema" :key="field.key">
            <div v-if="field.type === 'casilla'" class="grid gap-1.5">
                <label
                    :for="fieldId(field.key)"
                    class="flex min-h-11 cursor-pointer items-center gap-3 rounded-lg border px-3 py-2 has-[[data-state=checked]]:border-primary has-[[data-state=checked]]:bg-primary/5"
                >
                    <Checkbox
                        :id="fieldId(field.key)"
                        :model-value="answers[field.key] === true"
                        :disabled="disabled"
                        class="size-5"
                        @update:model-value="
                            setAnswer(field.key, $event === true)
                        "
                    />
                    <span class="text-sm font-medium">
                        {{ field.label }}
                        <span v-if="field.required" class="text-destructive"
                            >*</span
                        >
                    </span>
                </label>
                <p
                    v-if="errors[field.key]"
                    class="text-sm text-destructive"
                    role="alert"
                >
                    {{ errors[field.key] }}
                </p>
            </div>

            <FormField
                v-else
                :label="field.label"
                :for="fieldId(field.key)"
                :required="field.required"
                :error="errors[field.key]"
            >
                <Input
                    v-if="field.type === 'numero'"
                    :id="fieldId(field.key)"
                    type="number"
                    inputmode="decimal"
                    step="any"
                    :model-value="textValue(field.key)"
                    :disabled="disabled"
                    :aria-invalid="!!errors[field.key]"
                    @update:model-value="
                        setAnswer(
                            field.key,
                            $event === '' ? null : Number($event),
                        )
                    "
                />
                <NativeSelect
                    v-else-if="field.type === 'selector'"
                    :id="fieldId(field.key)"
                    :model-value="textValue(field.key) || null"
                    :options="
                        (field.options ?? []).map((option) => ({
                            value: option,
                            label: option,
                        }))
                    "
                    :placeholder="$t('Choose…')"
                    :disabled="disabled"
                    :aria-invalid="!!errors[field.key]"
                    @update:model-value="
                        setAnswer(
                            field.key,
                            $event === null ? null : String($event),
                        )
                    "
                />
                <Textarea
                    v-else
                    :id="fieldId(field.key)"
                    rows="2"
                    :model-value="textValue(field.key)"
                    :disabled="disabled"
                    :aria-invalid="!!errors[field.key]"
                    @update:model-value="setAnswer(field.key, String($event))"
                />
            </FormField>
        </template>
    </div>
</template>
