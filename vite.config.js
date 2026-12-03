import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import tailwindcss from '@tailwindcss/vite';

export default defineConfig({
    plugins: [
        laravel({
            input: [
                'resources/css/storefront.css',
                'resources/js/storefront.js',
                'resources/css/admin.css',
                'resources/js/admin.js',
                // Storefront themes (resources/themes/<name>)
                'resources/themes/aurelle/css/theme.css',
                'resources/themes/aurelle/js/theme.js',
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
