<script setup lang="ts">
import { Head, Link, setLayoutProps } from '@inertiajs/vue3';
import {
    ArrowLeft,
    ArrowRight,
    Package,
    Paperclip,
    Pencil,
    Trash2,
} from '@lucide/vue';
import { computed, ref } from 'vue';
import WorkOrderController from '@/actions/App/Http/Controllers/Office/WorkOrderController';
import WorkOrderAttachmentController from '@/actions/App/Http/Controllers/Office/WorkOrderAttachmentController';
import WorkOrderStatusController from '@/actions/App/Http/Controllers/Office/WorkOrderStatusController';
import EmptyState from '@/components/app/EmptyState.vue';
import BillingDialog from '@/components/billing/BillingDialog.vue';
import ConfirmAction from '@/components/app/ConfirmAction.vue';
import PageContainer from '@/components/app/PageContainer.vue';
import PageHeader from '@/components/app/PageHeader.vue';
import AttachmentList from '@/components/attachments/AttachmentList.vue';
import AttachmentUploader from '@/components/attachments/AttachmentUploader.vue';
import StatusBadge from '@/components/StatusBadge.vue';
import { Button } from '@/components/ui/button';
import { formatDate, formatDay, formatMoney, formatNumber } from '@/lib/i18n';
import { show as showReport } from '@/routes/reports';
import { show as showBoat } from '@/routes/boats';
import { show as showClient } from '@/routes/clients';
import { edit, index, show } from '@/routes/work-orders';
import type { TechnicianOption, WorkOrder } from '@/types';
import PlanningSection from './PlanningSection.vue';

const props = defineProps<{
    workOrder: { data: WorkOrder };
    technicians: TechnicianOption[];
    can: { delete: boolean; plan: boolean; force: boolean };
}>();

const workOrder = computed(() => props.workOrder.data);

/* Invoicing and collecting ask for their data first. */
const billingOpen = ref(false);
const billingMode = computed(() => {
    const next = workOrder.value.next_status?.value;

    return next === 'facturado'
        ? 'invoice'
        : next === 'cobrado'
          ? 'collect'
          : null;
});

setLayoutProps({
    breadcrumbs: [
        { title: 'Jobs', href: index() },
        {
            title: props.workOrder.data.code,
            href: show(props.workOrder.data.id),
        },
    ],
});
</script>

<template>
    <Head :title="`${workOrder.code} · ${workOrder.title}`" />

    <PageContainer>
        <PageHeader :title="workOrder.title" :description="workOrder.code">
            <template #actions>
                <Button variant="outline" as-child>
                    <Link :href="edit(workOrder.id)">
                        <Pencil />
                        {{ $t('Edit') }}
                    </Link>
                </Button>
                <ConfirmAction
                    v-if="can.delete"
                    :action="WorkOrderController.destroy(workOrder.id)"
                    :title="$t('Delete :name?', { name: workOrder.code })"
                    :description="$t('This action cannot be undone.')"
                >
                    <Button variant="ghost" :aria-label="$t('Delete')">
                        <Trash2 class="text-destructive" />
                    </Button>
                </ConfirmAction>
            </template>
        </PageHeader>

        <div class="grid gap-6 lg:grid-cols-3">
            <section
                class="grid content-start gap-4 rounded-xl border bg-card p-4 md:p-6 lg:col-span-2"
            >
                <h2 class="font-semibold">{{ $t('Job details') }}</h2>
                <dl class="grid gap-4 text-sm sm:grid-cols-2">
                    <div>
                        <dt class="text-muted-foreground">
                            {{ $t('Client') }}
                        </dt>
                        <dd>
                            <Link
                                v-if="workOrder.client"
                                :href="showClient(workOrder.client.id)"
                                class="font-medium text-primary underline-offset-4 hover:underline"
                                >{{ workOrder.client.name }}</Link
                            >
                        </dd>
                    </div>
                    <div>
                        <dt class="text-muted-foreground">{{ $t('Boat') }}</dt>
                        <dd>
                            <Link
                                v-if="workOrder.boat"
                                :href="showBoat(workOrder.boat.id)"
                                class="font-medium text-primary underline-offset-4 hover:underline"
                                >{{ workOrder.boat.name }}</Link
                            >
                            <span
                                v-if="workOrder.boat?.port"
                                class="text-muted-foreground"
                            >
                                · {{ workOrder.boat.port }}</span
                            >
                        </dd>
                    </div>
                    <div>
                        <dt class="text-muted-foreground">
                            {{ $t('Job type') }}
                        </dt>
                        <dd
                            v-if="workOrder.type"
                            class="inline-flex items-center gap-2 font-medium"
                        >
                            <span
                                class="size-2.5 rounded-full"
                                :style="{
                                    backgroundColor: workOrder.type.color,
                                }"
                                aria-hidden="true"
                            />
                            {{ workOrder.type.name }}
                        </dd>
                    </div>
                    <div>
                        <dt class="text-muted-foreground">
                            {{ $t('Created') }}
                        </dt>
                        <dd class="font-medium">
                            {{ formatDate(workOrder.created_at) }}
                            <span
                                v-if="workOrder.creator"
                                class="font-normal text-muted-foreground"
                                >· {{ workOrder.creator }}</span
                            >
                        </dd>
                    </div>
                    <div class="sm:col-span-2">
                        <dt class="text-muted-foreground">
                            {{ $t('Description') }}
                        </dt>
                        <dd class="whitespace-pre-line">
                            {{ workOrder.description || '—' }}
                        </dd>
                    </div>
                </dl>
            </section>

            <section
                class="grid content-start gap-4 rounded-xl border bg-card p-4 md:p-6 lg:col-span-2 lg:row-start-3"
            >
                <h2 class="font-semibold">{{ $t('Reports') }}</h2>
                <ul
                    v-if="workOrder.reports?.length"
                    class="divide-y rounded-lg border text-sm"
                >
                    <li v-for="item in workOrder.reports" :key="item.id">
                        <Link
                            :href="showReport(item.id)"
                            class="flex flex-wrap items-center gap-x-4 gap-y-1 px-3 py-2.5 hover:bg-accent/50"
                        >
                            <span class="font-medium">{{
                                formatDay(item.date)
                            }}</span>
                            <span class="flex-1">{{ item.technician }}</span>
                            <StatusBadge
                                :label="item.status.label"
                                :tone="item.status.tone"
                            />
                        </Link>
                    </li>
                </ul>
                <p v-else class="text-sm text-muted-foreground">
                    {{
                        $t(
                            'The technicians start their reports from “My jobs” on the planned day.',
                        )
                    }}
                </p>
            </section>

            <section
                class="grid content-start gap-4 rounded-xl border bg-card p-4 md:p-6 lg:col-span-2 lg:row-start-4"
            >
                <h2 class="font-semibold">{{ $t('Planned materials') }}</h2>
                <ul
                    v-if="workOrder.materials?.length"
                    class="divide-y rounded-lg border text-sm"
                >
                    <li
                        v-for="material in workOrder.materials"
                        :key="material.id"
                        class="flex gap-4 px-3 py-2"
                    >
                        <span class="w-16 shrink-0 text-right tabular-nums">
                            {{ formatNumber(material.quantity) }}
                        </span>
                        <span>{{ material.description }}</span>
                    </li>
                </ul>
                <EmptyState
                    v-else
                    :icon="Package"
                    :title="$t('No planned materials')"
                    :description="
                        $t(
                            'Add them when editing the job, so the technician brings them.',
                        )
                    "
                />
            </section>

            <section
                class="grid content-start gap-4 rounded-xl border bg-card p-4 md:p-6 lg:col-span-2 lg:row-start-5"
            >
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <h2 class="font-semibold">{{ $t('Files') }}</h2>
                    <AttachmentUploader
                        :action="
                            WorkOrderAttachmentController.store(workOrder.id)
                        "
                    />
                </div>
                <AttachmentList
                    v-if="workOrder.attachments?.length"
                    :attachments="workOrder.attachments"
                    can-delete
                />
                <EmptyState
                    v-else
                    :icon="Paperclip"
                    :title="$t('No files yet')"
                    :description="
                        $t(
                            'Photos of the damage, quotes or manuals the technician should see.',
                        )
                    "
                />
            </section>

            <PlanningSection
                class="lg:col-span-2 lg:row-start-2"
                :work-order-id="workOrder.id"
                :assignments="workOrder.assignments ?? []"
                :technicians="technicians"
                :can-plan="can.plan"
                :can-force="can.force"
            />

            <section
                class="grid content-start gap-4 rounded-xl border bg-card p-4 md:p-6 lg:row-span-2"
            >
                <div class="flex items-center justify-between gap-3">
                    <h2 class="font-semibold">{{ $t('Status') }}</h2>
                    <StatusBadge
                        :label="workOrder.status.label"
                        :tone="workOrder.status.tone"
                    />
                </div>

                <div class="grid gap-2">
                    <Button
                        v-if="billingMode"
                        class="w-full justify-between"
                        @click="billingOpen = true"
                    >
                        {{
                            $t('Advance to :status', {
                                status: workOrder.next_status?.label ?? '',
                            })
                        }}
                        <ArrowRight />
                    </Button>
                    <ConfirmAction
                        v-if="workOrder.next_status && !billingMode"
                        :action="WorkOrderStatusController(workOrder.id)"
                        :data="{ status: workOrder.next_status.value }"
                        :title="
                            $t('Move the job to “:status”?', {
                                status: workOrder.next_status.label,
                            })
                        "
                        :confirm-label="$t('Change status')"
                        :destructive="false"
                    >
                        <Button class="w-full justify-between">
                            {{
                                $t('Advance to :status', {
                                    status: workOrder.next_status.label,
                                })
                            }}
                            <ArrowRight />
                        </Button>
                    </ConfirmAction>
                    <ConfirmAction
                        v-if="workOrder.previous_status"
                        :action="WorkOrderStatusController(workOrder.id)"
                        :data="{ status: workOrder.previous_status.value }"
                        :title="
                            $t('Move the job back to “:status”?', {
                                status: workOrder.previous_status.label,
                            })
                        "
                        :confirm-label="$t('Change status')"
                        :destructive="false"
                    >
                        <Button variant="outline" class="w-full justify-start">
                            <ArrowLeft />
                            {{
                                $t('Back to :status', {
                                    status: workOrder.previous_status.label,
                                })
                            }}
                        </Button>
                    </ConfirmAction>
                </div>

                <dl
                    v-if="workOrder.invoice_number"
                    class="grid grid-cols-2 gap-3 rounded-lg border p-3 text-sm"
                >
                    <div>
                        <dt class="text-muted-foreground">
                            {{ $t('Invoice') }}
                        </dt>
                        <dd class="font-mono text-xs">
                            {{ workOrder.invoice_number }}
                        </dd>
                    </div>
                    <div>
                        <dt class="text-muted-foreground">
                            {{ $t('Invoice date') }}
                        </dt>
                        <dd>
                            {{
                                workOrder.invoiced_on
                                    ? formatDay(workOrder.invoiced_on)
                                    : '—'
                            }}
                        </dd>
                    </div>
                    <div>
                        <dt class="text-muted-foreground">
                            {{ $t('Amount') }}
                        </dt>
                        <dd class="tabular-nums">
                            {{
                                workOrder.invoiced_amount === null
                                    ? '—'
                                    : formatMoney(workOrder.invoiced_amount)
                            }}
                        </dd>
                    </div>
                    <div v-if="workOrder.paid_on">
                        <dt class="text-muted-foreground">
                            {{ $t('Payment date') }}
                        </dt>
                        <dd>{{ formatDay(workOrder.paid_on) }}</dd>
                    </div>
                </dl>

                <BillingDialog
                    v-if="billingMode"
                    v-model:open="billingOpen"
                    :work-order="workOrder"
                    :mode="billingMode"
                />

                <div v-if="workOrder.status_changes?.length" class="grid gap-3">
                    <h3 class="text-sm font-medium text-muted-foreground">
                        {{ $t('History') }}
                    </h3>
                    <ol class="grid gap-3 border-l pl-4">
                        <li
                            v-for="change in workOrder.status_changes"
                            :key="change.id"
                            class="grid gap-0.5 text-sm"
                        >
                            <span class="font-medium">
                                <template v-if="change.from">
                                    {{ change.from.label }} →
                                </template>
                                {{ change.to.label }}
                            </span>
                            <span class="text-xs text-muted-foreground">
                                {{ formatDate(change.created_at, true) }} ·
                                {{
                                    change.automatic
                                        ? $t('Automatic')
                                        : (change.user ?? '—')
                                }}
                            </span>
                        </li>
                    </ol>
                </div>
            </section>
        </div>
    </PageContainer>
</template>
