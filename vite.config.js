import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import tailwindcss from '@tailwindcss/vite';

export default defineConfig({
    // Docker listens on all interfaces, but the browser needs a loopback URL for assets and HMR.
    server: process.env.LARAVEL_SAIL ? {
        hmr: { host: '127.0.0.1' },
    } : {},
    plugins: [
        tailwindcss(),
        laravel({
            input: [
                'resources/css/app.css',
                'resources/css/invoice.css',
                'resources/css/invoice-draft.css',
                'resources/js/app.js',
            ],
            refresh: true,
        }),
    ],
});
