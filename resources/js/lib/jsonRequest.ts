/**
 * JSON calls to the app (the report page and, in phase 3, its offline queue).
 * Uses Laravel's XSRF-TOKEN cookie, like Inertia's own client.
 */
export type JsonResult<T> =
    | { ok: true; status: number; data: T }
    | {
          ok: false;
          status: number;
          errors: Record<string, string>;
          message: string | null;
      };

function xsrfToken(): string | null {
    const match = document.cookie.match(/(?:^|;\s*)XSRF-TOKEN=([^;]+)/);

    return match ? decodeURIComponent(match[1]) : null;
}

export async function jsonRequest<T>(
    action: { url: string; method: string },
    body?: Record<string, unknown>,
): Promise<JsonResult<T>> {
    const headers: Record<string, string> = {
        Accept: 'application/json',
        'X-Requested-With': 'XMLHttpRequest',
    };
    const token = xsrfToken();

    if (token) {
        headers['X-XSRF-TOKEN'] = token;
    }

    if (body) {
        headers['Content-Type'] = 'application/json';
    }

    const response = await fetch(action.url, {
        method: action.method.toUpperCase(),
        headers,
        body: body ? JSON.stringify(body) : undefined,
        credentials: 'same-origin',
    });

    const payload = await response.json().catch(() => null);

    // A Wi-Fi login page (captive portal) answers 200 with HTML: that is no connection.
    if (payload === null || typeof payload !== 'object') {
        throw new TypeError(`No JSON answer (${response.status})`);
    }

    if (response.ok) {
        return { ok: true, status: response.status, data: payload as T };
    }

    const errors: Record<string, string> = {};

    for (const [key, messages] of Object.entries(
        (payload?.errors ?? {}) as Record<string, string[] | string>,
    )) {
        errors[key] = Array.isArray(messages) ? messages[0] : messages;
    }

    return {
        ok: false,
        status: response.status,
        errors,
        message: typeof payload?.message === 'string' ? payload.message : null,
    };
}
