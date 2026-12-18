<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { ref } from 'vue';
import {
    AlertDialog,
    AlertDialogAction,
    AlertDialogCancel,
    AlertDialogContent,
    AlertDialogDescription,
    AlertDialogFooter,
    AlertDialogHeader,
    AlertDialogTitle,
    AlertDialogTrigger,
} from '@/components/ui/alert-dialog';
import { buttonVariants } from '@/components/ui/button';

/**
 * Asks before a destructive or irreversible action (delete, deactivate…).
 */
const props = withDefaults(
    defineProps<{
        action: { url: string; method: 'delete' | 'post' | 'put' | 'patch' };
        data?: Record<string, string | number | boolean | null>;
        title: string;
        description?: string;
        confirmLabel?: string;
        destructive?: boolean;
    }>(),
    {
        data: undefined,
        description: undefined,
        confirmLabel: undefined,
        destructive: true,
    },
);

const processing = ref(false);

function confirm() {
    router.visit(props.action.url, {
        method: props.action.method,
        data: props.data,
        preserveScroll: true,
        onStart: () => (processing.value = true),
        onFinish: () => (processing.value = false),
    });
}
</script>

<template>
    <AlertDialog>
        <AlertDialogTrigger as-child>
            <slot />
        </AlertDialogTrigger>
        <AlertDialogContent>
            <AlertDialogHeader>
                <AlertDialogTitle>{{ title }}</AlertDialogTitle>
                <AlertDialogDescription v-if="description">
                    {{ description }}
                </AlertDialogDescription>
            </AlertDialogHeader>
            <AlertDialogFooter>
                <AlertDialogCancel>{{ $t('Cancel') }}</AlertDialogCancel>
                <AlertDialogAction
                    :class="
                        destructive
                            ? buttonVariants({ variant: 'destructive' })
                            : undefined
                    "
                    :disabled="processing"
                    @click="confirm"
                >
                    {{ confirmLabel ?? $t('Delete') }}
                </AlertDialogAction>
            </AlertDialogFooter>
        </AlertDialogContent>
    </AlertDialog>
</template>
