/**
 * Offline mode: the service worker (built by vite-plugin-pwa, served at /sw.js) keeps
 * the app and the pages already opened; report changes made without coverage wait in
 * this phone's storage (see useReport) until they can be sent.
 */
const CACHE_PREFIX = 'yachtup-';
const QUEUE_PREFIX = 'report-queue:';

export function registerServiceWorker(): void {
    if (!import.meta.env.PROD || !('serviceWorker' in navigator)) {
        return;
    }

    window.addEventListener('load', () => {
        void navigator.serviceWorker
            .register('/sw.js', { scope: '/' })
            .catch(() => undefined);
    });
}

/**
 * On logout, nothing of the previous user stays on the phone: cached pages, files
 * and changes not yet sent.
 */
export async function forgetOfflineData(): Promise<void> {
    for (const key of Object.keys(localStorage)) {
        if (key.startsWith(QUEUE_PREFIX)) {
            localStorage.removeItem(key);
        }
    }

    if ('caches' in window) {
        const names = await caches.keys();
        await Promise.all(
            names
                .filter((name) => name.startsWith(CACHE_PREFIX))
                .map((name) => caches.delete(name)),
        );
    }
}

export type QueuedCall = {
    id: string;
    kind: 'start' | 'stop' | 'content';
    url: string;
    method: string;
    body: Record<string, unknown>;
};

/** Changes of one report waiting for coverage, oldest first. */
export const reportQueue = {
    load(reportId: number): QueuedCall[] {
        try {
            return JSON.parse(
                localStorage.getItem(QUEUE_PREFIX + reportId) ?? '[]',
            ) as QueuedCall[];
        } catch {
            return [];
        }
    },

    save(reportId: number, calls: QueuedCall[]): void {
        if (calls.length === 0) {
            localStorage.removeItem(QUEUE_PREFIX + reportId);
        } else {
            localStorage.setItem(
                QUEUE_PREFIX + reportId,
                JSON.stringify(calls),
            );
        }
    },

    /** Adds a change; a newer save of the content replaces the older one. */
    push(reportId: number, call: QueuedCall): QueuedCall[] {
        const calls = reportQueue
            .load(reportId)
            .filter(
                (queued) =>
                    !(call.kind === 'content' && queued.kind === 'content'),
            );
        calls.push(call);
        reportQueue.save(reportId, calls);

        return calls;
    },
};
