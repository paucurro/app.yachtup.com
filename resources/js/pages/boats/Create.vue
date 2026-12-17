<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import PageContainer from '@/components/app/PageContainer.vue';
import PageHeader from '@/components/app/PageHeader.vue';
import { create, index } from '@/routes/boats';
import type { Option } from '@/types';
import BoatForm from './BoatForm.vue';

defineProps<{
    client: { id: number; name: string } | null;
    ports: Option<number>[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Boats', href: index() },
            { title: 'New boat', href: create() },
        ],
    },
});
</script>

<template>
    <Head :title="$t('New boat')" />

    <PageContainer class="max-w-5xl">
        <PageHeader :title="$t('New boat')" />
        <BoatForm :client="client" :ports="ports" />
    </PageContainer>
</template>
