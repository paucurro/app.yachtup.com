<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import AbsenceTypeController from '@/actions/App/Http/Controllers/Catalog/AbsenceTypeController';
import ColorInput from '@/components/app/ColorInput.vue';
import FormField from '@/components/app/FormField.vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { Switch } from '@/components/ui/switch';
import type { AbsenceType } from '@/types';

const props = defineProps<{
    absenceType: AbsenceType | null;
}>();

const open = defineModel<boolean>('open', { required: true });

const form = useForm(
    props.absenceType
        ? AbsenceTypeController.update(props.absenceType.id)
        : AbsenceTypeController.store(),
    {
        name: props.absenceType?.name ?? '',
        color: props.absenceType?.color ?? '#0891b2',
        blocks_assignment: props.absenceType?.blocks_assignment ?? false,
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
                    {{
                        absenceType
                            ? $t('Edit absence type')
                            : $t('New absence type')
                    }}
                </DialogTitle>
            </DialogHeader>

            <form class="grid gap-4" @submit.prevent="submit">
                <FormField
                    :label="$t('Name')"
                    for="absence-type-name"
                    :error="form.errors.name"
                    required
                >
                    <Input
                        id="absence-type-name"
                        v-model="form.name"
                        :aria-invalid="form.invalid('name')"
                        @change="form.validate('name')"
                    />
                </FormField>

                <FormField
                    :label="$t('Colour')"
                    for="absence-type-color"
                    :error="form.errors.color"
                    required
                >
                    <ColorInput
                        id="absence-type-color"
                        v-model="form.color"
                        :invalid="form.invalid('color')"
                        @change="form.validate('color')"
                    />
                </FormField>

                <div
                    class="flex items-start justify-between gap-4 rounded-lg border p-4"
                >
                    <div class="space-y-1">
                        <Label for="absence-type-blocks">{{
                            $t('Blocks planning')
                        }}</Label>
                        <p class="text-sm text-muted-foreground">
                            {{
                                $t(
                                    'If on, technicians on this absence cannot be assigned work (an admin can force it with a reason). If off, the office only gets a warning.',
                                )
                            }}
                        </p>
                    </div>
                    <Switch
                        id="absence-type-blocks"
                        v-model="form.blocks_assignment"
                    />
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
