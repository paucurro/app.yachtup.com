<script setup lang="ts">
import { Head, Link, setLayoutProps } from '@inertiajs/vue3';
import { ClipboardPen, Clock, MapPin, Users } from '@lucide/vue';
import { computed, ref } from 'vue';
import OpenReportController from '@/actions/App/Http/Controllers/Technician/OpenReportController';
import PageContainer from '@/components/app/PageContainer.vue';
import PageHeader from '@/components/app/PageHeader.vue';
import StickyActionBar from '@/components/app/StickyActionBar.vue';
import AttachmentList from '@/components/attachments/AttachmentList.vue';
import TechSheetDetails from '@/components/boats/TechSheetDetails.vue';
import StatusBadge from '@/components/StatusBadge.vue';
import { Button } from '@/components/ui/button';
import { formatDay, formatNumber } from '@/lib/i18n';
import { index, show } from '@/routes/my-jobs';
import type { MyAssignment } from '@/types';

const props = defineProps<{
    assignment: { data: MyAssignment };
    teammates: string[];
}>();

const assignment = computed(() => props.assignment.data);
const workOrder = computed(() => assignment.value.work_order);
const boat = computed(() => assignment.value.boat);
const opening = ref(false);

setLayoutProps({
    breadcrumbs: [
        { title: 'My jobs', href: index() },
        {
            title: props.assignment.data.work_order.code,
            href: show(props.assignment.data.id),
        },
    ],
});

const reportLabel = computed(() => {
    const report = assignment.value.report;

    if (!report) {
        return 'Start report';
    }

    return report.status.value === 'borrador'
        ? 'Continue report'
        : 'View report';
});
</script>

<template>
    <Head :title="`${workOrder.code} · ${boat.name}`" />

    <PageContainer width="narrow">
        <PageHeader :title="boat.name" :description="workOrder.title">
            <template #actions>
                <StatusBadge
                    v-if="assignment.report"
                    :label="assignment.report.status.label"
                    :tone="assignment.report.status.tone"
                />
            </template>
        </PageHeader>

        <section class="grid gap-3 rounded-xl border bg-card p-4 text-sm">
            <p class="flex items-start gap-2">
                <Clock class="mt-0.5 size-4 shrink-0" aria-hidden="true" />
                <span>
                    <span
                        class="inline-block font-medium first-letter:uppercase"
                        >{{
                            formatDay(assignment.date, {
                                weekday: 'long',
                                day: 'numeric',
                                month: 'long',
                            })
                        }}</span
                    >
                    <template v-if="assignment.starts_at">
                        · {{ assignment.starts_at
                        }}<template v-if="assignment.ends_at"
                            >–{{ assignment.ends_at }}</template
                        >
                    </template>
                </span>
            </p>
            <p class="flex items-start gap-2">
                <MapPin class="mt-0.5 size-4 shrink-0" aria-hidden="true" />
                <span>
                    <span class="font-medium">{{
                        boat.port ?? $t('No port')
                    }}</span>
                    <template v-if="boat.pontoon">
                        · {{ $t('Pontoon') }} {{ boat.pontoon }}</template
                    >
                    <template v-if="boat.berth">
                        · {{ $t('Berth') }} {{ boat.berth }}</template
                    >
                </span>
            </p>
            <p v-if="teammates.length" class="flex items-start gap-2">
                <Users class="mt-0.5 size-4 shrink-0" aria-hidden="true" />
                <span>{{
                    $t('With :names', { names: teammates.join(', ') })
                }}</span>
            </p>
        </section>

        <section class="grid gap-3 rounded-xl border bg-card p-4 md:p-6">
            <h2 class="font-semibold">{{ $t('What to do') }}</h2>
            <dl class="grid gap-3 text-sm sm:grid-cols-2">
                <div>
                    <dt class="text-muted-foreground">{{ $t('Job') }}</dt>
                    <dd class="font-medium">
                        {{ workOrder.code }} · {{ workOrder.title }}
                    </dd>
                </div>
                <div v-if="workOrder.type">
                    <dt class="text-muted-foreground">
                        {{ $t('Job type') }}
                    </dt>
                    <dd class="inline-flex items-center gap-2 font-medium">
                        <span
                            class="size-2.5 rounded-full"
                            :style="{ backgroundColor: workOrder.type.color }"
                            aria-hidden="true"
                        />
                        {{ workOrder.type.name }}
                    </dd>
                </div>
                <div v-if="workOrder.client">
                    <dt class="text-muted-foreground">{{ $t('Client') }}</dt>
                    <dd class="font-medium">{{ workOrder.client }}</dd>
                </div>
                <div v-if="boat.model || boat.registration">
                    <dt class="text-muted-foreground">{{ $t('Boat') }}</dt>
                    <dd class="font-medium">
                        {{
                            [boat.model, boat.registration]
                                .filter(Boolean)
                                .join(' · ')
                        }}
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
                <div v-if="boat.notes" class="sm:col-span-2">
                    <dt class="text-muted-foreground">
                        {{ $t('Boat notes') }}
                    </dt>
                    <dd class="whitespace-pre-line">{{ boat.notes }}</dd>
                </div>
            </dl>
        </section>

        <section
            v-if="workOrder.materials?.length"
            class="grid gap-3 rounded-xl border bg-card p-4 md:p-6"
        >
            <h2 class="font-semibold">{{ $t('Planned materials') }}</h2>
            <ul class="divide-y rounded-lg border text-sm">
                <li
                    v-for="material in workOrder.materials"
                    :key="material.id"
                    class="flex gap-4 px-3 py-2"
                >
                    <span class="w-14 shrink-0 text-right tabular-nums">
                        {{ formatNumber(material.quantity) }}
                    </span>
                    <span>{{ material.description }}</span>
                </li>
            </ul>
        </section>

        <section
            v-if="boat.tech_sheet"
            class="grid gap-3 rounded-xl border bg-card p-4 md:p-6"
        >
            <h2 class="font-semibold">{{ $t('Technical sheet') }}</h2>
            <TechSheetDetails :sheet="boat.tech_sheet" />
        </section>

        <section
            v-if="workOrder.attachments?.length"
            class="grid gap-3 rounded-xl border bg-card p-4 md:p-6"
        >
            <h2 class="font-semibold">{{ $t('Files') }}</h2>
            <AttachmentList :attachments="workOrder.attachments" />
        </section>

        <StickyActionBar>
            <p
                v-if="!assignment.report && !assignment.can_open_report"
                class="mr-auto text-sm text-muted-foreground"
            >
                {{ $t('You can start the report on the day of the job.') }}
            </p>
            <Button
                v-if="assignment.report || assignment.can_open_report"
                size="lg"
                class="w-full sm:w-auto"
                as-child
            >
                <Link
                    :href="OpenReportController(assignment.id)"
                    method="post"
                    as="button"
                    :disabled="opening"
                    @start="opening = true"
                    @finish="opening = false"
                >
                    <ClipboardPen />
                    {{ $t(reportLabel) }}
                </Link>
            </Button>
        </StickyActionBar>
    </PageContainer>
</template>
