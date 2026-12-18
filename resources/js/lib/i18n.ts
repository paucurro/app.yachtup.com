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
