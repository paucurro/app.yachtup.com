<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { computed } from 'vue';
import WorkOrderAssignmentController from '@/actions/App/Http/Controllers/Office/WorkOrderAssignmentController';
import FormField from '@/components/app/FormField.vue';
import ConflictList from '@/components/planning/ConflictList.vue';
import TechnicianToggleList from '@/components/planning/TechnicianToggleList.vue';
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
import { usePlanningCheck } from '@/composables/usePlanningCheck';
import { todayInMadrid } from '@/lib/i18n';
import type { TechnicianOption } from '@/types';

/**
 * Plan one or more technicians on a job for a span of days. Clashes are shown live;
 * a blocking absence can only be overridden by an admin, with a reason.
 */
const props = withDefaults(
    defineProps<{
        workOrderId: number;
        technicians: TechnicianOption[];
        canForce: boolean;
        date?: string;
        userIds?: number[];
    }>(),
    { date: undefined, userIds: () => [] },
);

const open = defineModel<boolean>('open', { required: true });

const start = props.date ?? todayInMadrid();

const form = useForm(WorkOrderAssignmentController.store(props.workOrderId), {
    user_ids: [...props.userIds] as number[],
    from: start,
    to: start,
    weekdays_only: true,
    starts_at: '',
    ends_at: '',
    force_reason: '',
});

const { conflicts, days } = usePlanningCheck(() => ({
    user_ids: form.user_ids,
    from: form.from,
    to: form.to < form.from ? form.from : form.to,
    weekdays_only: form.weekdays_only,
    starts_at: form.starts_at || null,
    ends_at: form.ends_at || null,
    work_order_id: props.workOrderId,
}));

const hasBlocking = computed(() => conflicts.value.some((c) => c.blocking));
const multipleDays = computed(() => form.to > form.from);

function submit() {
    form.transform((data) => ({
        ...data,
        to: data.to < data.from ? data.from : data.to,
    })).submit({
        preserveScroll: true,
        onSuccess: () => (open.value = false),
    });
}
</script>

<template>
    <Dialog v-model:open="open">
        <DialogContent class="max-h-[90svh] overflow-y-auto sm:max-w-xl">
            <DialogHeader>
                <DialogTitle>{{ $t('Plan technicians') }}</DialogTitle>
                <DialogDescription>
                    {{
                        $t(
                            'One assignment per technician and day; each one gets its own report.',
                        )
                    }}
                </DialogDescription>
            </DialogHeader>

            <form class="grid gap-4" @submit.prevent="submit">
                <FormField
                    :label="$t('Technicians')"
                    for="assign-technicians"
                    :error="form.errors.user_ids"
                    required
                >
                    <TechnicianToggleList
                        id="assign-technicians"
                        v-model="form.user_ids"
                        :technicians="technicians"
                        :invalid="!!form.errors.user_ids"
                    />
                </FormField>

                <div class="grid gap-4 sm:grid-cols-2">
                    <FormField
                        :label="$t('From')"
                        for="assign-from"
                        :error="form.errors.from"
                        required
                    >
                        <Input
                            id="assign-from"
                            v-model="form.from"
                            type="date"
                        />
                    </FormField>
                    <FormField
                        :label="$t('To')"
                        for="assign-to"
                        :error="form.errors.to"
                        required
                    >
                        <Input
                            id="assign-to"
                            v-model="form.to"
                            type="date"
                            :min="form.from"
                        />
                    </FormField>
                </div>

                <div
                    v-if="multipleDays"
                    class="flex items-center justify-between gap-4 rounded-lg border p-3"
                >
                    <Label for="assign-weekdays">{{
                        $t('Skip Saturdays and Sundays')
                    }}</Label>
                    <Switch id="assign-weekdays" v-model="form.weekdays_only" />
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <FormField
                        :label="$t('Start time')"
                        for="assign-starts-at"
                        :error="form.errors.starts_at"
                        :hint="$t('Optional')"
                    >
                        <Input
                            id="assign-starts-at"
                            v-model="form.starts_at"
                            type="time"
                            step="900"
                        />
                    </FormField>
                    <FormField
                        :label="$t('End time')"
                        for="assign-ends-at"
                        :error="form.errors.ends_at"
                        :hint="$t('Optional')"
                    >
                        <Input
                            id="assign-ends-at"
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
                    for="assign-force-reason"
                    :error="form.errors.force_reason"
                    required
                >
                    <Textarea
                        id="assign-force-reason"
                        v-model="form.force_reason"
                        rows="2"
                    />
                </FormField>

                <DialogFooter class="items-center gap-3">
                    <p
                        v-if="form.user_ids.length && days"
                        class="mr-auto text-sm text-muted-foreground"
                    >
                        {{
                            $t(':days days × :people technicians', {
                                days,
                                people: form.user_ids.length,
                            })
                        }}
                    </p>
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
                            !form.user_ids.length ||
                            (hasBlocking && !canForce)
                        "
                    >
                        <Spinner v-if="form.processing" />
                        {{
                            hasBlocking && canForce
                                ? $t('Force and plan')
                                : $t('Plan')
                        }}
                    </Button>
                </DialogFooter>
            </form>
        </DialogContent>
    </Dialog>
</template>
