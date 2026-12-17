<script setup lang="ts">
import { Link, useForm } from '@inertiajs/vue3';
import { ArrowDown, ArrowUp, Plus, Trash2 } from '@lucide/vue';
import { computed, ref } from 'vue';
import WorkOrderTypeController from '@/actions/App/Http/Controllers/Catalog/WorkOrderTypeController';
import ColorInput from '@/components/app/ColorInput.vue';
import DynamicFields from '@/components/app/DynamicFields.vue';
import FormField from '@/components/app/FormField.vue';
import NativeSelect from '@/components/app/NativeSelect.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { RadioGroup, RadioGroupItem } from '@/components/ui/radio-group';
import { Spinner } from '@/components/ui/spinner';
import { Switch } from '@/components/ui/switch';
import { Textarea } from '@/components/ui/textarea';
import { index } from '@/routes/work-order-types';
import type {
    FieldAnswer,
    FieldDefinition,
    FieldType,
    Option,
    WorkOrderType,
    WorkOrderTypeMode,
} from '@/types';

const props = defineProps<{
    workOrderType?: WorkOrderType;
    modes: Option<string>[];
    fieldTypes: Option<string>[];
}>();

type EditableField = {
    uid: string;
    key: string | null;
    label: string;
    type: FieldType;
    required: boolean;
    options: string[];
};

let nextUid = 0;
const uid = () => `new-${++nextUid}`;

const form = useForm(
    props.workOrderType
        ? WorkOrderTypeController.update(props.workOrderType.id)
        : WorkOrderTypeController.store(),
    {
        name: props.workOrderType?.name ?? '',
        color: props.workOrderType?.color ?? '#2563eb',
        mode: (props.workOrderType?.mode ?? 'campos') as WorkOrderTypeMode,
        active: props.workOrderType?.active ?? true,
        fields: (props.workOrderType?.fields_schema ?? []).map(
            (field): EditableField => ({
                uid: field.key,
                key: field.key,
                label: field.label,
                type: field.type,
                required: field.required,
                options: field.options ?? [],
            }),
        ),
    },
);

const modeDescriptions: Record<WorkOrderTypeMode, string> = {
    campos: 'The technician answers the fields you define here.',
    texto_libre: 'The technician describes the work done in their own words.',
};

function addField() {
    form.fields.push({
        uid: uid(),
        key: null,
        label: '',
        type: 'texto',
        required: false,
        options: [],
    });
}

function moveField(position: number, offset: -1 | 1) {
    const target = position + offset;
    const [field] = form.fields.splice(position, 1);
    form.fields.splice(target, 0, field);
}

function setOptions(field: EditableField, text: string | number) {
    field.options = String(text).split('\n');
}

function error(key: string): string | undefined {
    return (form.errors as Record<string, string | undefined>)[key];
}

/** Selector errors can come from the list or from one option (repeated, too long). */
function optionsError(position: number): string | undefined {
    const prefix = `fields.${position}.options`;
    const errors = form.errors as Record<string, string | undefined>;

    return (
        errors[prefix] ??
        Object.entries(errors).find(([key]) =>
            key.startsWith(`${prefix}.`),
        )?.[1]
    );
}

const previewSchema = computed<FieldDefinition[]>(() =>
    form.fields
        .filter((field) => field.label.trim() !== '')
        .map((field) => ({
            key: field.uid,
            label: field.label,
            type: field.type,
            required: field.required,
            options: field.options.filter((option) => option.trim() !== ''),
        })),
);

const previewAnswers = ref<Record<string, FieldAnswer>>({});

function submit() {
    form.submit({ preserveScroll: true });
}
</script>

<template>
    <form
        class="grid items-start gap-6 lg:grid-cols-[minmax(0,1fr)_22rem]"
        @submit.prevent="submit"
    >
        <div class="grid gap-6">
            <section class="grid gap-4 rounded-xl border bg-card p-4 md:p-6">
                <div class="grid gap-4 sm:grid-cols-[1fr_auto]">
                    <FormField
                        :label="$t('Name')"
                        for="type-name"
                        :error="form.errors.name"
                        required
                    >
                        <Input
                            id="type-name"
                            v-model="form.name"
                            :placeholder="$t('e.g. Engine service')"
                            :aria-invalid="form.invalid('name')"
                            @change="form.validate('name')"
                        />
                    </FormField>
                    <FormField
                        :label="$t('Colour')"
                        for="type-color"
                        :error="form.errors.color"
                        required
                    >
                        <ColorInput
                            id="type-color"
                            v-model="form.color"
                            :invalid="form.invalid('color')"
                            @change="form.validate('color')"
                        />
                    </FormField>
                </div>

                <fieldset class="grid gap-2">
                    <legend class="mb-2 text-sm font-medium">
                        {{ $t('Report') }}
                    </legend>
                    <RadioGroup
                        v-model="form.mode"
                        class="grid gap-3 sm:grid-cols-2"
                    >
                        <Label
                            v-for="mode in modes"
                            :key="mode.value"
                            :for="`type-mode-${mode.value}`"
                            class="flex cursor-pointer items-start gap-3 rounded-lg border p-3 font-normal has-[[data-state=checked]]:border-primary has-[[data-state=checked]]:bg-primary/5"
                        >
                            <RadioGroupItem
                                :id="`type-mode-${mode.value}`"
                                :value="mode.value"
                                class="mt-0.5"
                            />
                            <span class="grid gap-1">
                                <span class="font-medium">{{
                                    mode.label
                                }}</span>
                                <span class="text-sm text-muted-foreground">{{
                                    $t(
                                        modeDescriptions[
                                            mode.value as WorkOrderTypeMode
                                        ],
                                    )
                                }}</span>
                            </span>
                        </Label>
                    </RadioGroup>
                    <InputError :message="form.errors.mode" />
                </fieldset>

                <div
                    class="flex items-center justify-between gap-4 rounded-lg border p-3"
                >
                    <div class="space-y-1">
                        <Label for="type-active">{{ $t('Active') }}</Label>
                        <p class="text-sm text-muted-foreground">
                            {{
                                $t(
                                    'Inactive types are kept for old jobs but can not be chosen for new ones.',
                                )
                            }}
                        </p>
                    </div>
                    <Switch id="type-active" v-model="form.active" />
                </div>
            </section>

            <section
                v-if="form.mode === 'campos'"
                class="grid gap-4 rounded-xl border bg-card p-4 md:p-6"
            >
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h2 class="text-lg font-semibold">
                            {{ $t('Report fields') }}
                        </h2>
                        <p class="text-sm text-muted-foreground">
                            {{
                                $t(
                                    'Renaming a field keeps the answers already saved.',
                                )
                            }}
                        </p>
                    </div>
                    <Button type="button" variant="outline" @click="addField">
                        <Plus />
                        {{ $t('Add field') }}
                    </Button>
                </div>

                <InputError :message="form.errors.fields" />

                <ol class="grid gap-3">
                    <li
                        v-for="(field, i) in form.fields"
                        :key="field.uid"
                        class="grid gap-3 rounded-lg border p-3"
                    >
                        <div class="flex items-center gap-2">
                            <span
                                class="flex size-7 shrink-0 items-center justify-center rounded-full bg-muted text-xs font-medium"
                                >{{ i + 1 }}</span
                            >
                            <span class="flex-1" />
                            <Button
                                type="button"
                                variant="ghost"
                                size="icon"
                                :disabled="i === 0"
                                :aria-label="$t('Move up')"
                                @click="moveField(i, -1)"
                            >
                                <ArrowUp />
                            </Button>
                            <Button
                                type="button"
                                variant="ghost"
                                size="icon"
                                :disabled="i === form.fields.length - 1"
                                :aria-label="$t('Move down')"
                                @click="moveField(i, 1)"
                            >
                                <ArrowDown />
                            </Button>
                            <Button
                                type="button"
                                variant="ghost"
                                size="icon"
                                :aria-label="$t('Remove field')"
                                @click="form.fields.splice(i, 1)"
                            >
                                <Trash2 class="text-destructive" />
                            </Button>
                        </div>

                        <div class="grid gap-3 sm:grid-cols-[1fr_12rem]">
                            <FormField
                                :label="$t('Field name')"
                                :for="`field-${field.uid}-label`"
                                :error="error(`fields.${i}.label`)"
                                required
                            >
                                <Input
                                    :id="`field-${field.uid}-label`"
                                    v-model="field.label"
                                    :placeholder="$t('e.g. Engine hours')"
                                />
                            </FormField>
                            <FormField
                                :label="$t('Type')"
                                :for="`field-${field.uid}-type`"
                                :error="error(`fields.${i}.type`)"
                                required
                            >
                                <NativeSelect
                                    :id="`field-${field.uid}-type`"
                                    v-model="field.type"
                                    :options="fieldTypes"
                                />
                            </FormField>
                        </div>

                        <FormField
                            v-if="field.type === 'selector'"
                            :label="$t('Options')"
                            :for="`field-${field.uid}-options`"
                            :error="optionsError(i)"
                            :hint="$t('One per line. At least two.')"
                            required
                        >
                            <Textarea
                                :id="`field-${field.uid}-options`"
                                :model-value="field.options.join('\n')"
                                rows="3"
                                @update:model-value="setOptions(field, $event)"
                            />
                        </FormField>

                        <label
                            :for="`field-${field.uid}-required`"
                            class="flex min-h-11 cursor-pointer items-center justify-between gap-3 text-sm"
                        >
                            {{ $t('Required in the report') }}
                            <Switch
                                :id="`field-${field.uid}-required`"
                                v-model="field.required"
                            />
                        </label>
                    </li>
                </ol>

                <Button
                    v-if="form.fields.length > 2"
                    type="button"
                    variant="outline"
                    class="justify-self-start"
                    @click="addField"
                >
                    <Plus />
                    {{ $t('Add field') }}
                </Button>
            </section>

            <div class="flex flex-wrap justify-end gap-3">
                <Button variant="outline" as-child>
                    <Link :href="index()">{{ $t('Cancel') }}</Link>
                </Button>
                <Button type="submit" size="lg" :disabled="form.processing">
                    <Spinner v-if="form.processing" />
                    {{ $t('Save') }}
                </Button>
            </div>
        </div>

        <aside
            class="grid gap-4 rounded-xl border border-dashed bg-muted/40 p-4 lg:sticky lg:top-4"
            :aria-label="$t('Preview')"
        >
            <div>
                <h2 class="font-semibold">{{ $t('Preview') }}</h2>
                <p class="text-sm text-muted-foreground">
                    {{ $t('What the technician will see in the report.') }}
                </p>
            </div>

            <div class="rounded-lg border bg-background p-4">
                <FormField
                    v-if="form.mode === 'texto_libre'"
                    :label="$t('Work done')"
                    for="preview-free-text"
                >
                    <Textarea id="preview-free-text" rows="5" />
                </FormField>
                <p
                    v-else-if="previewSchema.length === 0"
                    class="text-sm text-muted-foreground"
                >
                    {{ $t('Add a field to see it here.') }}
                </p>
                <DynamicFields
                    v-else
                    v-model="previewAnswers"
                    :schema="previewSchema"
                    id-prefix="preview"
                />
            </div>
        </aside>
    </form>
</template>
