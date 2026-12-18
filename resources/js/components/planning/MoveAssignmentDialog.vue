<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { computed } from 'vue';
import WorkOrderAssignmentController from '@/actions/App/Http/Controllers/Office/WorkOrderAssignmentController';
import FormField from '@/components/app/FormField.vue';
import NativeSelect from '@/components/app/NativeSelect.vue';
import ConflictList from '@/components/planning/ConflictList.vue';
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
import { Textarea } from '@/components/ui/textarea';
import { usePlanningCheck } from '@/composables/usePlanningCheck';
import type { TechnicianOption, WorkOrderAssignment } from '@/types';

/**
 * Reassign one day to another technician, postpone it, or change its hours.
 */
const props = defineProps<{
    assignment: WorkOrderAssignment;
    technicians: TechnicianOption[];
    canForce: boolean;
    title?: string;
}>();

const open = defineModel<boolean>('open', { required: true });

const form = useForm(
    WorkOrderAssignmentController.update(props.assignment.id),
    {
        user_id: props.assignment.user_id,
        date: props.assignment.date,
        starts_at: props.assignment.starts_at ?? '',
        ends_at: props.assignment.ends_at ?? '',
        force_reason: '',
    },
);

const { conflicts } = usePlanningCheck(() => ({
    user_ids: form.user_id ? [form.user_id] : [],
    from: form.date,
    starts_at: form.starts_at || null,
    ends_at: form.ends_at || null,
    work_order_id: props.assignment.work_order_id,
    assignment_id: props.assignment.id,
}));

const hasBlocking = computed(() => conflicts.value.some((c) => c.blocking));

function submit() {
    form.submit({
        preserveScroll: true,
        onSuccess: () => (open.value = false),
    });
}
</script>

<template>
    <Dialog v-model:open="open">
        <DialogContent class="max-h-[90svh] overflow-y-auto sm:max-w-lg">
            <DialogHeader>
                <DialogTitle>{{ title ?? $t('Change planning') }}</DialogTitle>
                <DialogDescription>
                    {{
                        $t(
                            'Reassign it to another technician or move it to another day.',
                        )
                    }}
                </DialogDescription>
            </DialogHeader>

            <form class="grid gap-4" @submit.prevent="submit">
                <FormField
                    :label="$t('Technician')"
                    for="move-user"
                    :error="form.errors.user_id"
                    required
                >
                    <NativeSelect
                        id="move-user"
                        v-model="form.user_id"
                        :options="technicians"
                    />
                </FormField>

                <FormField
                    :label="$t('Day')"
                    for="move-date"
                    :error="form.errors.date"
                    required
                >
                    <Input id="move-date" v-model="form.date" type="date" />
                </FormField>

                <div class="grid gap-4 sm:grid-cols-2">
                    <FormField
                        :label="$t('Start time')"
                        for="move-starts-at"
                        :error="form.errors.starts_at"
                    >
                        <Input
                            id="move-starts-at"
                            v-model="form.starts_at"
                            type="time"
                            step="900"
                        />
                    </FormField>
                    <FormField
                        :label="$t('End time')"
                        for="move-ends-at"
                        :error="form.errors.ends_at"
                    >
                        <Input
                            id="move-ends-at"
                            v-model="form.ends_at"
                            type="time"
                            step="900"
                        />
                    </FormField>
                </div>

                <ConflictList :conflicts="conflicts" />

                <FormField
                    v-if="hasBlocking && canForce"
                    :label="$t('Reason to plan over the absence')"
                    for="move-force-reason"
                    :error="form.errors.force_reason"
                    required
                >
                    <Textarea
                        id="move-force-reason"
                        v-model="form.force_reason"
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
                    <Button
                        type="submit"
                        :disabled="
                            form.processing || (hasBlocking && !canForce)
                        "
                    >
                        <Spinner v-if="form.processing" />
                        {{ $t('Save') }}
                    </Button>
                </DialogFooter>
            </form>
        </DialogContent>
    </Dialog>
</template>
