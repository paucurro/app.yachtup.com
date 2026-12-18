<script setup lang="ts">
import { Head, setLayoutProps, usePage } from '@inertiajs/vue3';
import { MapPin } from '@lucide/vue';
import { computed, ref } from 'vue';
import ReportTimeEntryController from '@/actions/App/Http/Controllers/ReportTimeEntryController';
import PageContainer from '@/components/app/PageContainer.vue';
import PageHeader from '@/components/app/PageHeader.vue';
import TimeEntryDialog from '@/components/reports/TimeEntryDialog.vue';
import TimeTracker from '@/components/reports/TimeTracker.vue';
import TravelDialog from '@/components/reports/TravelDialog.vue';
import StatusBadge from '@/components/StatusBadge.vue';
import {
    AlertDialog,
    AlertDialogAction,
    AlertDialogCancel,
    AlertDialogContent,
    AlertDialogDescription,
    AlertDialogFooter,
    AlertDialogHeader,
    AlertDialogTitle,
} from '@/components/ui/alert-dialog';
import { useReport } from '@/composables/useReport';
import { formatDay, todayInMadrid } from '@/lib/i18n';
import { show as showReport } from '@/routes/reports';
import { index as myJobs } from '@/routes/my-jobs';
import { show as showWorkOrder } from '@/routes/work-orders';
import type {
    Option,
    PlannedMaterial,
    Report,
    TimeEntry,
    TimeEntryType,
} from '@/types';

const props = defineProps<{
    report: { data: Report };
    plannedMaterials: PlannedMaterial[];
    entryTypes: Option<string>[];
    vehicles: Option<number>[];
}>();

const { report, busy, errors, send } = useReport(() => props.report.data);
const canEdit = computed(() => report.value.can.update);
const isReportDay = computed(() => report.value.date === todayInMadrid());

/* Time slots */
const travelOpen = ref(false);
const entryDialogOpen = ref(false);
const editingEntry = ref<TimeEntry | null>(null);
const entryToDelete = ref<TimeEntry | null>(null);

function startEntry(type: TimeEntryType, extra: Record<string, unknown> = {}) {
    if (type === 'desplazamiento' && !('vehicle_id' in extra)) {
        travelOpen.value = true;

        return;
    }

    send(ReportTimeEntryController.start(report.value.id), {
        type,
        at: new Date().toISOString(),
        ...extra,
    });
}

function stopEntry() {
    send(ReportTimeEntryController.stop(report.value.id), {
        at: new Date().toISOString(),
    });
}

function openEntryDialog(entry: TimeEntry | null) {
    editingEntry.value = entry;
    errors.value = {};
    entryDialogOpen.value = true;
}

async function saveEntry(payload: Record<string, unknown>) {
    const action = editingEntry.value
        ? ReportTimeEntryController.update(editingEntry.value.id)
        : ReportTimeEntryController.store(report.value.id);

    if (await send(action, payload, { quiet: true })) {
        entryDialogOpen.value = false;
    }
}

function deleteEntry() {
    if (entryToDelete.value) {
        send(ReportTimeEntryController.destroy(entryToDelete.value.id));
        entryToDelete.value = null;
    }
}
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

        <TimeTracker
            :entries="report.time_entries"
            :entry-types="entryTypes"
            :can-edit="canEdit"
            :is-report-day="isReportDay"
            :busy="busy"
            @start="startEntry"
            @stop="stopEntry"
            @add="openEntryDialog(null)"
            @edit="openEntryDialog"
            @remove="entryToDelete = $event"
        />

        <TravelDialog
            v-model:open="travelOpen"
            :vehicles="vehicles"
            @confirm="startEntry('desplazamiento', $event)"
        />
        <TimeEntryDialog
            v-model:open="entryDialogOpen"
            :entry="editingEntry"
            :date="report.date"
            :entry-types="entryTypes"
            :vehicles="vehicles"
            :errors="errors"
            :busy="busy"
            @save="saveEntry"
        />
        <AlertDialog
            :open="!!entryToDelete"
            @update:open="(isOpen) => !isOpen && (entryToDelete = null)"
        >
            <AlertDialogContent>
                <AlertDialogHeader>
                    <AlertDialogTitle>
                        {{ $t('Delete this slot?') }}
                    </AlertDialogTitle>
                    <AlertDialogDescription>
                        {{
                            $t(
                                'Changes to the hours are recorded with who made them and when.',
                            )
                        }}
                    </AlertDialogDescription>
                </AlertDialogHeader>
                <AlertDialogFooter>
                    <AlertDialogCancel>{{ $t('Cancel') }}</AlertDialogCancel>
                    <AlertDialogAction @click="deleteEntry">
                        {{ $t('Delete') }}
                    </AlertDialogAction>
                </AlertDialogFooter>
            </AlertDialogContent>
        </AlertDialog>
    </PageContainer>
</template>
