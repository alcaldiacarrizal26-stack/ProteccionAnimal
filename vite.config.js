import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';

export default defineConfig({
    publicDir: false,
    plugins: [
        laravel({
            input: [
                'public/css/app.css',
                'public/css/citizen.css',
                'public/css/profile.css',
                'public/css/admin.css',
                'public/css/director.css',
                'public/css/inline-migrations.css',
                'public/js/app.js',
                'public/js/citizen.js',
            ],
            refresh: true,
        }),
    ],
    build: {
        outDir: 'public/build',
        emptyOutDir: true,
    },
});
