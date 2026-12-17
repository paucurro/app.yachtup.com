<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import PageContainer from '@/components/app/PageContainer.vue';
import PageHeader from '@/components/app/PageHeader.vue';
import { create, index } from '@/routes/clients';
import ClientForm from './ClientForm.vue';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Clients', href: index() },
            { title: 'New client', href: create() },
        ],
    },
});
</script>

<template>
    <Head :title="$t('New client')" />

    <PageContainer width="narrow" class="max-w-5xl">
        <PageHeader :title="$t('New client')" />
        <ClientForm />
    </PageContainer>
</template>
