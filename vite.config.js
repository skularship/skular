import tailwindcss from '@tailwindcss/vite';
import laravel from 'laravel-vite-plugin';
import { bunny } from 'laravel-vite-plugin/fonts';
import { existsSync, readFileSync, writeFileSync } from 'node:fs';
import { defineConfig, lazyPlugins } from 'vite-plus';

/**
 * QC mobile 2026-12-06: the fonts plugin writes a woff2 @font-face and then an identical woff one for every weight.
 * Browsers use the last matching face, so phones downloaded the bigger .woff and the preloaded .woff2 went to waste.
 * Every supported browser reads woff2, so the woff-only faces are dropped from the generated font CSS.
 */
const WOFF_FACE = /@font-face\s*\{[^}]*format\("woff"\)[^}]*\}\s*/g;
const woff2Only = () => ({
    name: 'skular:woff2-only',
    apply: 'build',
    enforce: 'post',
    // @fonts inlines the CSS kept in fonts-manifest.json, written after the bundle: clean that copy too.
    closeBundle() {
        const manifest = 'public/build/fonts-manifest.json';
        if (!existsSync(manifest)) {
            return;
        }
        const data = JSON.parse(readFileSync(manifest, 'utf8'));
        const styles = data.style?.familyStyles ?? {};
        Object.keys(styles).forEach((family) => {
            styles[family] = styles[family].replace(WOFF_FACE, '');
        });
        writeFileSync(manifest, JSON.stringify(data, null, 2) + '\n');
    },
    generateBundle(_options, bundle) {
        Object.values(bundle).forEach((asset) => {
            if (asset.type !== 'asset' || !asset.fileName.endsWith('.css')) {
                return;
            }
            const css = String(asset.source);
            if (!css.includes('format("woff")')) {
                return;
            }
            asset.source = css.replace(WOFF_FACE, '');
        });
    },
});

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
        woff2Only(),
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
