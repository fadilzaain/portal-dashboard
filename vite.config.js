import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import tailwindcss from '@tailwindcss/vite';

export default defineConfig({
    plugins: [
        laravel({
            input: [
                'resources/css/app.css',
                'resources/js/app.js',
                'resources/css/layout/app-shell.css',
                'resources/css/layout/cards.css',
                'resources/js/layout/cards-fx.js',
                'resources/css/layout/pembaruan.css',
                'resources/js/layout/pembaruan.js',
                'resources/css/portal/dashboard.css',
                'resources/js/portal/dashboard.js',
                'resources/css/portal/pelayananpasien.css',
                'resources/js/portal/pelayananpasien.js',
                'resources/css/portal/indikator-mutu.css',
                'resources/js/portal/indikator-mutu.js',
                'resources/css/portal/keuangan.css',
                'resources/js/portal/keuangan.js',
                'resources/css/portal/klaimbpjs.css',
                'resources/js/portal/klaimbpjs.js',
                'resources/css/portal/bor-modal.css',
                'resources/js/portal/bor-modal.js',
                'resources/js/portal/igd-capacity-tabs.js',
                'resources/css/portal/igd-capacity-tabs.css',
                'resources/css/portal/portal-navbar.css',
                'resources/css/portal/sdm.css',
                'resources/js/portal/sdm.js',
                'resources/css/portal/auth.css',
                'resources/css/portal/pengguna.css',
                'resources/css/portal/iku.css',
                'resources/js/portal/iku.js'
            ],
            refresh: true,
        }),
        tailwindcss(),
    ],
    server: {
        watch: {
            ignored: ['**/storage/framework/views/**'],
        },
    },
});