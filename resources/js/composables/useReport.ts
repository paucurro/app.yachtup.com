import { ref, watch } from 'vue';
import type { Ref } from 'vue';
import { toast } from 'vue-sonner';
import { trans } from '@/lib/i18n';
import { jsonRequest } from '@/lib/jsonRequest';
import type { Report } from '@/types';

/**
 * The report page keeps its own copy of the report: every change goes to the server
 * as JSON and the answer (the whole report) replaces the copy.
 */
export function useReport(source: () => Report) {
    const report: Ref<Report> = ref(source());

    // An Inertia reload (after uploading photos, signing…) brings a fresh copy.
    watch(source, (fresh) => (report.value = fresh));
    const busy = ref(false);
    const errors = ref<Record<string, string>>({});

    async function send(
        action: { url: string; method: string },
        body?: Record<string, unknown>,
        { quiet = false }: { quiet?: boolean } = {},
    ): Promise<boolean> {
        busy.value = true;
        errors.value = {};

        try {
            const result = await jsonRequest<{ data: Report }>(action, body);

            if (result.ok) {
                report.value = result.data.data;

                return true;
            }

            errors.value = result.errors;

            if (!quiet) {
                toast.error(
                    Object.values(result.errors)[0] ??
                        (result.status === 403
                            ? trans('You can no longer change this report.')
                            : trans('Something went wrong. Try again.')),
                );
            }

            return false;
        } catch {
            toast.error(trans('No connection. Try again in a moment.'));

            return false;
        } finally {
            busy.value = false;
        }
    }

    return { report, busy, errors, send };
}
