import type { Report, TimeEntry, TimeEntryType } from '@/types';

/**
 * What a slot button does to the report, applied on the phone while there is no
 * coverage. The server does the same when the change arrives.
 */

/** "2027-03-10T08:40" in Madrid time, the format of the slots. */
export function madridMinute(iso: string): string {
    const parts = new Intl.DateTimeFormat('sv-SE', {
        timeZone: 'Europe/Madrid',
        year: 'numeric',
        month: '2-digit',
        day: '2-digit',
        hour: '2-digit',
        minute: '2-digit',
        hour12: false,
    }).format(new Date(iso));

    return parts.replace(' ', 'T');
}

function closeRunning(entries: TimeEntry[], at: string): TimeEntry[] {
    return entries.map((entry) =>
        entry.ended_at
            ? entry
            : {
                  ...entry,
                  ended_at: at,
                  minutes: Math.max(
                      0,
                      Math.round(
                          (new Date(at).getTime() -
                              new Date(entry.started_at).getTime()) /
                              60_000,
                      ),
                  ),
              },
    );
}

export function applyStart(
    report: Report,
    body: Record<string, unknown>,
    labels: {
        type: (type: string) => string;
        vehicle: (id: number) => string | null;
    },
): Report {
    const at = madridMinute(String(body.at));
    const type = body.type as TimeEntryType;
    const vehicleId =
        typeof body.vehicle_id === 'number' ? body.vehicle_id : null;

    return {
        ...report,
        time_entries: [
            ...closeRunning(report.time_entries, at),
            {
                id: -Date.now(),
                type,
                type_label: labels.type(type),
                started_at: at,
                ended_at: null,
                minutes: null,
                vehicle_id: vehicleId,
                vehicle: vehicleId ? labels.vehicle(vehicleId) : null,
                is_driver:
                    typeof body.is_driver === 'boolean' ? body.is_driver : null,
            },
        ],
    };
}

export function applyStop(
    report: Report,
    body: Record<string, unknown>,
): Report {
    return {
        ...report,
        time_entries: closeRunning(
            report.time_entries,
            madridMinute(String(body.at)),
        ),
    };
}
