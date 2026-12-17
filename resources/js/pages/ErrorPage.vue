<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { computed } from 'vue';
import AppLogoIcon from '@/components/AppLogoIcon.vue';
import { Button } from '@/components/ui/button';
import { dashboard } from '@/routes';

const props = defineProps<{
    status: number;
}>();

const messages: Record<number, { title: string; description: string }> = {
    403: {
        title: 'You do not have access',
        description: 'Your role does not allow you to open this page.',
    },
    404: {
        title: 'Page not found',
        description:
            'The page you are looking for does not exist or was moved.',
    },
    429: {
        title: 'Too many attempts',
        description: 'Please wait a moment and try again.',
    },
    500: {
        title: 'Something went wrong.',
        description: 'We could not complete the request. Please try again.',
    },
    503: {
        title: 'Under maintenance',
        description: 'We will be back in a few minutes.',
    },
};

const message = computed(() => messages[props.status] ?? messages[500]);
</script>

<template>
    <Head :title="$t(message.title)" />

    <main
        class="flex min-h-svh flex-col items-center justify-center gap-6 bg-background p-6 text-center"
    >
        <div
            class="flex size-12 items-center justify-center rounded-xl bg-primary text-primary-foreground"
        >
            <AppLogoIcon class="size-7" />
        </div>
        <p class="text-sm font-semibold text-muted-foreground">{{ status }}</p>
        <h1 class="text-2xl font-semibold">{{ $t(message.title) }}</h1>
        <p class="max-w-md text-muted-foreground">
            {{ $t(message.description) }}
        </p>
        <Button as-child size="lg">
            <Link :href="dashboard()">{{ $t('Back to home') }}</Link>
        </Button>
    </main>
</template>
