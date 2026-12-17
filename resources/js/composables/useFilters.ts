import { router } from '@inertiajs/vue3';
import { watchDebounced } from '@vueuse/core';
import { reactive } from 'vue';

type FilterValue = string | number | boolean | null | undefined;

/**
 * Keeps list filters in the URL: typing in a search box reloads the list
 * (debounced), keeps scroll and input focus, and survives a page refresh.
 */
export function useFilters<T extends Record<string, FilterValue>>(
    initial: T,
    debounce = 300,
) {
    const filters = reactive({ ...initial }) as T;

    watchDebounced(
        filters,
        () => {
            const query = Object.fromEntries(
                Object.entries(filters).filter(
                    ([, value]) =>
                        value !== '' && value !== null && value !== undefined,
                ),
            );

            router.get(window.location.pathname, query, {
                preserveState: true,
                preserveScroll: true,
                replace: true,
            });
        },
        { debounce, deep: true },
    );

    return filters;
}
