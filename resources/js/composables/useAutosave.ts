import { useDebounceFn, useEventListener } from '@vueuse/core';
import { onBeforeUnmount, ref, watch } from 'vue';
import type { WatchSource } from 'vue';

export type AutosaveState = 'saved' | 'pending' | 'saving' | 'error';

/**
 * Saves a form a moment after the last change, and right away when the page is
 * hidden or left (phones close apps without warning).
 */
export function useAutosave(
    source: WatchSource,
    save: () => Promise<boolean>,
    {
        delay = 1200,
        enabled = () => true,
    }: { delay?: number; enabled?: () => boolean } = {},
) {
    const state = ref<AutosaveState>('saved');
    const savedAt = ref<Date | null>(null);
    let running: Promise<void> | null = null;
    let again = false;

    async function flush(): Promise<void> {
        if (state.value !== 'pending' && state.value !== 'error') {
            return running ?? undefined;
        }

        if (running) {
            again = true;

            return running;
        }

        state.value = 'saving';
        running = save()
            .then((ok) => {
                state.value = ok ? 'saved' : 'error';

                if (ok) {
                    savedAt.value = new Date();
                }
            })
            .finally(() => {
                running = null;

                if (again) {
                    again = false;
                    state.value = 'pending';
                    void flush();
                }
            });

        return running;
    }

    const debounced = useDebounceFn(flush, delay);

    watch(
        source,
        () => {
            if (!enabled()) {
                return;
            }

            state.value = 'pending';
            void debounced();
        },
        { deep: true },
    );

    useEventListener(document, 'visibilitychange', () => {
        if (document.visibilityState === 'hidden') {
            void flush();
        }
    });
    onBeforeUnmount(() => void flush());

    return { state, savedAt, flush };
}
