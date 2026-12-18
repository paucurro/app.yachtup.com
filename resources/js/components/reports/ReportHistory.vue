<script setup lang="ts">
import { formatDate } from '@/lib/i18n';
import type { ReportLogEntry } from '@/types';

/**
 * Who did what to the report and when (hour corrections, sent, signed, reopened…).
 */
defineProps<{
    logs: ReportLogEntry[];
}>();

function change(details: Record<string, unknown> | null): string | null {
    const before = details?.before as Record<string, string | null> | undefined;
    const after = details?.after as Record<string, string | null> | undefined;
    const span = (entry?: Record<string, string | null>) =>
        entry
            ? `${entry.started_at?.slice(11) ?? '…'}–${entry.ended_at?.slice(11) ?? '…'}`
            : null;

    if (before && after) {
        return `${span(before)} → ${span(after)}`;
    }

    return span(after) ?? span(before) ?? (details?.email as string) ?? null;
}
</script>

<template>
    <section
        class="grid gap-3 rounded-xl border bg-card p-4 md:p-6"
        aria-labelledby="history-heading"
    >
        <h2 id="history-heading" class="font-semibold">{{ $t('History') }}</h2>
        <ol class="grid gap-3 border-l pl-4">
            <li v-for="log in logs" :key="log.id" class="grid gap-0.5 text-sm">
                <span class="font-medium">{{ log.label }}</span>
                <span v-if="change(log.details)" class="tabular-nums">
                    {{ change(log.details) }}
                </span>
                <span class="text-xs text-muted-foreground">
                    {{ formatDate(log.created_at, true) }} ·
                    {{ log.user ?? '—' }}
                </span>
            </li>
        </ol>
    </section>
</template>
