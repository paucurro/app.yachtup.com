<script setup lang="ts">
import { useForm, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import UserController from '@/actions/App/Http/Controllers/Admin/UserController';
import ColorInput from '@/components/app/ColorInput.vue';
import FormField from '@/components/app/FormField.vue';
import NativeSelect from '@/components/app/NativeSelect.vue';
import InputError from '@/components/InputError.vue';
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
import type { Option, StaffUser } from '@/types';

const props = defineProps<{
    user: StaffUser | null;
    roles: Option<string>[];
    locales: Option<string>[];
}>();

const open = defineModel<boolean>('open', { required: true });

const page = usePage();
const isSelf = computed(() => props.user?.id === page.props.auth.user?.id);

const form = useForm(
    props.user ? UserController.update(props.user.id) : UserController.store(),
    {
        name: props.user?.name ?? '',
        email: props.user?.email ?? '',
        role: props.user?.role ?? 'tecnico',
        color: props.user?.color ?? '#2563eb',
        locale: props.user?.locale ?? 'es',
        active: props.user?.active ?? true,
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
                    {{ user ? $t('Edit user') : $t('New user') }}
                </DialogTitle>
                <DialogDescription v-if="!user">
                    {{
                        $t(
                            'They will receive an email to choose their own password.',
                        )
                    }}
                </DialogDescription>
            </DialogHeader>

            <form class="grid gap-4" @submit.prevent="submit">
                <FormField
                    :label="$t('Name')"
                    for="user-name"
                    :error="form.errors.name"
                    required
                >
                    <Input
                        id="user-name"
                        v-model="form.name"
                        autocomplete="off"
                        :aria-invalid="form.invalid('name')"
                        @change="form.validate('name')"
                    />
                </FormField>

                <FormField
                    :label="$t('Email address')"
                    for="user-email"
                    :error="form.errors.email"
                    required
                >
                    <Input
                        id="user-email"
                        v-model="form.email"
                        type="email"
                        inputmode="email"
                        autocomplete="off"
                        :aria-invalid="form.invalid('email')"
                        @change="form.validate('email')"
                    />
                </FormField>

                <div class="grid gap-4 sm:grid-cols-2">
                    <FormField
                        :label="$t('Role')"
                        for="user-role"
                        :error="form.errors.role"
                        required
                    >
                        <NativeSelect
                            id="user-role"
                            v-model="form.role"
                            :options="roles"
                            :disabled="isSelf"
                            @change="form.validate('role')"
                        />
                    </FormField>

                    <FormField
                        :label="$t('Language')"
                        for="user-locale"
                        :error="form.errors.locale"
                        required
                    >
                        <NativeSelect
                            id="user-locale"
                            v-model="form.locale"
                            :options="locales"
                        />
                    </FormField>
                </div>

                <FormField
                    :label="$t('Calendar colour')"
                    for="user-color"
                    :error="form.errors.color"
                    required
                >
                    <ColorInput
                        id="user-color"
                        v-model="form.color"
                        :invalid="form.invalid('color')"
                        @change="form.validate('color')"
                    />
                </FormField>

                <div class="grid gap-2">
                    <div
                        class="flex items-start justify-between gap-4 rounded-lg border p-4"
                    >
                        <div class="space-y-1">
                            <Label for="user-active">{{
                                $t('Active account')
                            }}</Label>
                            <p class="text-sm text-muted-foreground">
                                {{
                                    $t(
                                        'Inactive users can not log in. Their history is kept.',
                                    )
                                }}
                            </p>
                        </div>
                        <Switch
                            id="user-active"
                            v-model="form.active"
                            :disabled="isSelf"
                        />
                    </div>
                    <InputError :message="form.errors.active" />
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
