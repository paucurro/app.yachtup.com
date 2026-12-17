<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { Construction } from '@lucide/vue';
import { Skeleton } from '@/components/ui/skeleton';

/** Placeholder for sections built in later phases. */
defineProps<{
    section: string;
    phase: number;
}>();
</script>

<template>
    <Head :title="$t(section)" />

    <div class="mx-auto flex w-full max-w-5xl flex-col gap-6 p-4 md:p-6">
        <h1 class="text-2xl font-semibold tracking-tight">
            {{ $t(section) }}
        </h1>

        <div
            class="flex flex-col items-center gap-3 rounded-xl border border-dashed p-8 text-center"
        >
            <Construction
                class="size-10 text-muted-foreground"
                aria-hidden="true"
            />
            <p class="font-medium">
                {{
                    $t('This section will be available in phase :phase.', {
                        phase,
                    })
                }}
            </p>
        </div>

        <div class="space-y-3" aria-hidden="true">
            <Skeleton class="h-12 w-full" />
            <Skeleton class="h-12 w-full" />
            <Skeleton class="h-12 w-2/3" />
        </div>
    </div>
</template>
