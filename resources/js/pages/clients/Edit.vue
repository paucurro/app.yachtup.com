<script setup lang="ts">
import { Head, setLayoutProps } from '@inertiajs/vue3';
import PageContainer from '@/components/app/PageContainer.vue';
import PageHeader from '@/components/app/PageHeader.vue';
import { edit, index, show } from '@/routes/clients';
import type { Client } from '@/types';
import ClientForm from './ClientForm.vue';

const props = defineProps<{
    client: { data: Client };
}>();

setLayoutProps({
    breadcrumbs: [
        { title: 'Clients', href: index() },
        { title: props.client.data.name, href: show(props.client.data.id) },
        { title: 'Edit', href: edit(props.client.data.id) },
    ],
});
</script>

<template>
    <Head :title="client.data.name" />

    <PageContainer width="narrow" class="max-w-5xl">
        <PageHeader
            :title="$t('Edit client')"
            :description="client.data.name"
        />
        <ClientForm :client="client.data" />
    </PageContainer>
</template>
