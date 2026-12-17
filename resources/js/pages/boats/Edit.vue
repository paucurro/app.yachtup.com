<script setup lang="ts">
import { Head, setLayoutProps } from '@inertiajs/vue3';
import PageContainer from '@/components/app/PageContainer.vue';
import PageHeader from '@/components/app/PageHeader.vue';
import { edit, index, show } from '@/routes/boats';
import type { Boat, Option } from '@/types';
import BoatForm from './BoatForm.vue';

const props = defineProps<{
    boat: { data: Boat };
    ports: Option<number>[];
}>();

setLayoutProps({
    breadcrumbs: [
        { title: 'Boats', href: index() },
        { title: props.boat.data.name, href: show(props.boat.data.id) },
        { title: 'Edit', href: edit(props.boat.data.id) },
    ],
});
</script>

<template>
    <Head :title="boat.data.name" />

    <PageContainer class="max-w-5xl">
        <PageHeader :title="$t('Edit boat')" :description="boat.data.name" />
        <BoatForm :boat="boat.data" :ports="ports" />
    </PageContainer>
</template>
