<script setup lang="ts">
import { Head, setLayoutProps } from '@inertiajs/vue3';
import PageContainer from '@/components/app/PageContainer.vue';
import PageHeader from '@/components/app/PageHeader.vue';
import { edit, index, show } from '@/routes/work-orders';
import type { Option, PickerOption, WorkOrder } from '@/types';
import WorkOrderForm from './WorkOrderForm.vue';

const props = defineProps<{
    workOrder: { data: WorkOrder };
    client: PickerOption;
    boat: PickerOption;
    types: Option<number>[];
}>();

setLayoutProps({
    breadcrumbs: [
        { title: 'Jobs', href: index() },
        {
            title: props.workOrder.data.code,
            href: show(props.workOrder.data.id),
        },
        { title: 'Edit', href: edit(props.workOrder.data.id) },
    ],
});
</script>

<template>
    <Head :title="workOrder.data.code" />

    <PageContainer class="max-w-5xl">
        <PageHeader
            :title="$t('Edit job')"
            :description="`${workOrder.data.code} · ${workOrder.data.title}`"
        />
        <WorkOrderForm
            :work-order="workOrder.data"
            :client="client"
            :boat="boat"
            :types="types"
        />
    </PageContainer>
</template>
