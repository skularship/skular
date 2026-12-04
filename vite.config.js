import tailwindcss from '@tailwindcss/vite';
import laravel from 'laravel-vite-plugin';
import { bunny } from 'laravel-vite-plugin/fonts';
import { defineConfig, lazyPlugins } from 'vite-plus';

export default defineConfig({
    plugins: lazyPlugins(() => [
        laravel({
            input: [
                'resources/css/app.css',
                'resources/css/prose.css',
                'resources/js/app.js',
                'resources/js/passkeys.js',
            ],
            refresh: true,
            fonts: [
                // Display font of the mentee app: headings, buttons, numbers and labels
                // (--font-display in app.css). The reading font, Inter with the optical-size
                // axis, is bundled from @fontsource-variable/inter by app.css. 400 stays
                // because Nunito is also an optional Inti Materi font (config/content.php).
                bunny('Nunito', {
                    weights: [400, 600, 700, 800, 900],
                    preload: [{ weight: 800 }, { weight: 900 }],
                }),
                // Optional Inti Materi fonts (config/content.php). Self-hosted and
                // not preloaded: the browser only downloads them when material uses them.
                // Rubik was the old app font; it stays available for existing material only.
                bunny('Rubik', {
                    weights: [400, 700],
                    preload: false,
                }),
                bunny('Plus Jakarta Sans', {
                    weights: [400, 700],
                    preload: false,
                }),
                bunny('Poppins', {
                    weights: [400, 700],
                    preload: false,
                }),
                bunny('Lora', {
                    weights: [400, 700],
                    styles: ['normal', 'italic'],
                    preload: false,
                }),
                bunny('Merriweather', {
                    weights: [400, 700],
                    styles: ['normal', 'italic'],
                    preload: false,
                }),
            ],
        }),
        tailwindcss(),
    ]),
    server: {
        cors: true,
        watch: {
            ignored: [
                '**/.agents/**',
                '**/.claude/**',
                '**/.cursor/**',
                '**/.junie/**',
                '**/storage/framework/views/**',
                '**/vendor/**',
            ],
        },
    },
});
