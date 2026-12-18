<script setup lang="ts">
import { FileText, Trash2 } from '@lucide/vue';
import AttachmentController from '@/actions/App/Http/Controllers/AttachmentController';
import ConfirmAction from '@/components/app/ConfirmAction.vue';
import { Button } from '@/components/ui/button';
import { formatDate, formatFileSize } from '@/lib/i18n';
import type { Attachment } from '@/types';

/**
 * Photos as thumbnails and PDFs as rows; both open in a new tab.
 */
defineProps<{
    attachments: Attachment[];
    canDelete?: boolean;
}>();
</script>

<template>
    <ul class="grid grid-cols-2 gap-3 sm:grid-cols-3">
        <li
            v-for="attachment in attachments"
            :key="attachment.id"
            class="group relative overflow-hidden rounded-lg border bg-muted/30"
        >
            <a
                :href="attachment.url"
                target="_blank"
                rel="noopener"
                class="block focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
            >
                <img
                    v-if="attachment.is_image"
                    :src="attachment.url"
                    :alt="attachment.name"
                    loading="lazy"
                    class="aspect-4/3 w-full object-cover"
                />
                <div
                    v-else
                    class="flex aspect-4/3 w-full flex-col items-center justify-center gap-2 p-3 text-center"
                >
                    <FileText
                        class="size-8 text-muted-foreground"
                        aria-hidden="true"
                    />
                    <span class="line-clamp-2 text-xs font-medium break-all">
                        {{ attachment.name }}
                    </span>
                </div>
                <div class="grid gap-0.5 border-t bg-card px-2 py-1.5 text-xs">
                    <span class="truncate font-medium">{{
                        attachment.name
                    }}</span>
                    <span class="truncate text-muted-foreground">
                        {{ formatFileSize(attachment.size) }} ·
                        {{ formatDate(attachment.created_at) }}
                        <template v-if="attachment.uploader">
                            · {{ attachment.uploader }}</template
                        >
                    </span>
                </div>
            </a>
            <ConfirmAction
                v-if="canDelete"
                :action="AttachmentController.destroy(attachment.id)"
                :title="$t('Delete :name?', { name: attachment.name })"
                :description="$t('This action cannot be undone.')"
            >
                <Button
                    size="icon"
                    variant="secondary"
                    class="absolute top-1.5 right-1.5 shadow-sm"
                    :aria-label="$t('Delete :name', { name: attachment.name })"
                >
                    <Trash2 class="text-destructive" />
                </Button>
            </ConfirmAction>
        </li>
    </ul>
</template>
