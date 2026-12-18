<script setup lang="ts">
import { Link, useForm } from '@inertiajs/vue3';
import { Plus, X } from '@lucide/vue';
import { ref, watch } from 'vue';
import WorkOrderController from '@/actions/App/Http/Controllers/Office/WorkOrderController';
import FormField from '@/components/app/FormField.vue';
import NativeSelect from '@/components/app/NativeSelect.vue';
import RemotePicker from '@/components/app/RemotePicker.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Spinner } from '@/components/ui/spinner';
import { Textarea } from '@/components/ui/textarea';
import { lookup as lookupBoats } from '@/routes/boats';
import { lookup as lookupClients } from '@/routes/clients';
import { index, show } from '@/routes/work-orders';
import type { Option, PickerOption, WorkOrder } from '@/types';

const props = defineProps<{
    workOrder?: WorkOrder;
    client: PickerOption | null;
    boat: PickerOption | null;
    types: Option<number>[];
}>();

const selectedClient = ref<PickerOption | null>(props.client);
const selectedBoat = ref<PickerOption | null>(props.boat);

const form = useForm(
    props.workOrder
        ? WorkOrderController.update(props.workOrder.id)
        : WorkOrderController.store(),
    {
        client_id: (props.client?.value ?? null) as number | null,
        boat_id: (props.boat?.value ?? null) as number | null,
        work_order_type_id: props.workOrder?.work_order_type_id ?? null,
        title: props.workOrder?.title ?? '',
        description: props.workOrder?.description ?? '',
        materials: (props.workOrder?.materials ?? []).map((material) => ({
            id: material.id as number | null,
            quantity: material.quantity as number | string,
            description: material.description,
        })),
    },
);

const MAX_MATERIALS = 10;

function addMaterial() {
    if (form.materials.length < MAX_MATERIALS) {
        form.materials.push({ id: null, quantity: 1, description: '' });
    }
}

function removeMaterial(index: number) {
    form.materials.splice(index, 1);
}

function materialError(index: number, field: 'quantity' | 'description') {
    return (form.errors as Record<string, string | undefined>)[
        `materials.${index}.${field}`
    ];
}

watch(selectedClient, (option) => {
    form.client_id = option?.value ?? null;
    form.validate('client_id');

    if (selectedBoat.value) {
        selectedBoat.value = null;
    }
});

watch(selectedBoat, (option) => {
    form.boat_id = option?.value ?? null;

    if (option) {
        form.validate('boat_id');
    }
});

function submit() {
    form.submit({ preserveScroll: true });
}
</script>

<template>
    <form class="grid gap-8" @submit.prevent="submit">
        <section class="grid gap-4 rounded-xl border bg-card p-4 md:p-6">
            <h2 class="text-lg font-semibold">{{ $t('Client and boat') }}</h2>

            <div class="grid gap-4 md:grid-cols-2">
                <FormField
                    :label="$t('Client')"
                    for="work-order-client"
                    :error="form.errors.client_id"
                    required
                >
                    <RemotePicker
                        id="work-order-client"
                        v-model="selectedClient"
                        :url="lookupClients.url()"
                        :placeholder="
                            $t('Search by name, tax ID or Factusol code')
                        "
                        :invalid="form.invalid('client_id')"
                    />
                </FormField>
                <FormField
                    :label="$t('Boat')"
                    for="work-order-boat"
                    :error="form.errors.boat_id"
                    :hint="
                        selectedClient
                            ? undefined
                            : $t('Choose the client first.')
                    "
                    required
                >
                    <RemotePicker
                        id="work-order-boat"
                        v-model="selectedBoat"
                        :url="lookupBoats.url()"
                        :params="{ client: selectedClient?.value }"
                        :placeholder="$t('Search the client\'s boats')"
                        :invalid="form.invalid('boat_id')"
                        :disabled="!selectedClient"
                    />
                </FormField>
            </div>
        </section>

        <section class="grid gap-4 rounded-xl border bg-card p-4 md:p-6">
            <h2 class="text-lg font-semibold">{{ $t('Job details') }}</h2>

            <div class="grid gap-4 md:grid-cols-3">
                <FormField
                    :label="$t('Job type')"
                    for="work-order-type"
                    :error="form.errors.work_order_type_id"
                    required
                >
                    <NativeSelect
                        id="work-order-type"
                        v-model="form.work_order_type_id"
                        :options="types"
                        :placeholder="$t('Choose a type')"
                        :aria-invalid="form.invalid('work_order_type_id')"
                        @change="form.validate('work_order_type_id')"
                    />
                </FormField>
                <FormField
                    class="md:col-span-2"
                    :label="$t('Title')"
                    for="work-order-title"
                    :error="form.errors.title"
                    required
                >
                    <Input
                        id="work-order-title"
                        v-model="form.title"
                        :placeholder="$t('Engine service and anode change')"
                        :aria-invalid="form.invalid('title')"
                        @change="form.validate('title')"
                    />
                </FormField>
            </div>

            <FormField
                :label="$t('Description')"
                for="work-order-description"
                :error="form.errors.description"
                :hint="
                    $t('What has to be done, materials, access to the boat…')
                "
            >
                <Textarea
                    id="work-order-description"
                    v-model="form.description"
                    rows="5"
                    @change="form.validate('description')"
                />
            </FormField>
        </section>

        <section class="grid gap-4 rounded-xl border bg-card p-4 md:p-6">
            <div class="grid gap-1">
                <h2 class="text-lg font-semibold">
                    {{ $t('Planned materials') }}
                </h2>
                <p class="text-sm text-muted-foreground">
                    {{
                        $t(
                            'The technician confirms in the report what was used. Up to :max lines.',
                            { max: MAX_MATERIALS },
                        )
                    }}
                </p>
            </div>

            <ul v-if="form.materials.length" class="grid gap-3">
                <li
                    v-for="(material, index) in form.materials"
                    :key="material.id ?? `new-${index}`"
                    class="grid grid-cols-[6rem_1fr_auto] items-start gap-2"
                >
                    <FormField
                        :label="$t('Quantity')"
                        :for="`material-quantity-${index}`"
                        :error="materialError(index, 'quantity')"
                        :label-class="index > 0 ? 'sr-only' : undefined"
                    >
                        <Input
                            :id="`material-quantity-${index}`"
                            v-model="material.quantity"
                            type="number"
                            inputmode="decimal"
                            min="0.01"
                            step="any"
                            :aria-invalid="!!materialError(index, 'quantity')"
                        />
                    </FormField>
                    <FormField
                        :label="$t('Description')"
                        :for="`material-description-${index}`"
                        :error="materialError(index, 'description')"
                        :label-class="index > 0 ? 'sr-only' : undefined"
                    >
                        <Input
                            :id="`material-description-${index}`"
                            v-model="material.description"
                            maxlength="255"
                            :placeholder="$t('Oil filter')"
                            :aria-invalid="
                                !!materialError(index, 'description')
                            "
                        />
                    </FormField>
                    <Button
                        type="button"
                        variant="ghost"
                        size="icon"
                        :class="index === 0 ? 'mt-7' : ''"
                        :aria-label="$t('Remove line')"
                        @click="removeMaterial(index)"
                    >
                        <X />
                    </Button>
                </li>
            </ul>
            <p
                v-if="(form.errors as Record<string, string>).materials"
                class="text-sm text-destructive"
            >
                {{ (form.errors as Record<string, string>).materials }}
            </p>

            <div>
                <Button
                    type="button"
                    variant="outline"
                    :disabled="form.materials.length >= MAX_MATERIALS"
                    @click="addMaterial"
                >
                    <Plus />
                    {{ $t('Add material') }}
                </Button>
            </div>
        </section>

        <div class="flex flex-wrap justify-end gap-3">
            <Button variant="outline" as-child>
                <Link :href="workOrder ? show(workOrder.id) : index()">
                    {{ $t('Cancel') }}
                </Link>
            </Button>
            <Button type="submit" size="lg" :disabled="form.processing">
                <Spinner v-if="form.processing" />
                {{ $t('Save') }}
            </Button>
        </div>
    </form>
</template>
