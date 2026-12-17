<script setup lang="ts">
import { Link, useForm } from '@inertiajs/vue3';
import { Plus, Trash2 } from '@lucide/vue';
import ClientController from '@/actions/App/Http/Controllers/Office/ClientController';
import FormField from '@/components/app/FormField.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Spinner } from '@/components/ui/spinner';
import { Textarea } from '@/components/ui/textarea';
import { index, show } from '@/routes/clients';
import type { Client } from '@/types';

type ContactRow = {
    id: number | null;
    name: string;
    position: string;
    phone: string;
    email: string;
};

const props = defineProps<{
    client?: Client;
}>();

const form = useForm(
    props.client
        ? ClientController.update(props.client.id)
        : ClientController.store(),
    {
        name: props.client?.name ?? '',
        tax_id: props.client?.tax_id ?? '',
        phone: props.client?.phone ?? '',
        email: props.client?.email ?? '',
        address: props.client?.address ?? '',
        postal_code: props.client?.postal_code ?? '',
        city: props.client?.city ?? '',
        province: props.client?.province ?? '',
        notes: props.client?.notes ?? '',
        factusol_code: props.client?.factusol_code ?? '',
        contacts: (props.client?.contacts ?? []).map((contact): ContactRow => ({
            id: contact.id,
            name: contact.name,
            position: contact.position ?? '',
            phone: contact.phone ?? '',
            email: contact.email ?? '',
        })),
    },
);

function addContact() {
    form.contacts.push({
        id: null,
        name: '',
        position: '',
        phone: '',
        email: '',
    });
}

function removeContact(index: number) {
    form.contacts.splice(index, 1);
}

function contactError(index: number, field: string): string | undefined {
    return (form.errors as Record<string, string | undefined>)[
        `contacts.${index}.${field}`
    ];
}

function submit() {
    form.submit({ preserveScroll: true });
}
</script>

<template>
    <form class="grid gap-8" @submit.prevent="submit">
        <section class="grid gap-4 rounded-xl border bg-card p-4 md:p-6">
            <h2 class="text-lg font-semibold">{{ $t('Client details') }}</h2>

            <div class="grid gap-4 md:grid-cols-3">
                <FormField
                    class="md:col-span-2"
                    :label="$t('Name or company name')"
                    for="client-name"
                    :error="form.errors.name"
                    required
                >
                    <Input
                        id="client-name"
                        v-model="form.name"
                        :aria-invalid="form.invalid('name')"
                        @change="form.validate('name')"
                    />
                </FormField>

                <FormField
                    :label="$t('Tax ID')"
                    for="client-tax-id"
                    :error="form.errors.tax_id"
                >
                    <Input
                        id="client-tax-id"
                        v-model="form.tax_id"
                        class="uppercase"
                        :aria-invalid="form.invalid('tax_id')"
                        @change="form.validate('tax_id')"
                    />
                </FormField>

                <FormField
                    :label="$t('Phone')"
                    for="client-phone"
                    :error="form.errors.phone"
                >
                    <Input
                        id="client-phone"
                        v-model="form.phone"
                        type="tel"
                        inputmode="tel"
                        @change="form.validate('phone')"
                    />
                </FormField>

                <FormField
                    :label="$t('Email address')"
                    for="client-email"
                    :error="form.errors.email"
                >
                    <Input
                        id="client-email"
                        v-model="form.email"
                        type="email"
                        inputmode="email"
                        :aria-invalid="form.invalid('email')"
                        @change="form.validate('email')"
                    />
                </FormField>

                <FormField
                    :label="$t('Factusol code')"
                    for="client-factusol"
                    :error="form.errors.factusol_code"
                    :hint="$t('Used to update the client when importing.')"
                >
                    <Input
                        id="client-factusol"
                        v-model="form.factusol_code"
                        :aria-invalid="form.invalid('factusol_code')"
                        @change="form.validate('factusol_code')"
                    />
                </FormField>
            </div>

            <div class="grid gap-4 md:grid-cols-4">
                <FormField
                    class="md:col-span-4"
                    :label="$t('Address')"
                    for="client-address"
                    :error="form.errors.address"
                >
                    <Input
                        id="client-address"
                        v-model="form.address"
                        autocomplete="street-address"
                    />
                </FormField>
                <FormField
                    :label="$t('Postal code')"
                    for="client-postal-code"
                    :error="form.errors.postal_code"
                >
                    <Input
                        id="client-postal-code"
                        v-model="form.postal_code"
                        inputmode="numeric"
                    />
                </FormField>
                <FormField
                    class="md:col-span-2"
                    :label="$t('City')"
                    for="client-city"
                    :error="form.errors.city"
                >
                    <Input id="client-city" v-model="form.city" />
                </FormField>
                <FormField
                    :label="$t('Province')"
                    for="client-province"
                    :error="form.errors.province"
                >
                    <Input id="client-province" v-model="form.province" />
                </FormField>
            </div>

            <FormField
                :label="$t('Notes')"
                for="client-notes"
                :error="form.errors.notes"
            >
                <Textarea id="client-notes" v-model="form.notes" rows="3" />
            </FormField>
        </section>

        <section class="grid gap-4 rounded-xl border bg-card p-4 md:p-6">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <h2 class="text-lg font-semibold">{{ $t('Contacts') }}</h2>
                <Button type="button" variant="outline" @click="addContact">
                    <Plus />
                    {{ $t('Add contact') }}
                </Button>
            </div>

            <p
                v-if="form.contacts.length === 0"
                class="text-sm text-muted-foreground"
            >
                {{
                    $t(
                        'Captain, owner, manager… people we deal with for this client.',
                    )
                }}
            </p>

            <fieldset
                v-for="(contact, i) in form.contacts"
                :key="contact.id ?? `new-${i}`"
                class="grid gap-4 rounded-lg border p-4 md:grid-cols-[1fr_1fr_1fr_1fr_auto]"
            >
                <legend class="sr-only">
                    {{ $t('Contact :number', { number: i + 1 }) }}
                </legend>
                <FormField
                    :label="$t('Name')"
                    :for="`contact-${i}-name`"
                    :error="contactError(i, 'name')"
                    required
                >
                    <Input
                        :id="`contact-${i}-name`"
                        v-model="contact.name"
                        @change="form.validate(`contacts.${i}.name`)"
                    />
                </FormField>
                <FormField
                    :label="$t('Position')"
                    :for="`contact-${i}-position`"
                    :error="contactError(i, 'position')"
                >
                    <Input
                        :id="`contact-${i}-position`"
                        v-model="contact.position"
                        :placeholder="$t('Captain')"
                    />
                </FormField>
                <FormField
                    :label="$t('Phone')"
                    :for="`contact-${i}-phone`"
                    :error="contactError(i, 'phone')"
                >
                    <Input
                        :id="`contact-${i}-phone`"
                        v-model="contact.phone"
                        type="tel"
                        inputmode="tel"
                    />
                </FormField>
                <FormField
                    :label="$t('Email address')"
                    :for="`contact-${i}-email`"
                    :error="contactError(i, 'email')"
                >
                    <Input
                        :id="`contact-${i}-email`"
                        v-model="contact.email"
                        type="email"
                        inputmode="email"
                        @change="form.validate(`contacts.${i}.email`)"
                    />
                </FormField>
                <div class="flex items-end">
                    <Button
                        type="button"
                        variant="ghost"
                        size="icon"
                        :aria-label="$t('Remove contact')"
                        @click="removeContact(i)"
                    >
                        <Trash2 class="text-destructive" />
                    </Button>
                </div>
            </fieldset>
        </section>

        <div class="flex flex-wrap justify-end gap-3">
            <Button variant="outline" as-child>
                <Link :href="client ? show(client.id) : index()">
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
