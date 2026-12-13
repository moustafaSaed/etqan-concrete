import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import tailwindcss from '@tailwindcss/vite';

// إعدادات Vite: هو اللي بيجمّع ملفات CSS و JS ويطلعها في public/build
// شلنا تحميل الخطوط من النت عشان البرنامج يشتغل من غير إنترنت
export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/css/app.css', 'resources/js/app.js'],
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
