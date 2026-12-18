import { watchDebounced } from '@vueuse/core';
import { ref } from 'vue';
import type { Ref } from 'vue';
import PlanningCheckController from '@/actions/App/Http/Controllers/Office/PlanningCheckController';
import type { PlanningConflict } from '@/types';

export type PlanningCheckParams = {
    user_ids: number[];
    from: string;
    to?: string;
    weekdays_only?: boolean;
    starts_at?: string | null;
    ends_at?: string | null;
    work_order_id?: number | null;
    assignment_id?: number | null;
};

/**
 * Asks the server, as the office fills in a planning form, which days clash with
 * absences, holidays or other jobs. Warnings are informative; blocking ones stop saving.
 */
export function usePlanningCheck(params: () => PlanningCheckParams | null) {
    const conflicts: Ref<PlanningConflict[]> = ref([]);
    const days = ref(0);
    const loading = ref(false);
    let request = 0;

    async function check() {
        const current = params();

        if (!current || !current.from) {
            conflicts.value = [];
            days.value = 0;

            return;
        }

        const query = new URLSearchParams();

        for (const [key, value] of Object.entries(current)) {
            if (Array.isArray(value)) {
                value.forEach((item) => query.append(`${key}[]`, String(item)));
            } else if (typeof value === 'boolean') {
                query.set(key, value ? '1' : '0');
            } else if (value !== null && value !== undefined && value !== '') {
                query.set(key, String(value));
            }
        }

        const id = ++request;
        loading.value = true;

        try {
            const response = await fetch(
                `${PlanningCheckController.url()}?${query}`,
                { headers: { Accept: 'application/json' } },
            );

            if (!response.ok || id !== request) {
                return;
            }

            const data = (await response.json()) as {
                days: number;
                conflicts: PlanningConflict[];
            };
            conflicts.value = data.conflicts;
            days.value = data.days;
        } finally {
            if (id === request) {
                loading.value = false;
            }
        }
    }

    watchDebounced(() => JSON.stringify(params()), check, {
        debounce: 250,
        immediate: true,
    });

    return { conflicts, days, loading };
}
