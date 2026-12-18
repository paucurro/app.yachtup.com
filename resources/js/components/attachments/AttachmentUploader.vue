<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { Paperclip } from '@lucide/vue';
import { computed, ref } from 'vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import { shrinkImages } from '@/lib/images';

/**
 * Picks several photos or PDFs, shrinks the photos to 1600 px and uploads them.
 */
const props = defineProps<{
    action: { url: string; method: 'post' };
    label?: string;
}>();

const input = ref<HTMLInputElement | null>(null);
const preparing = ref(false);
const form = useForm<{ files: File[] }>({ files: [] });

const busy = computed(() => preparing.value || form.processing);

const error = computed(() => {
    const entry = Object.entries(form.errors).find(([key]) =>
        key.startsWith('files'),
    );

    return entry?.[1];
});

async function upload(event: Event) {
    const picked = Array.from((event.target as HTMLInputElement).files ?? []);

    if (input.value) {
        input.value.value = '';
    }

    if (picked.length === 0) {
        return;
    }

    preparing.value = true;

    try {
        form.files = await shrinkImages(picked);
    } finally {
        preparing.value = false;
    }

    form.clearErrors();
    form.post(props.action.url, {
        preserveScroll: true,
        forceFormData: true,
        onSuccess: () => form.reset(),
    });
}
</script>

<template>
    <div class="grid gap-2">
        <input
            ref="input"
            type="file"
            class="sr-only"
            multiple
            accept="image/*,application/pdf,.heic,.heif"
            tabindex="-1"
            aria-hidden="true"
            @change="upload"
        />
        <Button
            type="button"
            variant="outline"
            :disabled="busy"
            @click="input?.click()"
        >
            <Spinner v-if="busy" />
            <Paperclip v-else />
            {{
                form.progress
                    ? $t('Uploading… :percent%', {
                          percent: form.progress.percentage ?? 0,
                      })
                    : preparing
                      ? $t('Preparing photos…')
                      : (label ?? $t('Attach photos or PDF'))
            }}
        </Button>
        <InputError :message="error" />
    </div>
</template>
