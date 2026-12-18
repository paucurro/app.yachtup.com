<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import HolidayController from '@/actions/App/Http/Controllers/Catalog/HolidayController';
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
import { Spinner } from '@/components/ui/spinner';
import type { Holiday, HolidayScope, Option } from '@/types';

const props = defineProps<{
    holiday: Holiday | null;
    scopes: Option<string>[];
    year: string;
}>();

const open = defineModel<boolean>('open', { required: true });

const form = useForm(
    props.holiday
        ? HolidayController.update(props.holiday.id)
        : HolidayController.store(),
    {
        date: props.holiday?.date ?? `${props.year}-01-01`,
        name: props.holiday?.name ?? '',
        scope: (props.holiday?.scope ?? 'nacional') as HolidayScope,
        locality: props.holiday?.locality ?? '',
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
                    {{ holiday ? $t('Edit holiday') : $t('New holiday') }}
                </DialogTitle>
                <DialogDescription>
                    {{
                        $t(
                            'Shown on the calendar. Planning on a holiday gives a warning.',
                        )
                    }}
                </DialogDescription>
            </DialogHeader>

            <form class="grid gap-4" @submit.prevent="submit">
                <FormField
                    :label="$t('Date')"
                    for="holiday-date"
                    :error="form.errors.date"
                    required
                >
                    <Input
                        id="holiday-date"
                        v-model="form.date"
                        type="date"
                        :aria-invalid="form.invalid('date')"
                        @change="form.validate('date')"
                    />
                </FormField>

                <FormField
                    :label="$t('Name')"
                    for="holiday-name"
                    :error="form.errors.name"
                    required
                >
                    <Input
                        id="holiday-name"
                        v-model="form.name"
                        autocomplete="off"
                        :aria-invalid="form.invalid('name')"
                        @change="form.validate('name')"
                    />
                </FormField>

                <FormField
                    :label="$t('Scope')"
                    for="holiday-scope"
                    :error="form.errors.scope"
                    required
                >
                    <NativeSelect
                        id="holiday-scope"
                        v-model="form.scope"
                        :options="scopes"
                    />
                </FormField>

                <FormField
                    v-if="form.scope === 'local'"
                    :label="$t('Municipality')"
                    for="holiday-locality"
                    :error="form.errors.locality"
                    required
                >
                    <Input
                        id="holiday-locality"
                        v-model="form.locality"
                        :aria-invalid="form.invalid('locality')"
                        @change="form.validate('locality')"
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
