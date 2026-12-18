<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import PageContainer from '@/components/app/PageContainer.vue';
import PageHeader from '@/components/app/PageHeader.vue';
import { create, index } from '@/routes/work-orders';
import type { Option, PickerOption } from '@/types';
import WorkOrderForm from './WorkOrderForm.vue';

defineProps<{
    client: PickerOption | null;
    boat: PickerOption | null;
    types: Option<number>[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Jobs', href: index() },
            { title: 'New job', href: create() },
        ],
    },
});
</script>

<template>
    <Head :title="$t('New job')" />

    <PageContainer class="max-w-5xl">
        <PageHeader
            :title="$t('New job')"
            :description="
                $t('It starts as pending until a technician is assigned.')
            "
        />
        <WorkOrderForm :client="client" :boat="boat" :types="types" />
    </PageContainer>
</template>
