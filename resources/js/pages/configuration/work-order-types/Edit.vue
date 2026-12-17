<script setup lang="ts">
import { Head, setLayoutProps } from '@inertiajs/vue3';
import PageContainer from '@/components/app/PageContainer.vue';
import PageHeader from '@/components/app/PageHeader.vue';
import { index as configurationIndex } from '@/routes/configuration';
import { edit, index } from '@/routes/work-order-types';
import type { Option, WorkOrderType } from '@/types';
import WorkOrderTypeForm from './WorkOrderTypeForm.vue';

const props = defineProps<{
    workOrderType: { data: WorkOrderType };
    modes: Option<string>[];
    fieldTypes: Option<string>[];
}>();

setLayoutProps({
    breadcrumbs: [
        { title: 'Configuration', href: configurationIndex() },
        { title: 'Job types', href: index() },
        {
            title: props.workOrderType.data.name,
            href: edit(props.workOrderType.data.id),
        },
    ],
});
</script>

<template>
    <Head :title="workOrderType.data.name" />

    <PageContainer width="wide">
        <PageHeader
            :title="$t('Edit job type')"
            :description="workOrderType.data.name"
        />
        <WorkOrderTypeForm
            :work-order-type="workOrderType.data"
            :modes="modes"
            :field-types="fieldTypes"
        />
    </PageContainer>
</template>
