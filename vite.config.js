import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import { bunny } from 'laravel-vite-plugin/fonts';
import tailwindcss from '@tailwindcss/vite';
import react from '@vitejs/plugin-react';

export default defineConfig({
    plugins: [
        laravel({
            input: [
                'resources/css/app.css',
                'resources/js/app.js',
                'resources/css/customer-os.css',
                'resources/js/customer-os/main.tsx',
                'resources/js/passkey-login.ts',
            ],
            refresh: true,
            fonts: [bunny('Instrument Sans', { weights: [400, 500, 600] })],
        }),
        tailwindcss(),
        react({ include: /resources\/js\/customer-os\/.*\.tsx$/ }),
    ],
    server: { watch: { ignored: ['**/storage/framework/views/**'] } },
});
