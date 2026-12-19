<script setup lang="ts">
import { Head, setLayoutProps, usePage } from '@inertiajs/vue3';
import {
    FileDown,
    MapPin,
    PenLine,
    RotateCcw,
    Send,
    WifiOff,
} from '@lucide/vue';
import { computed, reactive, ref } from 'vue';
import ReportAttachmentController from '@/actions/App/Http/Controllers/ReportAttachmentController';
import ReportController from '@/actions/App/Http/Controllers/ReportController';
import ReportStatusController from '@/actions/App/Http/Controllers/ReportStatusController';
import ReportTimeEntryController from '@/actions/App/Http/Controllers/ReportTimeEntryController';
import ConfirmAction from '@/components/app/ConfirmAction.vue';
import DynamicFields from '@/components/app/DynamicFields.vue';
import FormField from '@/components/app/FormField.vue';
import PageContainer from '@/components/app/PageContainer.vue';
import PageHeader from '@/components/app/PageHeader.vue';
import StickyActionBar from '@/components/app/StickyActionBar.vue';
import AttachmentList from '@/components/attachments/AttachmentList.vue';
import AttachmentUploader from '@/components/attachments/AttachmentUploader.vue';
import ReportHistory from '@/components/reports/ReportHistory.vue';
import ReportMaterials from '@/components/reports/ReportMaterials.vue';
import type {
    NewLine,
    PlannedLine,
} from '@/components/reports/ReportMaterials.vue';
import SignatureDialog from '@/components/reports/SignatureDialog.vue';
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
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import { Textarea } from '@/components/ui/textarea';
import { useAutosave } from '@/composables/useAutosave';
import { useReport } from '@/composables/useReport';
import { formatDate, formatDay, todayInMadrid, trans } from '@/lib/i18n';
import { toast } from 'vue-sonner';
import { show as showReport } from '@/routes/reports';
import { index as myJobs } from '@/routes/my-jobs';
import { show as showWorkOrder } from '@/routes/work-orders';
import type {
    FieldAnswer,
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

const {
    report,
    busy,
    errors,
    send,
    flushQueue,
    pending,
    online,
    queuedContent,
} = useReport(() => props.report.data, {
    type: (type) =>
        props.entryTypes.find((option) => option.value === type)?.label ?? type,
    vehicle: (id) =>
        props.vehicles.find((option) => option.value === id)?.label ?? null,
});
const canEdit = computed(() => report.value.can.update);
const isReportDay = computed(() => report.value.date === todayInMadrid());

/* Answers, free text and materials: a local draft saved a moment after each change. */
const MAX_MATERIAL_LINES = 10;
const initial = props.report.data;
const saved = queuedContent as {
    answers?: Record<string, FieldAnswer>;
    free_text?: string | null;
    materials?: {
        origin: string;
        work_order_material_id?: number | null;
        quantity: number | string;
        description: string;
    }[];
} | null;
const startMaterials = saved?.materials
    ? saved.materials.map((line, index) => ({
          id: -index,
          work_order_material_id: line.work_order_material_id ?? null,
          origin: line.origin as 'previsto' | 'nuevo',
          quantity: Number(line.quantity),
          description: line.description,
      }))
    : initial.materials;
const draft = reactive({
    answers: { ...(saved?.answers ?? initial.answers) } as Record<
        string,
        FieldAnswer
    >,
    free_text: saved?.free_text ?? initial.free_text ?? '',
    planned: props.plannedMaterials.map((material): PlannedLine => {
        const used = startMaterials.find(
            (line) => line.work_order_material_id === material.id,
        );

        return {
            work_order_material_id: material.id,
            description: material.description,
            planned: material.quantity,
            used: !!used,
            quantity: used?.quantity ?? material.quantity,
        };
    }),
    added: startMaterials
        .filter((line) => line.origin === 'nuevo')
        .map((line): NewLine => ({
            key: String(line.id),
            quantity: line.quantity,
            description: line.description,
        })),
});

function contentPayload() {
    return {
        answers: draft.answers,
        free_text: draft.free_text,
        materials: [
            ...draft.planned
                .filter((line) => line.used)
                .map((line) => ({
                    origin: 'previsto',
                    work_order_material_id: line.work_order_material_id,
                    quantity: line.quantity,
                    description: line.description,
                })),
            ...draft.added
                .filter((line) => line.description.trim() !== '')
                .map((line) => ({
                    origin: 'nuevo',
                    quantity: line.quantity,
                    description: line.description,
                })),
        ],
    };
}

const autosave = useAutosave(
    () => draft,
    () =>
        send(ReportController.update(report.value.id), contentPayload(), {
            quiet: true,
            queueAs: 'content',
        }),
    { enabled: () => canEdit.value },
);

const autosaveText = computed(() => {
    switch (autosave.state.value) {
        case 'saving':
            return trans('Saving…');
        case 'pending':
            return trans('Unsaved changes');
        case 'error':
            return (
                Object.values(errors.value)[0] ??
                trans('Could not save the changes.')
            );
        default:
            return autosave.savedAt.value
                ? trans('Saved at :time', {
                      time: autosave.savedAt.value.toLocaleTimeString(
                          undefined,
                          { hour: '2-digit', minute: '2-digit' },
                      ),
                  })
                : '';
    }
});

const answerErrors = computed(() =>
    Object.fromEntries(
        Object.entries(errors.value)
            .filter(([key]) => key.startsWith('answers.'))
            .map(([key, message]) => [key.slice(8), message]),
    ),
);

const isFreeTextMode = computed(
    () => report.value.work_order.type.mode === 'texto_libre',
);

/* Sending and signing */
const signOpen = ref(false);

/** Sending and signing check what the server has: everything must be there first. */
async function everythingSaved(): Promise<boolean> {
    if (!(await autosave.flush())) {
        toast.error(
            Object.values(errors.value)[0] ??
                trans('Could not save the changes.'),
        );

        return false;
    }

    if (!(await flushQueue())) {
        toast.error(
            trans('Wait until the changes made without coverage are sent.'),
        );

        return false;
    }

    return true;
}

async function submitReport() {
    if (!(await everythingSaved())) {
        return;
    }

    if (await send(ReportStatusController.submit(report.value.id))) {
        toast.success(trans('Report sent to the office.'));
    }
}

async function openSignature() {
    if (!(await everythingSaved())) {
        return;
    }

    errors.value = {};
    signOpen.value = true;
}

async function signReport(payload: Record<string, unknown>) {
    if (
        await send(ReportStatusController.sign(report.value.id), payload, {
            quiet: true,
        })
    ) {
        signOpen.value = false;
        toast.success(trans('Report signed.'));

        return;
    }

    // Missing data of the report itself: close the dialog so it can be seen.
    if (
        !['signature', 'signed_by', 'email'].some((key) => key in errors.value)
    ) {
        signOpen.value = false;
        toast.error(
            Object.values(errors.value)[0] ??
                trans('Could not save the changes.'),
        );
    }
}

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

    send(
        ReportTimeEntryController.start(report.value.id),
        { type, at: new Date().toISOString(), ...extra },
        { queueAs: 'start' },
    );
}

function stopEntry() {
    send(
        ReportTimeEntryController.stop(report.value.id),
        { at: new Date().toISOString() },
        { queueAs: 'stop' },
    );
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

        <p
            v-if="!online || pending"
            class="flex items-start gap-2 rounded-lg border border-warning/40 bg-warning/15 p-3 text-sm"
            role="status"
        >
            <WifiOff class="mt-0.5 size-4 shrink-0" aria-hidden="true" />
            <span>
                <template v-if="!online">
                    {{
                        $t(
                            'No coverage. Time slots and what you write are kept on this phone and sent when there is connection. Photos, sending and signing need connection.',
                        )
                    }}
                </template>
                <template v-if="pending">
                    {{
                        $t('Changes waiting to be sent: :count', {
                            count: pending,
                        })
                    }}
                </template>
            </span>
        </p>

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

        <section
            class="grid gap-4 rounded-xl border bg-card p-4 md:p-6"
            aria-labelledby="work-heading"
        >
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h2 id="work-heading" class="font-semibold">
                    {{ $t('Work done') }}
                </h2>
                <span
                    v-if="canEdit && autosaveText"
                    class="text-xs"
                    :class="
                        autosave.state.value === 'error'
                            ? 'text-destructive'
                            : 'text-muted-foreground'
                    "
                    role="status"
                >
                    {{ autosaveText }}
                </span>
            </div>

            <DynamicFields
                v-if="
                    !isFreeTextMode &&
                    report.work_order.type.fields_schema.length
                "
                v-model="draft.answers"
                :schema="report.work_order.type.fields_schema"
                id-prefix="answer"
                :errors="answerErrors"
                :disabled="!canEdit"
            />

            <FormField
                :label="
                    isFreeTextMode
                        ? $t('Description of the work')
                        : $t('Additional notes')
                "
                for="report-free-text"
                :error="errors.free_text"
                :required="isFreeTextMode"
            >
                <Textarea
                    id="report-free-text"
                    v-model="draft.free_text"
                    :rows="isFreeTextMode ? 8 : 4"
                    :disabled="!canEdit"
                />
            </FormField>
        </section>

        <ReportMaterials
            v-model:planned="draft.planned"
            v-model:added="draft.added"
            :disabled="!canEdit"
            :max="MAX_MATERIAL_LINES"
        />

        <section
            class="grid gap-4 rounded-xl border bg-card p-4 md:p-6"
            aria-labelledby="photos-heading"
        >
            <div class="flex flex-wrap items-center justify-between gap-3">
                <h2 id="photos-heading" class="font-semibold">
                    {{ $t('Photos') }}
                </h2>
                <AttachmentUploader
                    v-if="canEdit"
                    :action="ReportAttachmentController.store(report.id)"
                    :label="$t('Add photos')"
                />
            </div>
            <AttachmentList
                v-if="report.attachments.length"
                :attachments="report.attachments"
                :can-delete="canEdit"
            />
            <p v-else class="text-sm text-muted-foreground">
                {{ $t('No photos yet.') }}
            </p>
        </section>

        <section
            v-if="report.signed_at"
            class="grid gap-1 rounded-xl border border-success/40 bg-success/10 p-4 text-sm"
        >
            <p class="font-semibold">
                {{ $t('Signed by :name', { name: report.signed_by ?? '' }) }}
            </p>
            <p class="text-muted-foreground">
                {{ formatDate(report.signed_at, true) }}
            </p>
        </section>

        <p
            v-if="errors.time_entries"
            class="rounded-lg border border-destructive/40 bg-destructive/10 p-3 text-sm text-destructive"
            role="alert"
        >
            {{ errors.time_entries }}
        </p>

        <ReportHistory
            v-if="!isTechnician && report.logs?.length"
            :logs="report.logs"
        />

        <StickyActionBar
            v-if="
                report.can.submit ||
                report.can.sign ||
                report.can.reopen ||
                report.has_pdf
            "
        >
            <Button v-if="report.has_pdf" variant="outline" as-child>
                <a
                    :href="ReportStatusController.pdf.url(report.id)"
                    target="_blank"
                    rel="noopener"
                >
                    <FileDown />
                    {{ $t('PDF') }}
                </a>
            </Button>
            <ConfirmAction
                v-if="report.can.reopen"
                :action="ReportStatusController.reopen(report.id)"
                :title="$t('Reopen the report?')"
                :description="
                    $t(
                        'It goes back to draft so the technician can change it. The signature and its PDF are removed; the history keeps who signed.',
                    )
                "
                :confirm-label="$t('Reopen')"
            >
                <Button variant="outline">
                    <RotateCcw />
                    {{ $t('Reopen') }}
                </Button>
            </ConfirmAction>
            <Button
                v-if="report.can.submit"
                variant="outline"
                size="lg"
                class="flex-1 sm:flex-none"
                :disabled="busy || !online"
                @click="submitReport"
            >
                <Spinner v-if="busy && !signOpen" />
                <Send v-else />
                {{ $t('Send without signature') }}
            </Button>
            <Button
                v-if="report.can.sign"
                size="lg"
                class="flex-1 sm:flex-none"
                :disabled="busy || !online"
                @click="openSignature"
            >
                <PenLine />
                {{ $t('Client signature') }}
            </Button>
        </StickyActionBar>

        <SignatureDialog
            v-model:open="signOpen"
            :client-email="report.work_order.client.email"
            :errors="errors"
            :busy="busy"
            @sign="signReport"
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
