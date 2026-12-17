<script setup lang="ts">
import AppLogoIcon from '@/components/AppLogoIcon.vue';
import logo from '../../images/logo.png';
</script>

<template>
    <!-- Collapsed sidebar: only the gear fits. -->
    <AppLogoIcon
        class="hidden size-8 shrink-0 group-data-[collapsible=icon]:block"
    />
    <div
        class="flex min-w-0 flex-1 flex-col group-data-[collapsible=icon]:hidden"
    >
        <img
            :src="logo"
            alt="YachtUp"
            width="448"
            height="138"
            class="h-8 w-auto self-start"
        />
        <span class="truncate text-xs leading-tight text-muted-foreground">{{
            $t('Work reports')
        }}</span>
    </div>
</template>
