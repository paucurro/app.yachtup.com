import { router } from '@inertiajs/vue3';
import { watchDebounced } from '@vueuse/core';
import { reactive } from 'vue';

type FilterValue = string | number | boolean | null | undefined;

type FilterOptions = {
    /** Infinite-scroll props to start again from the first page when a filter changes. */
    reset?: string[];
    debounce?: number;
};

/**
 * Keeps list filters (and the sort order) in the URL: typing in a search box reloads
 * the list (debounced), keeps scroll and input focus, and survives a page refresh.
 */
export function useFilters<T extends Record<string, FilterValue>>(
    initial: T,
    { reset = [], debounce = 300 }: FilterOptions = {},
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
                reset,
            });
        },
        { debounce, deep: true },
    );

    return filters;
}
