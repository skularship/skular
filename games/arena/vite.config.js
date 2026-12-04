// Skular Arena build: source in games/arena, output served by Laravel from public/games/arena (base /games/arena/).
// Assets (models, sfx, fonts) already live in public/games/arena and are used as publicDir in dev only; the build
// writes index.html + assets/ next to them without wiping them (emptyOutDir false, copyPublicDir false).
import { defineConfig } from 'vite';
import { fileURLToPath } from 'node:url';

const out = fileURLToPath(new URL('../../public/games/arena', import.meta.url));

export default defineConfig({
  base: '/games/arena/',
  publicDir: out,
  build: {
    outDir: out,
    emptyOutDir: false,
    copyPublicDir: false,
    assetsDir: 'assets',
    chunkSizeWarningLimit: 1200,
  },
  server: {
    // Dev tanpa Laravel: dompet otomatis jalan lokal (wallet.js). Dengan Laravel lokal, proxy API-nya.
    proxy: { '/game/arena': 'http://127.0.0.1:8000' },
  },
});
