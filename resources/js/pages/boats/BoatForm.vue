<script setup lang="ts">
import { Link, useForm } from '@inertiajs/vue3';
import { Plus, Trash2 } from '@lucide/vue';
import { ref, watch } from 'vue';
import BoatController from '@/actions/App/Http/Controllers/Office/BoatController';
import FormField from '@/components/app/FormField.vue';
import NativeSelect from '@/components/app/NativeSelect.vue';
import RemotePicker from '@/components/app/RemotePicker.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Spinner } from '@/components/ui/spinner';
import { Textarea } from '@/components/ui/textarea';
import { index, show } from '@/routes/boats';
import { lookup } from '@/routes/clients';
import type { Boat, Option, PickerOption } from '@/types';

const props = defineProps<{
    boat?: Boat;
    client?: { id: number; name: string } | null;
    ports: Option<number>[];
}>();

const initialClient = props.boat?.client ?? props.client ?? null;
const selectedClient = ref<PickerOption | null>(
    initialClient
        ? { value: initialClient.id, label: initialClient.name }
        : null,
);

const sheet = props.boat?.tech_sheet ?? {};

const form = useForm(
    props.boat ? BoatController.update(props.boat.id) : BoatController.store(),
    {
        client_id: initialClient?.id ?? null,
        name: props.boat?.name ?? '',
        model: props.boat?.model ?? '',
        registration: props.boat?.registration ?? '',
        port_id: props.boat?.port_id ?? null,
        pontoon: props.boat?.pontoon ?? '',
        berth: props.boat?.berth ?? '',
        notes: props.boat?.notes ?? '',
        tech_sheet: {
            engine_oil_liters: (sheet.engine_oil_liters ?? '') as
                | number
                | string,
            engine_oil_type: sheet.engine_oil_type ?? '',
            filters: (sheet.filters ?? []).map((filter) => ({
                name: filter.name,
                reference: filter.reference ?? '',
            })),
            materials: sheet.materials ?? '',
        },
    },
);

watch(selectedClient, (option) => {
    form.client_id = option?.value ?? null;
    form.validate('client_id');
});

function addFilter() {
    form.tech_sheet.filters.push({ name: '', reference: '' });
}

function error(key: string): string | undefined {
    return (form.errors as Record<string, string | undefined>)[key];
}

function submit() {
    form.submit({ preserveScroll: true });
}
</script>

<template>
    <form class="grid gap-8" @submit.prevent="submit">
        <section class="grid gap-4 rounded-xl border bg-card p-4 md:p-6">
            <h2 class="text-lg font-semibold">{{ $t('Boat details') }}</h2>

            <FormField
                :label="$t('Client')"
                for="boat-client"
                :error="form.errors.client_id"
                required
            >
                <RemotePicker
                    id="boat-client"
                    v-model="selectedClient"
                    :url="lookup.url()"
                    :placeholder="$t('Search by name, tax ID or Factusol code')"
                    :invalid="form.invalid('client_id')"
                />
            </FormField>

            <div class="grid gap-4 md:grid-cols-3">
                <FormField
                    :label="$t('Boat name')"
                    for="boat-name"
                    :error="form.errors.name"
                    required
                >
                    <Input
                        id="boat-name"
                        v-model="form.name"
                        :aria-invalid="form.invalid('name')"
                        @change="form.validate('name')"
                    />
                </FormField>
                <FormField
                    :label="$t('Model')"
                    for="boat-model"
                    :error="form.errors.model"
                >
                    <Input
                        id="boat-model"
                        v-model="form.model"
                        placeholder="Sunseeker Manhattan 55"
                    />
                </FormField>
                <FormField
                    :label="$t('Registration')"
                    for="boat-registration"
                    :error="form.errors.registration"
                >
                    <Input
                        id="boat-registration"
                        v-model="form.registration"
                        placeholder="7ª PM-1-284-21"
                    />
                </FormField>
            </div>

            <div class="grid gap-4 md:grid-cols-4">
                <FormField
                    class="md:col-span-2"
                    :label="$t('Port')"
                    for="boat-port"
                    :error="form.errors.port_id"
                >
                    <NativeSelect
                        id="boat-port"
                        v-model="form.port_id"
                        :options="ports"
                        :placeholder="$t('No port')"
                        @change="form.validate('port_id')"
                    />
                </FormField>
                <FormField
                    :label="$t('Pontoon')"
                    for="boat-pontoon"
                    :error="form.errors.pontoon"
                >
                    <Input id="boat-pontoon" v-model="form.pontoon" />
                </FormField>
                <FormField
                    :label="$t('Berth')"
                    for="boat-berth"
                    :error="form.errors.berth"
                >
                    <Input id="boat-berth" v-model="form.berth" />
                </FormField>
            </div>

            <FormField
                :label="$t('Notes')"
                for="boat-notes"
                :error="form.errors.notes"
            >
                <Textarea id="boat-notes" v-model="form.notes" rows="3" />
            </FormField>
        </section>

        <section class="grid gap-4 rounded-xl border bg-card p-4 md:p-6">
            <div>
                <h2 class="text-lg font-semibold">
                    {{ $t('Technical sheet') }}
                </h2>
                <p class="text-sm text-muted-foreground">
                    {{
                        $t(
                            'Optional. Helps technicians bring the right oil, filters and materials.',
                        )
                    }}
                </p>
            </div>

            <div class="grid gap-4 md:grid-cols-3">
                <FormField
                    :label="$t('Engine oil (litres)')"
                    for="boat-oil-liters"
                    :error="error('tech_sheet.engine_oil_liters')"
                >
                    <Input
                        id="boat-oil-liters"
                        v-model.number="form.tech_sheet.engine_oil_liters"
                        type="number"
                        inputmode="decimal"
                        min="0"
                        step="0.1"
                        @change="form.validate('tech_sheet.engine_oil_liters')"
                    />
                </FormField>
                <FormField
                    class="md:col-span-2"
                    :label="$t('Oil type')"
                    for="boat-oil-type"
                    :error="error('tech_sheet.engine_oil_type')"
                >
                    <Input
                        id="boat-oil-type"
                        v-model="form.tech_sheet.engine_oil_type"
                        placeholder="15W-40"
                    />
                </FormField>
            </div>

            <div class="grid gap-3">
                <div class="flex items-center justify-between gap-3">
                    <h3 class="font-medium">{{ $t('Filters') }}</h3>
                    <Button type="button" variant="outline" @click="addFilter">
                        <Plus />
                        {{ $t('Add filter') }}
                    </Button>
                </div>
                <div
                    v-for="(filter, i) in form.tech_sheet.filters"
                    :key="i"
                    class="grid gap-3 sm:grid-cols-[1fr_1fr_auto]"
                >
                    <FormField
                        :label="$t('Filter')"
                        :for="`filter-${i}-name`"
                        :error="error(`tech_sheet.filters.${i}.name`)"
                        required
                    >
                        <Input
                            :id="`filter-${i}-name`"
                            v-model="filter.name"
                            :placeholder="$t('Oil filter')"
                        />
                    </FormField>
                    <FormField
                        :label="$t('Reference')"
                        :for="`filter-${i}-reference`"
                        :error="error(`tech_sheet.filters.${i}.reference`)"
                    >
                        <Input
                            :id="`filter-${i}-reference`"
                            v-model="filter.reference"
                        />
                    </FormField>
                    <div class="flex items-end">
                        <Button
                            type="button"
                            variant="ghost"
                            size="icon"
                            :aria-label="$t('Remove filter')"
                            @click="form.tech_sheet.filters.splice(i, 1)"
                        >
                            <Trash2 class="text-destructive" />
                        </Button>
                    </div>
                </div>
            </div>

            <FormField
                :label="$t('Materials')"
                for="boat-materials"
                :error="error('tech_sheet.materials')"
                :hint="$t('Gearbox oil, belts, anodes, specific parts…')"
            >
                <Textarea
                    id="boat-materials"
                    v-model="form.tech_sheet.materials"
                    rows="3"
                />
            </FormField>
        </section>

        <div class="flex flex-wrap justify-end gap-3">
            <Button variant="outline" as-child>
                <Link :href="boat ? show(boat.id) : index()">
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
