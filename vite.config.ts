import inertia from '@inertiajs/vite';
import { wayfinder } from '@laravel/vite-plugin-wayfinder';
import tailwindcss from '@tailwindcss/vite';
import vue from '@vitejs/plugin-vue';
import laravel from 'laravel-vite-plugin';
import { bunny } from 'laravel-vite-plugin/fonts';
import { defineConfig, lazyPlugins } from 'vite-plus';
import { VitePWA } from 'vite-plugin-pwa';

export default defineConfig({
    plugins: lazyPlugins(() => [
        laravel({
            input: ['resources/css/app.css', 'resources/js/app.ts'],
            refresh: true,
            fonts: [
                bunny('Inter', {
                    weights: [400, 500, 600, 700],
                }),
            ],
        }),
        inertia(),
        tailwindcss(),
        vue({
            template: {
                transformAssetUrls: {
                    base: null,
                    includeAbsolute: false,
                },
            },
        }),
        wayfinder({
            formVariants: true,
        }),
        // Offline mode: the service worker is served at /sw.js by Laravel (see
        // routes/web.php) so it controls the whole app, not only /build/.
        VitePWA({
            injectRegister: false,
            registerType: 'autoUpdate',
            scope: '/',
            base: '/',
            buildBase: '/build/',
            manifestFilename: 'manifest.webmanifest',
            manifest: {
                name: 'YachtUp · Partes de trabajo',
                short_name: 'YachtUp',
                lang: 'es',
                start_url: '/inicio',
                scope: '/',
                display: 'standalone',
                background_color: '#ffffff',
                theme_color: '#0f1520',
                icons: [
                    {
                        src: '/apple-touch-icon.png',
                        sizes: '180x180',
                        type: 'image/png',
                    },
                ],
            },
            workbox: {
                globPatterns: ['**/*.{js,css,woff2,woff,svg,png,ico}'],
                inlineWorkboxRuntime: true,
                // The worker lives at /sw.js; the files it precaches are under /build/.
                modifyURLPrefix: { '': '/build/' },
                navigateFallback: null,
                cleanupOutdatedCaches: true,
                clientsClaim: true,
                skipWaiting: true,
                runtimeCaching: [
                    {
                        // Pages opened before (My jobs, the reports) open again without coverage.
                        urlPattern: ({ request }) =>
                            request.mode === 'navigate',
                        handler: 'NetworkFirst',
                        options: {
                            cacheName: 'yachtup-pages',
                            networkTimeoutSeconds: 5,
                            expiration: { maxEntries: 80 },
                        },
                    },
                    {
                        // Inertia visits between pages (JSON with the X-Inertia header).
                        urlPattern: ({ request }) =>
                            request.headers.get('X-Inertia') === 'true',
                        handler: 'NetworkFirst',
                        options: {
                            cacheName: 'yachtup-inertia',
                            networkTimeoutSeconds: 5,
                            expiration: { maxEntries: 80 },
                        },
                    },
                    {
                        // Photos and PDFs of jobs and reports.
                        urlPattern: ({ url }) =>
                            url.pathname.startsWith('/adjuntos/'),
                        handler: 'CacheFirst',
                        options: {
                            cacheName: 'yachtup-files',
                            expiration: {
                                maxEntries: 200,
                                maxAgeSeconds: 60 * 60 * 24 * 30,
                            },
                        },
                    },
                ],
            },
        }),
    ]),
    server: {
        watch: {
            ignored: [
                '**/.agents/**',
                '**/.claude/**',
                '**/.cursor/**',
                '**/.junie/**',
                '**/vendor/**',
            ],
        },
    },
    lint: {
        ignorePatterns: [
            'vendor/**',
            'node_modules/**',
            'public/**',
            'bootstrap/ssr/**',
            'tailwind.config.js',
            'resources/js/actions/**',
            'resources/js/components/ui/*',
            'resources/js/routes/**',
            'resources/js/wayfinder/**',
        ],
        options: {
            denyWarnings: true,
            typeAware: true,
        },
    },
    fmt: {
        printWidth: 80,
        tabWidth: 4,
        singleQuote: true,
        semi: true,
        singleAttributePerLine: false,
        htmlWhitespaceSensitivity: 'css',
        ignorePatterns: [
            '.github/**',
            'composer.json',
            'resources/js/components/ui/*',
            'resources/views/mail/*',
        ],
        sortTailwindcss: {
            functions: ['clsx', 'cn', 'cva'],
            stylesheet: 'resources/css/app.css',
        },
    },
});
