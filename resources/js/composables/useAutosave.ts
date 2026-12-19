import { useDebounceFn, useEventListener } from '@vueuse/core';
import { onBeforeUnmount, ref, watch } from 'vue';
import type { WatchSource } from 'vue';

export type AutosaveState = 'saved' | 'pending' | 'saving' | 'error';

/**
 * Saves a form a moment after the last change, and right away when the page is
 * hidden or left (phones close apps without warning).
 *
 * Every change bumps a version; a save only counts for the version it sent, so a
 * change made while a save is running is saved right after it.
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
    let version = 0;
    let savedVersion = 0;
    let running: Promise<boolean> | null = null;

    /** Saves until nothing is left. True when every change is saved. */
    async function flush(): Promise<boolean> {
        for (;;) {
            if (running) {
                await running;
                continue;
            }

            if (version === savedVersion) {
                return true;
            }

            const sending = version;
            state.value = 'saving';
            running = save()
                .catch(() => false)
                .then((ok) => {
                    if (ok) {
                        savedVersion = Math.max(savedVersion, sending);
                        savedAt.value = new Date();
                    }

                    state.value = !ok
                        ? 'error'
                        : version === savedVersion
                          ? 'saved'
                          : 'pending';

                    return ok;
                })
                .finally(() => (running = null));

            if (!(await running)) {
                return false;
            }
        }
    }

    const debounced = useDebounceFn(flush, delay);

    watch(
        source,
        () => {
            if (!enabled()) {
                return;
            }

            version++;

            if (!running) {
                state.value = 'pending';
            }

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
