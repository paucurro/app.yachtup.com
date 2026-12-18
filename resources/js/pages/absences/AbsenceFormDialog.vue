<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { watch } from 'vue';
import AbsenceController from '@/actions/App/Http/Controllers/Office/AbsenceController';
import FormField from '@/components/app/FormField.vue';
import NativeSelect from '@/components/app/NativeSelect.vue';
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
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { Switch } from '@/components/ui/switch';
import { Textarea } from '@/components/ui/textarea';
import { todayInMadrid } from '@/lib/i18n';
import type { Absence, AbsenceTypeOption, TechnicianOption } from '@/types';

const props = defineProps<{
    absence: Absence | null;
    technicians: TechnicianOption[];
    types: AbsenceTypeOption[];
}>();

const open = defineModel<boolean>('open', { required: true });

const today = todayInMadrid();

const form = useForm(
    props.absence
        ? AbsenceController.update(props.absence.id)
        : AbsenceController.store(),
    {
        user_id: props.absence?.user_id ?? null,
        absence_type_id: props.absence?.absence_type_id ?? null,
        starts_on: props.absence?.starts_on ?? today,
        ends_on: props.absence?.ends_on ?? today,
        half_day: props.absence?.half_day ?? false,
        notes: props.absence?.notes ?? '',
    },
);

// A half day is a single day; an end before the start follows the start.
watch(
    () => [form.starts_on, form.half_day] as const,
    ([startsOn, halfDay]) => {
        if (halfDay || form.ends_on < startsOn) {
            form.ends_on = startsOn;
        }
    },
);

function submit() {
    form.submit({
        preserveScroll: true,
        onSuccess: () => (open.value = false),
    });
}
</script>

<template>
    <Dialog v-model:open="open">
        <DialogContent class="sm:max-w-lg">
            <DialogHeader>
                <DialogTitle>
                    {{ absence ? $t('Edit absence') : $t('New absence') }}
                </DialogTitle>
                <DialogDescription>
                    {{
                        $t(
                            'Jobs already planned on those days are listed afterwards so you can move them.',
                        )
                    }}
                </DialogDescription>
            </DialogHeader>

            <form class="grid gap-4" @submit.prevent="submit">
                <FormField
                    :label="$t('Technician')"
                    for="absence-user"
                    :error="form.errors.user_id"
                    required
                >
                    <NativeSelect
                        id="absence-user"
                        v-model="form.user_id"
                        :options="technicians"
                        :placeholder="$t('Choose…')"
                        :aria-invalid="form.invalid('user_id')"
                        @change="form.validate('user_id')"
                    />
                </FormField>

                <FormField
                    :label="$t('Absence type')"
                    for="absence-type"
                    :error="form.errors.absence_type_id"
                    required
                >
                    <NativeSelect
                        id="absence-type"
                        v-model="form.absence_type_id"
                        :options="types"
                        :placeholder="$t('Choose…')"
                        :aria-invalid="form.invalid('absence_type_id')"
                        @change="form.validate('absence_type_id')"
                    />
                </FormField>

                <div
                    class="flex items-center justify-between gap-4 rounded-lg border p-3"
                >
                    <Label for="absence-half-day">{{ $t('Half day') }}</Label>
                    <Switch id="absence-half-day" v-model="form.half_day" />
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <FormField
                        :label="form.half_day ? $t('Day') : $t('From')"
                        for="absence-starts-on"
                        :error="form.errors.starts_on"
                        required
                    >
                        <Input
                            id="absence-starts-on"
                            v-model="form.starts_on"
                            type="date"
                            :aria-invalid="form.invalid('starts_on')"
                        />
                    </FormField>
                    <FormField
                        v-if="!form.half_day"
                        :label="$t('To')"
                        for="absence-ends-on"
                        :error="form.errors.ends_on"
                        required
                    >
                        <Input
                            id="absence-ends-on"
                            v-model="form.ends_on"
                            type="date"
                            :min="form.starts_on"
                            :aria-invalid="form.invalid('ends_on')"
                        />
                    </FormField>
                </div>

                <FormField
                    :label="$t('Notes')"
                    for="absence-notes"
                    :error="form.errors.notes"
                >
                    <Textarea
                        id="absence-notes"
                        v-model="form.notes"
                        rows="2"
                    />
                </FormField>

                <DialogFooter>
                    <Button
                        type="button"
                        variant="outline"
                        @click="open = false"
                    >
                        {{ $t('Cancel') }}
                    </Button>
                    <Button type="submit" :disabled="form.processing">
                        <Spinner v-if="form.processing" />
                        {{ $t('Save') }}
                    </Button>
                </DialogFooter>
            </form>
        </DialogContent>
    </Dialog>
</template>
