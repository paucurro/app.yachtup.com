<script setup lang="ts">
import { Head, Link, setLayoutProps } from '@inertiajs/vue3';
import { Mail, Pencil, Phone, Plus, Sailboat, Trash2 } from '@lucide/vue';
import { computed } from 'vue';
import ClientController from '@/actions/App/Http/Controllers/Office/ClientController';
import ConfirmAction from '@/components/app/ConfirmAction.vue';
import PageContainer from '@/components/app/PageContainer.vue';
import PageHeader from '@/components/app/PageHeader.vue';
import { Button } from '@/components/ui/button';
import { create as createBoat, show as showBoat } from '@/routes/boats';
import { edit, index, show } from '@/routes/clients';
import type { Client } from '@/types';

const props = defineProps<{
    client: { data: Client };
}>();

const client = computed(() => props.client.data);

setLayoutProps({
    breadcrumbs: [
        { title: 'Clients', href: index() },
        { title: props.client.data.name, href: show(props.client.data.id) },
    ],
});

const fullAddress = computed(() =>
    [
        client.value.address,
        [client.value.postal_code, client.value.city].filter(Boolean).join(' '),
        client.value.province,
    ]
        .filter(Boolean)
        .join(', '),
);
</script>

<template>
    <Head :title="client.name" />

    <PageContainer>
        <PageHeader
            :title="client.name"
            :description="
                client.factusol_code
                    ? $t('Factusol code: :code', { code: client.factusol_code })
                    : undefined
            "
        >
            <template #actions>
                <Button variant="outline" as-child>
                    <Link :href="edit(client.id)">
                        <Pencil />
                        {{ $t('Edit') }}
                    </Link>
                </Button>
                <ConfirmAction
                    :action="ClientController.destroy(client.id)"
                    :title="$t('Delete :name?', { name: client.name })"
                    :description="
                        $t(
                            'The client and their contacts will be deleted. This action cannot be undone.',
                        )
                    "
                >
                    <Button variant="ghost" :aria-label="$t('Delete')">
                        <Trash2 class="text-destructive" />
                    </Button>
                </ConfirmAction>
            </template>
        </PageHeader>

        <div class="grid gap-6 lg:grid-cols-3">
            <section class="rounded-xl border bg-card p-4 md:p-6">
                <h2 class="mb-4 font-semibold">{{ $t('Client details') }}</h2>
                <dl class="grid gap-3 text-sm">
                    <div>
                        <dt class="text-muted-foreground">
                            {{ $t('Tax ID') }}
                        </dt>
                        <dd class="font-medium">{{ client.tax_id || '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-muted-foreground">{{ $t('Phone') }}</dt>
                        <dd>
                            <a
                                v-if="client.phone"
                                :href="`tel:${client.phone}`"
                                class="font-medium text-primary underline-offset-4 hover:underline"
                                >{{ client.phone }}</a
                            >
                            <span v-else>—</span>
                        </dd>
                    </div>
                    <div>
                        <dt class="text-muted-foreground">
                            {{ $t('Email address') }}
                        </dt>
                        <dd>
                            <a
                                v-if="client.email"
                                :href="`mailto:${client.email}`"
                                class="font-medium break-all text-primary underline-offset-4 hover:underline"
                                >{{ client.email }}</a
                            >
                            <span v-else>—</span>
                        </dd>
                    </div>
                    <div>
                        <dt class="text-muted-foreground">
                            {{ $t('Address') }}
                        </dt>
                        <dd class="font-medium">{{ fullAddress || '—' }}</dd>
                    </div>
                    <div v-if="client.notes">
                        <dt class="text-muted-foreground">{{ $t('Notes') }}</dt>
                        <dd class="whitespace-pre-line">{{ client.notes }}</dd>
                    </div>
                </dl>
            </section>

            <section class="rounded-xl border bg-card p-4 md:p-6 lg:col-span-2">
                <h2 class="mb-4 font-semibold">{{ $t('Contacts') }}</h2>
                <p
                    v-if="!client.contacts?.length"
                    class="text-sm text-muted-foreground"
                >
                    {{ $t('No contacts yet.') }}
                </p>
                <ul v-else class="divide-y">
                    <li
                        v-for="contact in client.contacts"
                        :key="contact.id"
                        class="flex flex-wrap items-center gap-3 py-3"
                    >
                        <div class="min-w-0 flex-1">
                            <p class="font-medium">{{ contact.name }}</p>
                            <p
                                v-if="contact.position"
                                class="text-sm text-muted-foreground"
                            >
                                {{ contact.position }}
                            </p>
                        </div>
                        <Button
                            v-if="contact.phone"
                            variant="outline"
                            size="sm"
                            as-child
                        >
                            <a :href="`tel:${contact.phone}`">
                                <Phone />
                                {{ contact.phone }}
                            </a>
                        </Button>
                        <Button
                            v-if="contact.email"
                            variant="outline"
                            size="icon"
                            as-child
                        >
                            <a
                                :href="`mailto:${contact.email}`"
                                :aria-label="contact.email"
                                :title="contact.email"
                            >
                                <Mail />
                            </a>
                        </Button>
                    </li>
                </ul>
            </section>

            <section class="rounded-xl border bg-card p-4 md:p-6 lg:col-span-3">
                <div
                    class="mb-4 flex flex-wrap items-center justify-between gap-3"
                >
                    <h2 class="font-semibold">{{ $t('Boats') }}</h2>
                    <Button variant="outline" as-child>
                        <Link
                            :href="createBoat({ query: { client: client.id } })"
                        >
                            <Plus />
                            {{ $t('New boat') }}
                        </Link>
                    </Button>
                </div>
                <p
                    v-if="!client.boats?.length"
                    class="text-sm text-muted-foreground"
                >
                    {{ $t('No boats yet.') }}
                </p>
                <ul v-else class="grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
                    <li v-for="boat in client.boats" :key="boat.id">
                        <Link
                            :href="showBoat(boat.id)"
                            class="flex items-center gap-3 rounded-lg border p-3 hover:bg-accent"
                        >
                            <Sailboat
                                class="size-5 shrink-0 text-muted-foreground"
                                aria-hidden="true"
                            />
                            <div class="min-w-0 flex-1">
                                <p class="truncate font-medium">
                                    {{ boat.name }}
                                </p>
                                <p
                                    class="truncate text-sm text-muted-foreground"
                                >
                                    {{
                                        [boat.model, boat.port?.name]
                                            .filter(Boolean)
                                            .join(' · ') || '—'
                                    }}
                                </p>
                            </div>
                        </Link>
                    </li>
                </ul>
            </section>
        </div>
    </PageContainer>
</template>
