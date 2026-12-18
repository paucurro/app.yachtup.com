<script setup lang="ts">
import { computed, ref, watch } from 'vue';
import FormField from '@/components/app/FormField.vue';
import NativeSelect from '@/components/app/NativeSelect.vue';
import DriverChoice from '@/components/reports/DriverChoice.vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Spinner } from '@/components/ui/spinner';
import type { Option, TimeEntry, TimeEntryType } from '@/types';

/**
 * Add a slot by hand or correct one. Changes are logged with who and when.
 */
const props = defineProps<{
    entry: TimeEntry | null;
    date: string;
    entryTypes: Option<string>[];
    vehicles: Option<number>[];
    errors: Record<string, string>;
    busy: boolean;
}>();

const open = defineModel<boolean>('open', { required: true });
const emit = defineEmits<{
    save: [payload: Record<string, unknown>];
}>();

const type = ref<TimeEntryType>('trabajo_in_situ');
const start = ref('');
const end = ref('');
const vehicleId = ref<number | null>(null);
const isDriver = ref<boolean | null>(null);

watch(open, (isOpen) => {
    if (!isOpen) {
        return;
    }

    type.value = props.entry?.type ?? 'trabajo_in_situ';
    start.value = props.entry?.started_at.slice(11, 16) ?? '';
    end.value = props.entry?.ended_at?.slice(11, 16) ?? '';
    vehicleId.value = props.entry?.vehicle_id ?? null;
    isDriver.value = props.entry?.is_driver ?? null;
});

const isRunning = computed(() => !!props.entry && !props.entry.ended_at);

function save() {
    emit('save', {
        type: type.value,
        started_at: start.value ? `${props.date}T${start.value}` : '',
        ended_at: end.value ? `${props.date}T${end.value}` : null,
        vehicle_id: type.value === 'desplazamiento' ? vehicleId.value : null,
        is_driver: type.value === 'desplazamiento' ? isDriver.value : null,
    });
}
</script>

<template>
    <Dialog v-model:open="open">
        <DialogContent class="sm:max-w-md">
            <DialogHeader>
                <DialogTitle>
                    {{ entry ? $t('Correct the slot') : $t('Add a slot') }}
                </DialogTitle>
                <DialogDescription>
                    {{
                        $t(
                            'Changes to the hours are recorded with who made them and when.',
                        )
                    }}
                </DialogDescription>
            </DialogHeader>

            <form
                id="time-entry-form"
                class="grid gap-4"
                @submit.prevent="save"
            >
                <FormField
                    :label="$t('Type')"
                    for="entry-type"
                    :error="errors.type"
                    required
                >
                    <NativeSelect
                        id="entry-type"
                        v-model="type"
                        :options="entryTypes"
                    />
                </FormField>
                <div class="grid grid-cols-2 gap-3">
                    <FormField
                        :label="$t('Start')"
                        for="entry-start"
                        :error="errors.started_at"
                        required
                    >
                        <Input
                            id="entry-start"
                            v-model="start"
                            type="time"
                            required
                            :aria-invalid="!!errors.started_at"
                        />
                    </FormField>
                    <FormField
                        :label="$t('End')"
                        for="entry-end"
                        :error="errors.ended_at"
                        :hint="
                            isRunning ? $t('Empty while it runs.') : undefined
                        "
                        :required="!isRunning"
                    >
                        <Input
                            id="entry-end"
                            v-model="end"
                            type="time"
                            :required="!isRunning"
                            :aria-invalid="!!errors.ended_at"
                        />
                    </FormField>
                </div>
                <DriverChoice
                    v-if="type === 'desplazamiento'"
                    v-model:vehicle-id="vehicleId"
                    v-model:is-driver="isDriver"
                    id-prefix="entry"
                    :vehicles="vehicles"
                    :errors="errors"
                />
            </form>

            <DialogFooter>
                <Button variant="outline" @click="open = false">
                    {{ $t('Cancel') }}
                </Button>
                <Button
                    type="submit"
                    form="time-entry-form"
                    size="lg"
                    :disabled="busy"
                >
                    <Spinner v-if="busy" />
                    {{ $t('Save') }}
                </Button>
            </DialogFooter>
        </DialogContent>
    </Dialog>
</template>
