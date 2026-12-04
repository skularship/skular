// Pindai public/games/arena/models dan tulis manifest.json supaya game tahu model mana yang tersedia.
// Dipanggil otomatis oleh `npm run dev` dan `npm run build`, atau manual `npm run models`.
import { readdirSync, statSync, writeFileSync, existsSync } from 'node:fs';
import { join, extname, basename } from 'node:path';
import { fileURLToPath } from 'node:url';

const ROOT = fileURLToPath(new URL('../../../public/games/arena/models/', import.meta.url));
const MESH = ['.fbx', '.glb', '.gltf'], TEX = ['.png', '.jpg', '.jpeg', '.webp'];
const ls = d => (existsSync(d) ? readdirSync(d) : []);
const isDir = p => statSync(p).isDirectory();

// Folder karakter: model.* + animasi (nama file = nama klip) + texture.* opsional
function charFolder(rel) {
  const abs = join(ROOT, rel), out = { model: null, anims: {}, texture: null };
  for (const f of ls(abs)) {
    const ext = extname(f).toLowerCase(), name = basename(f, extname(f)).toLowerCase(), p = `${rel}/${f}`;
    if (TEX.includes(ext) && name.startsWith('texture')) out.texture = p;
    else if (MESH.includes(ext)) { if (name === 'model') out.model = p; else out.anims[name] = p; }
  }
  if (!out.model) { const first = Object.keys(out.anims)[0]; if (first) out.model = out.anims[first]; }
  return out.model ? out : null;
}
const M = { heroes: {}, minions: {}, structures: {}, monsters: {} };
for (const group of ['heroes', 'minions']) for (const d of ls(join(ROOT, group))) if (isDir(join(ROOT, group, d))) { const c = charFolder(`${group}/${d}`); if (c) M[group][d.toLowerCase()] = c; }
for (const group of ['structures', 'monsters']) for (const f of ls(join(ROOT, group))) {
  const p = join(ROOT, group, f);
  if (isDir(p)) { const c = charFolder(`${group}/${f}`); if (c) M[group][f.toLowerCase()] = c; continue; }
  if (MESH.includes(extname(f).toLowerCase())) M[group][basename(f, extname(f)).toLowerCase()] = { model: `${group}/${f}`, anims: {}, texture: null };
}
writeFileSync(join(ROOT, 'manifest.json'), JSON.stringify(M, null, 1));
const n = Object.values(M).reduce((a, g) => a + Object.keys(g).length, 0);
console.log(`[models] ${n} model terdaftar di public/models/manifest.json`);
