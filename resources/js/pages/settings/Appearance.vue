<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import AppearanceTabs from '@/components/AppearanceTabs.vue';
import Heading from '@/components/Heading.vue';
import LanguageSwitcher from '@/components/LanguageSwitcher.vue';
import { edit } from '@/routes/appearance';

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Appearance and language',
                href: edit(),
            },
        ],
    },
});
</script>

<template>
    <Head :title="$t('Appearance and language')" />

    <h1 class="sr-only">{{ $t('Appearance and language') }}</h1>

    <div class="space-y-6">
        <Heading
            variant="small"
            :title="$t('Theme')"
            :description="
                $t('Choose light or dark mode, or follow your device setting.')
            "
        />
        <AppearanceTabs />
    </div>

    <div class="space-y-6">
        <Heading
            variant="small"
            :title="$t('Language')"
            :description="
                $t(
                    'The interface changes language immediately. What you write is saved as you type it.',
                )
            "
        />
        <LanguageSwitcher />
    </div>
</template>
