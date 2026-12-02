import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';

export default defineConfig({
    publicDir: false,
    plugins: [
        laravel({
            input: [
                'resources/css/app.css',
                'resources/css/citizen.css',
                'resources/css/profile.css',
                'resources/css/admin.css',
                'resources/css/director.css',
                'resources/css/inline-migrations.css',
                'resources/js/app.js',
                'resources/js/citizen.js',
            ],
            refresh: true,
        }),
    ],
    build: {
        outDir: 'public/build',
        emptyOutDir: true,
    },
});
