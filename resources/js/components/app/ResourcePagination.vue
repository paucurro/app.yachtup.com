<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { ChevronLeft, ChevronRight } from '@lucide/vue';
import { Button } from '@/components/ui/button';
import type { Paginated } from '@/types';

defineProps<{
    paginator: Paginated<unknown>;
}>();
</script>

<template>
    <nav
        v-if="paginator.meta.total > 0"
        class="flex flex-wrap items-center justify-between gap-3 text-sm text-muted-foreground"
        :aria-label="$t('Pagination')"
    >
        <p>
            {{
                $t(':from–:to of :total', {
                    from: paginator.meta.from ?? 0,
                    to: paginator.meta.to ?? 0,
                    total: paginator.meta.total,
                })
            }}
        </p>
        <div v-if="paginator.meta.last_page > 1" class="flex gap-2">
            <Button
                variant="outline"
                :disabled="!paginator.links.prev"
                :as-child="!!paginator.links.prev"
            >
                <Link
                    v-if="paginator.links.prev"
                    :href="paginator.links.prev"
                    preserve-scroll
                >
                    <ChevronLeft />
                    {{ $t('Previous') }}
                </Link>
                <template v-else>
                    <ChevronLeft />
                    {{ $t('Previous') }}
                </template>
            </Button>
            <Button
                variant="outline"
                :disabled="!paginator.links.next"
                :as-child="!!paginator.links.next"
            >
                <Link
                    v-if="paginator.links.next"
                    :href="paginator.links.next"
                    preserve-scroll
                >
                    {{ $t('Next') }}
                    <ChevronRight />
                </Link>
                <template v-else>
                    {{ $t('Next') }}
                    <ChevronRight />
                </template>
            </Button>
        </div>
    </nav>
</template>
