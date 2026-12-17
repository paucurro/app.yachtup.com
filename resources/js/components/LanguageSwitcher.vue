<script setup lang="ts">
import { Languages } from '@lucide/vue';
import { useI18n } from '@/lib/i18n';
import { cn } from '@/lib/utils';

const { locale, locales, changeLocale } = useI18n();
</script>

<template>
    <div
        role="radiogroup"
        :aria-label="$t('Language')"
        class="inline-flex items-center gap-1 rounded-lg bg-muted p-1"
    >
        <Languages
            class="mx-1.5 size-4 text-muted-foreground"
            aria-hidden="true"
        />
        <button
            v-for="option in locales"
            :key="option.value"
            type="button"
            role="radio"
            :aria-checked="locale === option.value"
            :lang="option.value"
            :class="
                cn(
                    'min-h-9 rounded-md px-3 text-sm font-medium transition-colors pointer-coarse:min-h-11',
                    locale === option.value
                        ? 'bg-background text-foreground shadow-xs'
                        : 'text-muted-foreground hover:text-foreground',
                )
            "
            @click="locale !== option.value && changeLocale(option.value)"
        >
            {{ option.label }}
        </button>
    </div>
</template>
