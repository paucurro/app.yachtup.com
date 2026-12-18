<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { watch } from 'vue';
import WorkOrderStatusController from '@/actions/App/Http/Controllers/Office/WorkOrderStatusController';
import FormField from '@/components/app/FormField.vue';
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
import { todayInMadrid } from '@/lib/i18n';
import type { WorkOrder } from '@/types';

/**
 * Moves a job to "invoiced" (number, date and optional amount) or to "paid" (date).
 */
const props = defineProps<{
    workOrder: WorkOrder | null;
    mode: 'invoice' | 'collect';
}>();

const open = defineModel<boolean>('open', { required: true });

const form = useForm({
    status: '',
    invoice_number: '',
    invoiced_on: '',
    invoiced_amount: '' as string | number,
    paid_on: '',
});

watch(open, (isOpen) => {
    if (!isOpen || !props.workOrder) {
        return;
    }

    const job = props.workOrder;
    form.clearErrors();
    form.status = props.mode === 'invoice' ? 'facturado' : 'cobrado';
    form.invoice_number = job.invoice_number ?? '';
    form.invoiced_on = job.invoiced_on ?? todayInMadrid();
    form.invoiced_amount = job.invoiced_amount ?? '';
    form.paid_on = job.paid_on ?? todayInMadrid();
});

function save() {
    if (!props.workOrder) {
        return;
    }

    form.transform((data) =>
        props.mode === 'invoice'
            ? {
                  status: data.status,
                  invoice_number: data.invoice_number,
                  invoiced_on: data.invoiced_on,
                  invoiced_amount: data.invoiced_amount,
              }
            : { status: data.status, paid_on: data.paid_on },
    ).submit(WorkOrderStatusController(props.workOrder.id), {
        preserveScroll: true,
        onSuccess: () => (open.value = false),
    });
}
</script>

<template>
    <Dialog v-model:open="open">
        <DialogContent class="sm:max-w-md">
            <DialogHeader>
                <DialogTitle>
                    {{
                        mode === 'invoice'
                            ? $t('Mark as invoiced')
                            : $t('Mark as paid')
                    }}
                </DialogTitle>
                <DialogDescription v-if="workOrder">
                    {{ workOrder.code }} · {{ workOrder.title }}
                </DialogDescription>
            </DialogHeader>

            <form id="billing-form" class="grid gap-4" @submit.prevent="save">
                <template v-if="mode === 'invoice'">
                    <FormField
                        :label="$t('Invoice number')"
                        for="invoice-number"
                        :error="form.errors.invoice_number"
                        :hint="$t('As it appears in Factusol.')"
                        required
                    >
                        <Input
                            id="invoice-number"
                            v-model="form.invoice_number"
                            maxlength="50"
                            required
                        />
                    </FormField>
                    <div class="grid grid-cols-2 gap-3">
                        <FormField
                            :label="$t('Invoice date')"
                            for="invoiced-on"
                            :error="form.errors.invoiced_on"
                            required
                        >
                            <Input
                                id="invoiced-on"
                                v-model="form.invoiced_on"
                                type="date"
                                :max="todayInMadrid()"
                                required
                            />
                        </FormField>
                        <FormField
                            :label="$t('Amount (€)')"
                            for="invoiced-amount"
                            :error="form.errors.invoiced_amount"
                        >
                            <Input
                                id="invoiced-amount"
                                v-model="form.invoiced_amount"
                                type="number"
                                inputmode="decimal"
                                min="0"
                                step="0.01"
                            />
                        </FormField>
                    </div>
                </template>
                <FormField
                    v-else
                    :label="$t('Payment date')"
                    for="paid-on"
                    :error="form.errors.paid_on"
                    required
                >
                    <Input
                        id="paid-on"
                        v-model="form.paid_on"
                        type="date"
                        :min="workOrder?.invoiced_on ?? undefined"
                        :max="todayInMadrid()"
                        required
                    />
                </FormField>
                <p v-if="form.errors.status" class="text-sm text-destructive">
                    {{ form.errors.status }}
                </p>
            </form>

            <DialogFooter>
                <Button variant="outline" @click="open = false">
                    {{ $t('Cancel') }}
                </Button>
                <Button
                    type="submit"
                    form="billing-form"
                    :disabled="form.processing"
                >
                    <Spinner v-if="form.processing" />
                    {{ $t('Save') }}
                </Button>
            </DialogFooter>
        </DialogContent>
    </Dialog>
</template>
