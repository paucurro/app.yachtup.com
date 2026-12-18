<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import DisplayScreenController from '@/actions/App/Http/Controllers/Catalog/DisplayScreenController';
import FormField from '@/components/app/FormField.vue';
import NativeSelect from '@/components/app/NativeSelect.vue';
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
import type { DisplayScreen, Option } from '@/types';

const props = defineProps<{
    screen: DisplayScreen | null;
    views: Option<string>[];
}>();

const open = defineModel<boolean>('open', { required: true });

const form = useForm(
    props.screen
        ? DisplayScreenController.update(props.screen.id)
        : DisplayScreenController.store(),
    {
        name: props.screen?.name ?? '',
        default_view: props.screen?.default_view ?? 'week',
        idle_seconds: props.screen?.idle_seconds ?? 120,
        active: props.screen?.active ?? true,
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
                    {{ screen ? $t('Edit screen') : $t('New screen') }}
                </DialogTitle>
                <DialogDescription>
                    {{
                        $t(
                            'Shows the calendar in read only through a secret link, without logging in.',
                        )
                    }}
                </DialogDescription>
            </DialogHeader>

            <form class="grid gap-4" @submit.prevent="submit">
                <FormField
                    :label="$t('Name')"
                    for="screen-name"
                    :error="form.errors.name"
                    required
                >
                    <Input
                        id="screen-name"
                        v-model="form.name"
                        :aria-invalid="form.invalid('name')"
                        @change="form.validate('name')"
                    />
                </FormField>

                <div class="grid gap-4 sm:grid-cols-2">
                    <FormField
                        :label="$t('Default view')"
                        for="screen-view"
                        :error="form.errors.default_view"
                        required
                    >
                        <NativeSelect
                            id="screen-view"
                            v-model="form.default_view"
                            :options="views"
                        />
                    </FormField>
                    <FormField
                        :label="$t('Back to it after (seconds)')"
                        for="screen-idle"
                        :error="form.errors.idle_seconds"
                        required
                    >
                        <Input
                            id="screen-idle"
                            v-model.number="form.idle_seconds"
                            type="number"
                            min="15"
                            max="3600"
                            inputmode="numeric"
                            :aria-invalid="form.invalid('idle_seconds')"
                            @change="form.validate('idle_seconds')"
                        />
                    </FormField>
                </div>

                <div
                    class="flex items-center justify-between gap-4 rounded-lg border p-3"
                >
                    <Label for="screen-active">{{ $t('Active') }}</Label>
                    <Switch id="screen-active" v-model="form.active" />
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
