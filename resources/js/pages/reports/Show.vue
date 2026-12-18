<script setup lang="ts">
import { Head, setLayoutProps, usePage } from '@inertiajs/vue3';
import { MapPin } from '@lucide/vue';
import { computed } from 'vue';
import PageContainer from '@/components/app/PageContainer.vue';
import PageHeader from '@/components/app/PageHeader.vue';
import StatusBadge from '@/components/StatusBadge.vue';
import { formatDay } from '@/lib/i18n';
import { show as showReport } from '@/routes/reports';
import { index as myJobs } from '@/routes/my-jobs';
import { show as showWorkOrder } from '@/routes/work-orders';
import type { Option, PlannedMaterial, Report } from '@/types';

const props = defineProps<{
    report: { data: Report };
    plannedMaterials: PlannedMaterial[];
    entryTypes: Option<string>[];
    vehicles: Option<number>[];
}>();

const report = computed(() => props.report.data);
const isTechnician = computed(
    () => usePage().props.auth.user?.role === 'tecnico',
);

setLayoutProps({
    breadcrumbs: [
        isTechnician.value
            ? { title: 'My jobs', href: myJobs() }
            : {
                  title: props.report.data.work_order.code,
                  href: showWorkOrder(props.report.data.work_order.id),
              },
        {
            title: 'Report',
            href: showReport(props.report.data.id),
        },
    ],
});
</script>

<template>
    <Head :title="`${$t('Report')} · ${report.boat.name}`" />

    <PageContainer width="narrow">
        <PageHeader
            :title="report.boat.name"
            :description="`${report.work_order.code} · ${report.work_order.title}`"
        >
            <template #actions>
                <StatusBadge
                    :label="report.status.label"
                    :tone="report.status.tone"
                />
            </template>
        </PageHeader>

        <section class="grid gap-2 rounded-xl border bg-card p-4 text-sm">
            <p class="font-medium first-letter:uppercase">
                {{
                    formatDay(report.date, {
                        weekday: 'long',
                        day: 'numeric',
                        month: 'long',
                    })
                }}
                · {{ report.technician.name }}
            </p>
            <p class="flex items-start gap-2 text-muted-foreground">
                <MapPin class="mt-0.5 size-4 shrink-0" aria-hidden="true" />
                <span>
                    {{ report.boat.port ?? $t('No port') }}
                    <template v-if="report.boat.pontoon">
                        · {{ $t('Pontoon') }}
                        {{ report.boat.pontoon }}</template
                    >
                    <template v-if="report.boat.berth">
                        · {{ $t('Berth') }} {{ report.boat.berth }}</template
                    >
                </span>
            </p>
        </section>
    </PageContainer>
</template>
