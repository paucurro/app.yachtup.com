<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import PortController from '@/actions/App/Http/Controllers/Catalog/PortController';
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
import { Textarea } from '@/components/ui/textarea';
import type { Port } from '@/types';

const props = defineProps<{
    port: Port | null;
}>();

const open = defineModel<boolean>('open', { required: true });

const form = useForm(
    props.port ? PortController.update(props.port.id) : PortController.store(),
    {
        name: props.port?.name ?? '',
        locality: props.port?.locality ?? '',
        notes: props.port?.notes ?? '',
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
                    {{ port ? $t('Edit port') : $t('New port') }}
                </DialogTitle>
                <DialogDescription>
                    {{ $t('Ports and marinas where the boats are moored.') }}
                </DialogDescription>
            </DialogHeader>

            <form class="grid gap-4" @submit.prevent="submit">
                <FormField
                    :label="$t('Name')"
                    for="port-name"
                    :error="form.errors.name"
                    required
                >
                    <Input
                        id="port-name"
                        v-model="form.name"
                        autocomplete="off"
                        :aria-invalid="form.invalid('name')"
                        @change="form.validate('name')"
                    />
                </FormField>

                <FormField
                    :label="$t('Locality')"
                    for="port-locality"
                    :error="form.errors.locality"
                    required
                >
                    <Input
                        id="port-locality"
                        v-model="form.locality"
                        autocomplete="off"
                        :aria-invalid="form.invalid('locality')"
                        @change="form.validate('locality')"
                    />
                </FormField>

                <FormField
                    :label="$t('Notes')"
                    for="port-notes"
                    :error="form.errors.notes"
                >
                    <Textarea
                        id="port-notes"
                        v-model="form.notes"
                        rows="3"
                        @change="form.validate('notes')"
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
