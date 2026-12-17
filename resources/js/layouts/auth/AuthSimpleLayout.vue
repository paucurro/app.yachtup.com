<script setup lang="ts">
import AppLogoIcon from '@/components/AppLogoIcon.vue';
import LanguageSwitcher from '@/components/LanguageSwitcher.vue';

defineProps<{
    title?: string;
    description?: string;
}>();
</script>

<template>
    <div class="flex min-h-svh flex-col bg-background">
        <div class="flex justify-end p-4">
            <LanguageSwitcher />
        </div>
        <div
            class="flex flex-1 flex-col items-center justify-center gap-6 p-6 pt-0 md:p-10"
        >
            <div class="w-full max-w-sm">
                <div class="flex flex-col gap-8">
                    <div class="flex flex-col items-center gap-4">
                        <div class="flex flex-col items-center gap-2">
                            <div
                                class="flex size-12 items-center justify-center rounded-xl bg-primary text-primary-foreground"
                            >
                                <AppLogoIcon class="size-7" />
                            </div>
                            <span class="text-sm font-semibold tracking-tight">
                                YachtUp · {{ $t('Work reports') }}
                            </span>
                        </div>
                        <div class="space-y-2 text-center">
                            <h1 class="text-xl font-semibold">
                                {{ title ? $t(title) : '' }}
                            </h1>
                            <p
                                v-if="description"
                                class="text-center text-sm text-muted-foreground"
                            >
                                {{ $t(description) }}
                            </p>
                        </div>
                    </div>
                    <slot />
                </div>
            </div>
        </div>
    </div>
</template>
