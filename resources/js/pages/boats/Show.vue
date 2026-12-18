<script setup lang="ts">
import { Head, Link, setLayoutProps } from '@inertiajs/vue3';
import { ClipboardPlus, Pencil, Trash2 } from '@lucide/vue';
import { computed } from 'vue';
import BoatController from '@/actions/App/Http/Controllers/Office/BoatController';
import ConfirmAction from '@/components/app/ConfirmAction.vue';
import PageContainer from '@/components/app/PageContainer.vue';
import PageHeader from '@/components/app/PageHeader.vue';
import { Button } from '@/components/ui/button';
import { edit, index, show } from '@/routes/boats';
import { show as showClient } from '@/routes/clients';
import { create as createWorkOrder } from '@/routes/work-orders';
import type { Boat } from '@/types';

const props = defineProps<{
    boat: { data: Boat };
}>();

const boat = computed(() => props.boat.data);
const sheet = computed(() => boat.value.tech_sheet);

setLayoutProps({
    breadcrumbs: [
        { title: 'Boats', href: index() },
        { title: props.boat.data.name, href: show(props.boat.data.id) },
    ],
});

const subtitle = computed(() =>
    [boat.value.model, boat.value.registration].filter(Boolean).join(' · '),
);
</script>

<template>
    <Head :title="boat.name" />

    <PageContainer>
        <PageHeader :title="boat.name" :description="subtitle || undefined">
            <template #actions>
                <Button as-child>
                    <Link :href="createWorkOrder({ query: { boat: boat.id } })">
                        <ClipboardPlus />
                        {{ $t('New job') }}
                    </Link>
                </Button>
                <Button variant="outline" as-child>
                    <Link :href="edit(boat.id)">
                        <Pencil />
                        {{ $t('Edit') }}
                    </Link>
                </Button>
                <ConfirmAction
                    :action="BoatController.destroy(boat.id)"
                    :title="$t('Delete :name?', { name: boat.name })"
                    :description="$t('This action cannot be undone.')"
                >
                    <Button variant="ghost" :aria-label="$t('Delete')">
                        <Trash2 class="text-destructive" />
                    </Button>
                </ConfirmAction>
            </template>
        </PageHeader>

        <div class="grid gap-6 lg:grid-cols-2">
            <section class="rounded-xl border bg-card p-4 md:p-6">
                <h2 class="mb-4 font-semibold">{{ $t('Boat details') }}</h2>
                <dl class="grid gap-3 text-sm sm:grid-cols-2">
                    <div>
                        <dt class="text-muted-foreground">
                            {{ $t('Client') }}
                        </dt>
                        <dd>
                            <Link
                                v-if="boat.client"
                                :href="showClient(boat.client.id)"
                                class="font-medium text-primary underline-offset-4 hover:underline"
                                >{{ boat.client.name }}</Link
                            >
                        </dd>
                    </div>
                    <div>
                        <dt class="text-muted-foreground">{{ $t('Port') }}</dt>
                        <dd class="font-medium">
                            {{ boat.port?.name ?? '—' }}
                        </dd>
                    </div>
                    <div>
                        <dt class="text-muted-foreground">
                            {{ $t('Pontoon') }}
                        </dt>
                        <dd class="font-medium">{{ boat.pontoon || '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-muted-foreground">{{ $t('Berth') }}</dt>
                        <dd class="font-medium">{{ boat.berth || '—' }}</dd>
                    </div>
                    <div v-if="boat.notes" class="sm:col-span-2">
                        <dt class="text-muted-foreground">{{ $t('Notes') }}</dt>
                        <dd class="whitespace-pre-line">{{ boat.notes }}</dd>
                    </div>
                </dl>
            </section>

            <section class="rounded-xl border bg-card p-4 md:p-6">
                <h2 class="mb-4 font-semibold">{{ $t('Technical sheet') }}</h2>
                <p v-if="!sheet" class="text-sm text-muted-foreground">
                    {{ $t('No technical sheet yet.') }}
                </p>
                <dl v-else class="grid gap-3 text-sm sm:grid-cols-2">
                    <div>
                        <dt class="text-muted-foreground">
                            {{ $t('Engine oil (litres)') }}
                        </dt>
                        <dd class="font-medium">
                            {{ sheet.engine_oil_liters ?? '—' }}
                        </dd>
                    </div>
                    <div>
                        <dt class="text-muted-foreground">
                            {{ $t('Oil type') }}
                        </dt>
                        <dd class="font-medium">
                            {{ sheet.engine_oil_type || '—' }}
                        </dd>
                    </div>
                    <div v-if="sheet.filters?.length" class="sm:col-span-2">
                        <dt class="text-muted-foreground">
                            {{ $t('Filters') }}
                        </dt>
                        <dd>
                            <ul class="mt-1 divide-y rounded-lg border">
                                <li
                                    v-for="(filter, i) in sheet.filters"
                                    :key="i"
                                    class="flex justify-between gap-3 px-3 py-2"
                                >
                                    <span>{{ filter.name }}</span>
                                    <span
                                        class="font-mono text-muted-foreground"
                                        >{{ filter.reference }}</span
                                    >
                                </li>
                            </ul>
                        </dd>
                    </div>
                    <div v-if="sheet.materials" class="sm:col-span-2">
                        <dt class="text-muted-foreground">
                            {{ $t('Materials') }}
                        </dt>
                        <dd class="whitespace-pre-line">
                            {{ sheet.materials }}
                        </dd>
                    </div>
                </dl>
            </section>
        </div>
    </PageContainer>
</template>
