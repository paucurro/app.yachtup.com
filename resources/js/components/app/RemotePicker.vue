<script setup lang="ts">
import { Check, ChevronsUpDown, LoaderCircle } from '@lucide/vue';
import { watchDebounced } from '@vueuse/core';
import {
    ComboboxAnchor,
    ComboboxContent,
    ComboboxEmpty,
    ComboboxInput,
    ComboboxItem,
    ComboboxItemIndicator,
    ComboboxPortal,
    ComboboxRoot,
    ComboboxTrigger,
    ComboboxViewport,
} from 'reka-ui';
import { ref, watch } from 'vue';
import type { PickerOption } from '@/types';

/**
 * Searchable picker that asks the server as you type (for long lists such as clients).
 * The endpoint receives ?q= (plus any extra params) and returns PickerOption[].
 * Changing params (e.g. the client whose boats are listed) clears the loaded options.
 */
const props = defineProps<{
    url: string;
    id: string;
    params?: Record<string, string | number | null | undefined>;
    placeholder?: string;
    invalid?: boolean;
    disabled?: boolean;
}>();

const model = defineModel<PickerOption | null>({ default: null });

const search = ref('');
const options = ref<PickerOption[]>(model.value ? [model.value] : []);
const loading = ref(false);
const failed = ref(false);

async function load(term: string) {
    loading.value = true;
    failed.value = false;

    try {
        const query = new URLSearchParams({ q: term });

        for (const [key, value] of Object.entries(props.params ?? {})) {
            if (value !== null && value !== undefined && value !== '') {
                query.set(key, String(value));
            }
        }

        const response = await fetch(`${props.url}?${query}`, {
            headers: { Accept: 'application/json' },
        });

        if (!response.ok) {
            throw new Error(String(response.status));
        }

        options.value = (await response.json()) as PickerOption[];
    } catch {
        failed.value = true;
    } finally {
        loading.value = false;
    }
}

watchDebounced(search, (term) => load(term), { debounce: 250 });

watch(
    () => JSON.stringify(props.params ?? {}),
    () => {
        options.value = model.value ? [model.value] : [];
    },
);

function onOpen(open: boolean) {
    if (open && options.value.length <= 1) {
        void load(search.value);
    }
}

const displayValue = (option: PickerOption | null) => option?.label ?? '';
</script>

<template>
    <ComboboxRoot
        v-model="model"
        by="value"
        ignore-filter
        :reset-search-term-on-blur="false"
        :disabled="disabled"
        @update:open="onOpen"
    >
        <ComboboxAnchor
            class="flex h-9 w-full items-center rounded-md border border-input bg-transparent shadow-xs transition-[color,box-shadow] focus-within:border-ring focus-within:ring-[3px] focus-within:ring-ring/50 has-disabled:cursor-not-allowed has-disabled:opacity-50 data-[invalid=true]:border-destructive dark:bg-input/30 pointer-coarse:h-11"
            :data-invalid="invalid"
        >
            <ComboboxInput
                :id="id"
                v-model="search"
                class="h-full w-full min-w-0 bg-transparent px-3 text-base outline-none placeholder:text-muted-foreground md:text-sm"
                :placeholder="placeholder ?? $t('Search')"
                :display-value="displayValue"
                :aria-invalid="invalid"
            />
            <ComboboxTrigger
                class="flex h-full items-center px-3 text-muted-foreground"
                :aria-label="$t('Show options')"
            >
                <LoaderCircle v-if="loading" class="size-4 animate-spin" />
                <ChevronsUpDown v-else class="size-4" />
            </ComboboxTrigger>
        </ComboboxAnchor>

        <ComboboxPortal>
            <ComboboxContent
                position="popper"
                :side-offset="4"
                class="z-50 max-h-72 w-(--reka-combobox-trigger-width) min-w-64 overflow-hidden rounded-md border bg-popover text-popover-foreground shadow-md"
            >
                <ComboboxViewport class="p-1">
                    <ComboboxEmpty
                        class="px-3 py-4 text-center text-sm text-muted-foreground"
                    >
                        {{
                            failed
                                ? $t('Could not load the list. Try again.')
                                : loading
                                  ? $t('Searching…')
                                  : $t('No results found.')
                        }}
                    </ComboboxEmpty>
                    <ComboboxItem
                        v-for="option in options"
                        :key="option.value"
                        :value="option"
                        class="relative flex min-h-9 cursor-default items-center gap-2 rounded-sm py-1.5 pr-8 pl-2 text-sm outline-none select-none data-[highlighted]:bg-accent data-[highlighted]:text-accent-foreground pointer-coarse:min-h-11"
                    >
                        <span class="min-w-0 flex-1">
                            <span class="block truncate">{{
                                option.label
                            }}</span>
                            <span
                                v-if="option.detail"
                                class="block truncate text-xs text-muted-foreground"
                                >{{ option.detail }}</span
                            >
                        </span>
                        <ComboboxItemIndicator
                            class="absolute right-2 flex items-center"
                        >
                            <Check class="size-4" />
                        </ComboboxItemIndicator>
                    </ComboboxItem>
                </ComboboxViewport>
            </ComboboxContent>
        </ComboboxPortal>
    </ComboboxRoot>
</template>
