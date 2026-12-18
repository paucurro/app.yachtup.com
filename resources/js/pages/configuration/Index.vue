<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import {
    CalendarHeart,
    CalendarOff,
    ChevronRight,
    ClipboardList,
    MonitorSmartphone,
    Truck,
} from '@lucide/vue';
import PageContainer from '@/components/app/PageContainer.vue';
import PageHeader from '@/components/app/PageHeader.vue';
import { index as configurationIndex } from '@/routes/configuration';
import { index as absenceTypesIndex } from '@/routes/absence-types';
import { index as displayScreensIndex } from '@/routes/display-screens';
import { index as holidaysIndex } from '@/routes/holidays';
import { index as vehiclesIndex } from '@/routes/vehicles';
import { index as workOrderTypesIndex } from '@/routes/work-order-types';

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Configuration', href: configurationIndex() }],
    },
});

const sections = [
    {
        title: 'Job types',
        description:
            'Calendar colour and the report form for each kind of job.',
        href: workOrderTypesIndex(),
        icon: ClipboardList,
    },
    {
        title: 'Vehicles',
        description: 'Vans, cars and tenders used to travel to the boats.',
        href: vehiclesIndex(),
        icon: Truck,
    },
    {
        title: 'Absence types',
        description: 'Holidays, sick leave… and whether they block planning.',
        href: absenceTypesIndex(),
        icon: CalendarOff,
    },
    {
        title: 'Holidays',
        description: 'National, Balearic and local public holidays.',
        href: holidaysIndex(),
        icon: CalendarHeart,
    },
    {
        title: 'Screens',
        description:
            'Workshop screens that show the calendar without logging in.',
        href: displayScreensIndex(),
        icon: MonitorSmartphone,
    },
];
</script>

<template>
    <Head :title="$t('Configuration')" />

    <PageContainer>
        <PageHeader
            :title="$t('Configuration')"
            :description="$t('Lists used across the app.')"
        />

        <ul class="grid gap-3 sm:grid-cols-2">
            <li v-for="section in sections" :key="section.title">
                <Link
                    :href="section.href"
                    class="flex min-h-20 items-center gap-4 rounded-xl border bg-card p-4 transition-colors hover:bg-accent focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                >
                    <span
                        class="flex size-10 shrink-0 items-center justify-center rounded-lg bg-primary/10 text-primary"
                    >
                        <component :is="section.icon" class="size-5" />
                    </span>
                    <span class="flex-1">
                        <span class="block font-medium">{{
                            $t(section.title)
                        }}</span>
                        <span class="block text-sm text-muted-foreground">{{
                            $t(section.description)
                        }}</span>
                    </span>
                    <ChevronRight
                        class="size-5 text-muted-foreground"
                        aria-hidden="true"
                    />
                </Link>
            </li>
        </ul>
    </PageContainer>
</template>
