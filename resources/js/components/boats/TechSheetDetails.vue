<script setup lang="ts">
import type { TechSheet } from '@/types';

/**
 * Oil, filters and usual materials of a boat.
 */
defineProps<{
    sheet: TechSheet;
}>();
</script>

<template>
    <dl class="grid gap-3 text-sm sm:grid-cols-2">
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
                        <span class="font-mono text-muted-foreground">{{
                            filter.reference
                        }}</span>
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
</template>
