import { router, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import { update as updateLocaleRoute } from '@/routes/locale';

export type Replacements = Record<string, string | number>;

/**
 * Laravel-style translation: keys are the English source text, `:name` placeholders
 * are replaced (`:Name` capitalised, `:NAME` upper-cased). Falls back to the key.
 */
export function trans(key: string, replacements: Replacements = {}): string {
    const translations = usePage().props.translations ?? {};
    let line = translations[key] ?? key;

    for (const [name, raw] of Object.entries(replacements)) {
        const value = String(raw);
        line = line
            .replaceAll(`:${name.toUpperCase()}`, value.toUpperCase())
            .replaceAll(
                `:${name.charAt(0).toUpperCase()}${name.slice(1)}`,
                value.charAt(0).toUpperCase() + value.slice(1),
            )
            .replaceAll(`:${name}`, value);
    }

    return line;
}

/**
 * Change the interface language without a full reload: the server stores the choice
 * and Inertia sends the new language's strings on the same visit.
 */
export function changeLocale(locale: string): void {
    router.put(
        updateLocaleRoute.url(),
        { locale },
        { preserveScroll: true, preserveState: true },
    );
}

export function useI18n() {
    const page = usePage();

    return {
        t: trans,
        locale: computed(() => page.props.locale),
        locales: computed(() => page.props.locales),
        changeLocale,
    };
}

/**
 * Date (and optionally time) in the interface language, in the Madrid timezone.
 */
export function formatDate(iso: string, withTime = false): string {
    const locale = usePage().props.locale ?? 'es';

    return new Intl.DateTimeFormat(locale, {
        dateStyle: 'medium',
        timeStyle: withTime ? 'short' : undefined,
        timeZone: 'Europe/Madrid',
    }).format(new Date(iso));
}

/**
 * A calendar day ("2027-03-01") in the interface language, e.g. "lun, 1 mar 2027".
 * Read at midday UTC so the day never shifts with the timezone.
 */
export function formatDay(
    date: string,
    options: Intl.DateTimeFormatOptions = {
        weekday: 'short',
        day: 'numeric',
        month: 'short',
        year: 'numeric',
    },
): string {
    const locale = usePage().props.locale ?? 'es';

    return new Intl.DateTimeFormat(locale, {
        ...options,
        timeZone: 'UTC',
    }).format(new Date(`${date.slice(0, 10)}T12:00:00Z`));
}

/**
 * A span of calendar days, e.g. "3–7 may 2027"; a single day when both ends match.
 */
export function formatDayRange(from: string, to: string): string {
    if (from === to) {
        return formatDay(from);
    }

    const locale = usePage().props.locale ?? 'es';

    return new Intl.DateTimeFormat(locale, {
        day: 'numeric',
        month: 'short',
        year: 'numeric',
        timeZone: 'UTC',
    }).formatRange(
        new Date(`${from.slice(0, 10)}T12:00:00Z`),
        new Date(`${to.slice(0, 10)}T12:00:00Z`),
    );
}

/** Today in Madrid as "YYYY-MM-DD". */
export function todayInMadrid(): string {
    return new Intl.DateTimeFormat('en-CA', {
        timeZone: 'Europe/Madrid',
    }).format(new Date());
}

/** A number in the interface language: "1,5" in Spanish and German. */
export function formatNumber(value: number, maximumFractionDigits = 2): string {
    return new Intl.NumberFormat(usePage().props.locale ?? 'es', {
        maximumFractionDigits,
    }).format(value);
}

/** File size for people: "850 KB", "3,2 MB". */
export function formatFileSize(bytes: number): string {
    const units = ['B', 'KB', 'MB', 'GB'];
    let value = bytes;
    let unit = 0;

    while (value >= 1024 && unit < units.length - 1) {
        value /= 1024;
        unit++;
    }

    return `${formatNumber(value, unit < 2 ? 0 : 1)} ${units[unit]}`;
}

/** A duration for people: "40 min", "2 h", "1 h 25 min". */
export function formatDuration(minutes: number): string {
    const hours = Math.floor(minutes / 60);
    const rest = minutes % 60;

    if (hours === 0) {
        return `${rest} min`;
    }

    return rest === 0 ? `${hours} h` : `${hours} h ${rest} min`;
}

/** An amount in euros in the interface language: "1.250,40 €". */
export function formatMoney(amount: number): string {
    return new Intl.NumberFormat(usePage().props.locale ?? 'es', {
        style: 'currency',
        currency: 'EUR',
    }).format(amount);
}
