<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import PageContainer from '@/components/app/PageContainer.vue';
import PageHeader from '@/components/app/PageHeader.vue';
import { index as configurationIndex } from '@/routes/configuration';
import { create, index } from '@/routes/work-order-types';
import type { Option } from '@/types';
import WorkOrderTypeForm from './WorkOrderTypeForm.vue';

defineProps<{
    modes: Option<string>[];
    fieldTypes: Option<string>[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Configuration', href: configurationIndex() },
            { title: 'Job types', href: index() },
            { title: 'New job type', href: create() },
        ],
    },
});
</script>

<template>
    <Head :title="$t('New job type')" />

    <PageContainer width="wide">
        <PageHeader :title="$t('New job type')" />
        <WorkOrderTypeForm :modes="modes" :field-types="fieldTypes" />
    </PageContainer>
</template>
