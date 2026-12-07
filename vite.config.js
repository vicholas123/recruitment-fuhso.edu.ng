import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import { fileURLToPath } from 'node:url';

export default defineConfig({
    plugins: [
        laravel({
            input: [
                'resources/css/app.css',
                'resources/js/app.js',
                'resources/css/public.scss',
                'resources/js/public.js',
                'resources/js/cbt.js',
                'resources/js/proctoring-check.js',
                'resources/js/system-check.js',
            ],
            refresh: true,
        }),
    ],
    resolve: {
        alias: {
            '@uswds-assets': fileURLToPath(new URL('./node_modules/@uswds/uswds/dist', import.meta.url)),
        },
    },
    css: {
        preprocessorOptions: {
            scss: {
                loadPaths: ['node_modules/@uswds/uswds/packages'],
                quietDeps: true,
                silenceDeprecations: ['import', 'global-builtin', 'color-functions'],
            },
        },
    },
    server: {
        watch: {
            ignored: ['**/storage/framework/views/**'],
        },
    },
});
