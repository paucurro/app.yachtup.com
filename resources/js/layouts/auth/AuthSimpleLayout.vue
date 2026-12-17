<script setup lang="ts">
import LanguageSwitcher from '@/components/LanguageSwitcher.vue';
import logo from '../../../images/logo.png';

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
                            <img
                                :src="logo"
                                alt="YachtUp"
                                width="448"
                                height="138"
                                class="h-20 w-auto"
                            />
                            <span
                                class="text-sm font-semibold tracking-tight text-muted-foreground"
                            >
                                {{ $t('Work reports') }}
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
