<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import AppLogo from '@/components/AppLogo.vue';
import Breadcrumbs from '@/components/Breadcrumbs.vue';
import { SidebarTrigger } from '@/components/ui/sidebar';
import { dashboard } from '@/routes';
import type { BreadcrumbItem } from '@/types';

withDefaults(
    defineProps<{
        breadcrumbs?: BreadcrumbItem[];
    }>(),
    {
        breadcrumbs: () => [],
    },
);
</script>

<template>
    <header
        class="sticky top-0 z-30 flex h-14 shrink-0 items-center gap-2 border-b border-sidebar-border/70 bg-background/95 px-4 pt-[env(safe-area-inset-top)] backdrop-blur transition-[width,height] ease-linear md:static md:h-16 md:bg-transparent md:px-4 md:backdrop-blur-none md:group-has-data-[collapsible=icon]/sidebar-wrapper:h-12"
    >
        <!-- Mobile: brand only; navigation lives in the bottom bar. -->
        <Link :href="dashboard()" class="flex items-center gap-2 md:hidden">
            <AppLogo />
        </Link>

        <div class="hidden items-center gap-2 md:flex">
            <SidebarTrigger class="-ml-1" />
            <Breadcrumbs
                v-if="breadcrumbs && breadcrumbs.length > 0"
                :breadcrumbs="breadcrumbs"
            />
        </div>
    </header>
</template>
