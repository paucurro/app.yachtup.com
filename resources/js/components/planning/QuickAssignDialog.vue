<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import WorkOrderAssignmentController from '@/actions/App/Http/Controllers/Office/WorkOrderAssignmentController';
import WorkOrderLookupController from '@/actions/App/Http/Controllers/Office/WorkOrderLookupController';
import FormField from '@/components/app/FormField.vue';
import RemotePicker from '@/components/app/RemotePicker.vue';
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
import { formatDay } from '@/lib/i18n';
import type { PickerOption } from '@/types';

/**
 * Plan a technician on a job for one day, straight from a calendar cell.
 */
const props = defineProps<{
    userId: number;
    userName: string;
    date: string;
    canForce: boolean;
}>();

const open = defineModel<boolean>('open', { required: true });

const workOrder = ref<PickerOption | null>(null);

const form = useForm({
    user_ids: [props.userId],
    from: props.date,
    to: props.date,
    weekdays_only: false,
    starts_at: '',
    ends_at: '',
    force_reason: '',
});

const { conflicts } = usePlanningCheck(() => ({
    user_ids: [props.userId],
    from: props.date,
    starts_at: form.starts_at || null,
    ends_at: form.ends_at || null,
    work_order_id: workOrder.value?.value ?? null,
}));

const hasBlocking = computed(() => conflicts.value.some((c) => c.blocking));

function submit() {
    if (!workOrder.value) {
        return;
    }

    form.post(WorkOrderAssignmentController.store.url(workOrder.value.value), {
        preserveScroll: true,
        onSuccess: () => (open.value = false),
    });
}
</script>

<template>
    <Dialog v-model:open="open">
        <DialogContent class="max-h-[90svh] overflow-y-auto sm:max-w-lg">
            <DialogHeader>
                <DialogTitle>{{ $t('Plan a job') }}</DialogTitle>
                <DialogDescription>
                    {{ userName }} · {{ formatDay(date) }}
                </DialogDescription>
            </DialogHeader>

            <form class="grid gap-4" @submit.prevent="submit">
                <FormField
                    :label="$t('Job')"
                    for="quick-assign-job"
                    :error="form.errors.user_ids"
                    required
                >
                    <RemotePicker
                        id="quick-assign-job"
                        v-model="workOrder"
                        :url="WorkOrderLookupController.url()"
                        :placeholder="$t('Code, title, boat or client…')"
                    />
                </FormField>

                <div class="grid gap-4 sm:grid-cols-2">
                    <FormField
                        :label="$t('Start time')"
                        for="quick-assign-starts-at"
                        :error="form.errors.starts_at"
                        :hint="$t('Optional')"
                    >
                        <Input
                            id="quick-assign-starts-at"
                            v-model="form.starts_at"
                            type="time"
                            step="900"
                        />
                    </FormField>
                    <FormField
                        :label="$t('End time')"
                        for="quick-assign-ends-at"
                        :error="form.errors.ends_at"
                        :hint="$t('Optional')"
                    >
                        <Input
                            id="quick-assign-ends-at"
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
                    for="quick-assign-force-reason"
                    :error="form.errors.force_reason"
                    required
                >
                    <Textarea
                        id="quick-assign-force-reason"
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
                            form.processing ||
                            !workOrder ||
                            (hasBlocking && !canForce)
                        "
                    >
                        <Spinner v-if="form.processing" />
                        {{ $t('Plan') }}
                    </Button>
                </DialogFooter>
            </form>
        </DialogContent>
    </Dialog>
</template>
