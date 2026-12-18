import { createInertiaApp, router } from '@inertiajs/vue3';
import { initializeTheme } from '@/composables/useAppearance';
import AppLayout from '@/layouts/AppLayout.vue';
import AuthLayout from '@/layouts/AuthLayout.vue';
import SettingsLayout from '@/layouts/settings/Layout.vue';
import { initializeFlashToast } from '@/lib/flashToast';
import { registerServiceWorker } from '@/lib/offline';
import { trans } from '@/lib/i18n';

const appName = import.meta.env.VITE_APP_NAME || 'YachtUp';

void createInertiaApp({
    title: (title) => (title ? `${title} · ${appName}` : appName),
    layout: (name) => {
        switch (true) {
            case name === 'ErrorPage':
            case name.startsWith('display/'):
                return null;
            case name.startsWith('auth/'):
                return AuthLayout;
            case name.startsWith('settings/'):
                return [AppLayout, SettingsLayout];
            default:
                return AppLayout;
        }
    },
    withApp: (app) => {
        app.config.globalProperties.$t = trans;

        app.directive('focus', {
            mounted: (el: HTMLElement, shouldFocus) => {
                if (shouldFocus.value !== false) {
                    el.focus();
                }
            },
        });
    },
    progress: {
        color: '#0e7490',
    },
});

// Keep <html lang> in sync when the user switches language without reloading.
router.on('navigate', (event) => {
    const locale = event.detail.page.props.locale;

    if (typeof locale === 'string') {
        document.documentElement.lang = locale;
    }
});

// This will set light / dark mode on page load...
initializeTheme();

// This will listen for flash toast data from the server...
initializeFlashToast();

// Offline mode: keeps the app and the pages already opened for when there is no coverage.
registerServiceWorker();
