<script setup lang="ts">
import { useLocalStorage } from '@vueuse/core';
import { ref, watch } from 'vue';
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
import type { Option } from '@/types';

/**
 * Asked when travel starts. Remembers the last choice on this phone.
 */
const props = defineProps<{
    vehicles: Option<number>[];
}>();

const open = defineModel<boolean>('open', { required: true });
const emit = defineEmits<{
    confirm: [payload: { vehicle_id: number; is_driver: boolean }];
}>();

const last = useLocalStorage<{
    vehicleId: number | null;
    isDriver: boolean | null;
}>('report.travel', { vehicleId: null, isDriver: null });

const vehicleId = ref<number | null>(null);
const isDriver = ref<boolean | null>(null);
const errors = ref<Record<string, string | undefined>>({});

watch(open, (isOpen) => {
    if (isOpen) {
        const known = props.vehicles.some(
            (vehicle) => vehicle.value === last.value.vehicleId,
        );
        vehicleId.value = known ? last.value.vehicleId : null;
        isDriver.value = last.value.isDriver;
        errors.value = {};
    }
});

function confirm() {
    errors.value = {
        vehicle_id: vehicleId.value
            ? undefined
            : 'Choose the vehicle of the travel.',
        is_driver:
            isDriver.value === null ? 'Say whether you drive.' : undefined,
    };

    if (vehicleId.value === null || isDriver.value === null) {
        return;
    }

    last.value = { vehicleId: vehicleId.value, isDriver: isDriver.value };
    emit('confirm', { vehicle_id: vehicleId.value, is_driver: isDriver.value });
    open.value = false;
}
</script>

<template>
    <Dialog v-model:open="open">
        <DialogContent class="sm:max-w-md">
            <DialogHeader>
                <DialogTitle>{{ $t('Start travel') }}</DialogTitle>
                <DialogDescription>
                    {{ $t('Which vehicle are you going in?') }}
                </DialogDescription>
            </DialogHeader>
            <DriverChoice
                v-model:vehicle-id="vehicleId"
                v-model:is-driver="isDriver"
                id-prefix="travel"
                :vehicles="vehicles"
                :errors="{
                    vehicle_id: errors.vehicle_id && $t(errors.vehicle_id),
                    is_driver: errors.is_driver && $t(errors.is_driver),
                }"
            />
            <DialogFooter>
                <Button variant="outline" @click="open = false">
                    {{ $t('Cancel') }}
                </Button>
                <Button size="lg" @click="confirm">
                    {{ $t('Start travel') }}
                </Button>
            </DialogFooter>
        </DialogContent>
    </Dialog>
</template>
