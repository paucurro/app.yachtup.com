<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import VehicleController from '@/actions/App/Http/Controllers/Catalog/VehicleController';
import FormField from '@/components/app/FormField.vue';
import NativeSelect from '@/components/app/NativeSelect.vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Spinner } from '@/components/ui/spinner';
import type { Option, Vehicle } from '@/types';

const props = defineProps<{
    vehicle: Vehicle | null;
    types: Option<string>[];
}>();

const open = defineModel<boolean>('open', { required: true });

const form = useForm(
    props.vehicle
        ? VehicleController.update(props.vehicle.id)
        : VehicleController.store(),
    {
        name: props.vehicle?.name ?? '',
        plate: props.vehicle?.plate ?? '',
        type: props.vehicle?.type ?? props.types[0]?.value ?? '',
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
                    {{ vehicle ? $t('Edit vehicle') : $t('New vehicle') }}
                </DialogTitle>
            </DialogHeader>

            <form class="grid gap-4" @submit.prevent="submit">
                <FormField
                    :label="$t('Name')"
                    for="vehicle-name"
                    :error="form.errors.name"
                    :hint="$t('For example: Renault Trafic (Palma)')"
                    required
                >
                    <Input
                        id="vehicle-name"
                        v-model="form.name"
                        :aria-invalid="form.invalid('name')"
                        @change="form.validate('name')"
                    />
                </FormField>

                <div class="grid gap-4 sm:grid-cols-2">
                    <FormField
                        :label="$t('Plate')"
                        for="vehicle-plate"
                        :error="form.errors.plate"
                        required
                    >
                        <Input
                            id="vehicle-plate"
                            v-model="form.plate"
                            class="uppercase"
                            :aria-invalid="form.invalid('plate')"
                            @change="form.validate('plate')"
                        />
                    </FormField>

                    <FormField
                        :label="$t('Type')"
                        for="vehicle-type"
                        :error="form.errors.type"
                        required
                    >
                        <NativeSelect
                            id="vehicle-type"
                            v-model="form.type"
                            :options="types"
                            @change="form.validate('type')"
                        />
                    </FormField>
                </div>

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
