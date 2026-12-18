import { useIntervalFn, useOnline } from '@vueuse/core';
import { computed, ref, watch } from 'vue';
import type { Ref } from 'vue';
import { toast } from 'vue-sonner';
import { trans } from '@/lib/i18n';
import { jsonRequest } from '@/lib/jsonRequest';
import { reportQueue } from '@/lib/offline';
import type { QueuedCall } from '@/lib/offline';
import { applyStart, applyStop } from '@/lib/reportOptimistic';
import type { Report } from '@/types';

type Action = { url: string; method: string };

type Labels = {
    type: (type: string) => string;
    vehicle: (id: number) => string | null;
};

/**
 * The report page keeps its own copy of the report: every change goes to the server
 * as JSON and the answer (the whole report) replaces the copy.
 *
 * Without coverage, slot buttons and the autosave are kept on the phone and applied to
 * the copy; they are sent in order as soon as there is connection again.
 */
export function useReport(source: () => Report, labels: Labels) {
    const busy = ref(false);
    const errors = ref<Record<string, string>>({});
    const online = useOnline();
    const reportId = source().id;
    const queue = ref<QueuedCall[]>(reportQueue.load(reportId));
    const pending = computed(() => queue.value.length);
    let flushing = false;

    function withQueue(base: Report): Report {
        return queue.value.reduce((report, call) => {
            if (call.kind === 'start') {
                return applyStart(report, call.body, labels);
            }

            return call.kind === 'stop' ? applyStop(report, call.body) : report;
        }, base);
    }

    const report: Ref<Report> = ref(withQueue(source()));

    // An Inertia reload (after uploading photos, reopening…) brings a fresh copy.
    watch(source, (fresh) => (report.value = withQueue(fresh)));

    function enqueue(
        kind: QueuedCall['kind'],
        action: Action,
        body: Record<string, unknown>,
    ) {
        queue.value = reportQueue.push(reportId, {
            id: crypto.randomUUID(),
            kind,
            url: action.url,
            method: action.method,
            body,
        });

        if (kind === 'start') {
            report.value = applyStart(report.value, body, labels);
        } else if (kind === 'stop') {
            report.value = applyStop(report.value, body);
        }
    }

    function forget(id: string) {
        queue.value = reportQueue
            .load(reportId)
            .filter((call) => call.id !== id);
        reportQueue.save(reportId, queue.value);
    }

    /** Sends what was kept without coverage, in order. Stops at the first network error. */
    async function flushQueue(): Promise<void> {
        if (flushing || queue.value.length === 0) {
            return;
        }

        flushing = true;

        try {
            let next: QueuedCall | undefined;
            let sent = 0;

            while ((next = reportQueue.load(reportId)[0])) {
                const call = next;
                const result = await jsonRequest<{ data: Report }>(
                    call,
                    call.body,
                );

                forget(call.id);

                if (result.ok) {
                    report.value = withQueue(result.data.data);
                    sent++;
                } else {
                    toast.error(
                        trans(
                            'A change made without coverage was not saved: :reason',
                            {
                                reason:
                                    Object.values(result.errors)[0] ??
                                    result.message ??
                                    String(result.status),
                            },
                        ),
                    );
                }
            }

            if (sent > 0) {
                toast.success(trans('Changes made without coverage sent.'));
            }
        } catch {
            // Still no coverage: try again later.
        } finally {
            flushing = false;
        }
    }

    watch(online, (isOnline) => isOnline && void flushQueue());
    useIntervalFn(() => online.value && void flushQueue(), 20_000);
    void flushQueue();

    async function send(
        action: Action,
        body?: Record<string, unknown>,
        {
            quiet = false,
            queueAs,
        }: { quiet?: boolean; queueAs?: QueuedCall['kind'] } = {},
    ): Promise<boolean> {
        // Changes that can wait go behind the ones already waiting, to keep their order.
        if (queueAs && body && (!online.value || queue.value.length > 0)) {
            enqueue(queueAs, action, body);
            void flushQueue();

            return true;
        }

        busy.value = true;
        errors.value = {};

        try {
            const result = await jsonRequest<{ data: Report }>(action, body);

            if (result.ok) {
                report.value = withQueue(result.data.data);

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
            if (queueAs && body) {
                enqueue(queueAs, action, body);

                return true;
            }

            toast.error(trans('No connection. Try again in a moment.'));

            return false;
        } finally {
            busy.value = false;
        }
    }

    /** The content saved without coverage, if any, to start the form from it. */
    const queuedContent =
        queue.value.findLast((call) => call.kind === 'content')?.body ?? null;

    return { report, busy, errors, send, pending, online, queuedContent };
}
