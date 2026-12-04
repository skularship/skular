// Indikator area serang dan skill (Revisi 2): muncul begitu tombol disentuh.
import * as THREE from 'three';
import { W } from './world.js';
import { G, dist } from './game.js';
import { skillOf, autoAim, resolveAim } from './skills.js';
import { pickAttackTarget } from './game.js';
import { S as SET } from './settings.js';

const C_OK = new THREE.Color('#8fdcff'), C_EDGE = new THREE.Color('#e6f7ff'), C_BAD = new THREE.Color('#ff4d4d');
let root, zones = [], rangeFill, rangeEdge, circFill, circEdge, rectFill, rectEdge, head, coneFill, coneEdge, tgtMark, atkRing, atkFill;
const mat = (op) => new THREE.MeshBasicMaterial({ color: '#8fdcff', transparent: true, opacity: op, depthWrite: false, side: THREE.DoubleSide, toneMapped: false });
function flat(geo) { return geo.rotateX(-Math.PI / 2); }
export function initIndicators() {
  root = new THREE.Group(); root.renderOrder = 8; W.scene.add(root);
  rangeFill = new THREE.Mesh(flat(new THREE.CircleGeometry(1, 64)), mat(0.08));
  rangeEdge = new THREE.Mesh(flat(new THREE.RingGeometry(0.975, 1, 96)), mat(0.75));
  circFill = new THREE.Mesh(flat(new THREE.CircleGeometry(1, 48)), mat(0.28));
  circEdge = new THREE.Mesh(flat(new THREE.RingGeometry(0.93, 1, 64)), mat(0.95));
  const rg = new THREE.PlaneGeometry(1, 1); rg.translate(0, 0.5, 0); flat(rg); rg.scale(1, 1, -1);
  rectFill = new THREE.Mesh(rg, mat(0.3));
  const eg = new THREE.BufferGeometry().setFromPoints([new THREE.Vector3(-0.5, 0, 0), new THREE.Vector3(-0.5, 0, 1), new THREE.Vector3(0.5, 0, 1), new THREE.Vector3(0.5, 0, 0)]);
  rectEdge = new THREE.Line(eg, new THREE.LineBasicMaterial({ color: '#e6f7ff', transparent: true, opacity: 0.95, depthWrite: false }));
  const hg = new THREE.BufferGeometry(); hg.setAttribute('position', new THREE.Float32BufferAttribute([-0.9, 0, 0, 0.9, 0, 0, 0, 0, 1.1], 3)); hg.setIndex([0, 2, 1]);
  head = new THREE.Mesh(hg, mat(0.7));
  coneFill = new THREE.Mesh(flat(new THREE.CircleGeometry(1, 40, 0, 1)), mat(0.28));
  coneEdge = new THREE.Mesh(flat(new THREE.RingGeometry(0.96, 1, 40, 1, 0, 1)), mat(0.95));
  tgtMark = new THREE.Group();
  for (let i = 0; i < 4; i++) { const a = new THREE.Mesh(flat(new THREE.RingGeometry(0.9, 1.15, 12, 1, i * Math.PI / 2 + 0.25, Math.PI / 2 - 0.5)), new THREE.MeshBasicMaterial({ color: '#ff3040', transparent: true, opacity: 0.95, depthWrite: false, toneMapped: false })); tgtMark.add(a); }
  atkFill = new THREE.Mesh(flat(new THREE.CircleGeometry(1, 64)), new THREE.MeshBasicMaterial({ color: '#ffffff', transparent: true, opacity: 0.06, depthWrite: false, toneMapped: false }));
  atkRing = new THREE.Mesh(flat(new THREE.RingGeometry(0.97, 1, 96)), new THREE.MeshBasicMaterial({ color: '#ffffff', transparent: true, opacity: 0.6, depthWrite: false, toneMapped: false }));
  for (const m of [rangeFill, rangeEdge, circFill, circEdge, rectFill, rectEdge, head, coneFill, coneEdge, tgtMark, atkFill, atkRing]) { m.renderOrder = 8; m.visible = false; root.add(m); }
  // garis jangkauan serang tower/crystal/monster jungle (maks 6 sekaligus)
  for (let i = 0; i < 6; i++) {
    const g = new THREE.Group();
    g.add(new THREE.Mesh(flat(new THREE.CircleGeometry(1, 72)), new THREE.MeshBasicMaterial({ color: '#ff3040', transparent: true, opacity: 0, depthWrite: false, toneMapped: false })));
    g.add(new THREE.Mesh(flat(new THREE.RingGeometry(0.985, 1, 128)), new THREE.MeshBasicMaterial({ color: '#ffffff', transparent: true, opacity: 0.55, depthWrite: false, toneMapped: false })));
    g.renderOrder = 7; g.visible = false; root.add(g); zones.push(g);
  }
}
function setCol(bad) {
  for (const m of [rangeEdge, circFill, circEdge, rectFill, head, coneFill, coneEdge]) m.material.color.copy(bad ? C_BAD : C_OK);
  rectEdge.material.color.copy(bad ? C_BAD : C_EDGE);
}
// state: { aim: {i, x, z, manual, cancel, tgt} | null, atkHeld, atkFlashT }
export function updateIndicators(state) {
  for (const m of root.children) m.visible = false;
  const P = G.player; if (!P || P.dead) return;
  const y = 0.13;
  if (SET.rangeLines) drawZones(P);
  // jangkauan basic attack + target terkunci
  if (state.atkHeld || G.t - (state.atkFlashT || -9) < 0.35) {
    const R = P.range + 0.4; atkFill.visible = atkRing.visible = true;
    atkFill.position.set(P.x, y, P.z); atkRing.position.set(P.x, y + 0.01, P.z); atkFill.scale.set(R, 1, R); atkRing.scale.set(R, 1, R);
    const t = P.tgt && !P.tgt.dead ? P.tgt : pickAttackTarget(P);
    if (t) showTarget(t);
  }
  const A = state.aim; if (!A) return;
  const S = skillOf(P, A.i);
  const aimPt = A.manual ? { x: A.x, z: A.z } : autoAim(P, A.i);
  const R = resolveAim(P, A.i, aimPt);
  setCol(A.cancel);
  const reach = S.range || S.rad;
  rangeFill.visible = rangeEdge.visible = true;
  rangeFill.position.set(P.x, y, P.z); rangeEdge.position.set(P.x, y + 0.01, P.z);
  rangeFill.scale.set(reach, 1, reach); rangeEdge.scale.set(reach, 1, reach);
  const ang = Math.atan2(R.dx, R.dz);
  if (S.aim === 'circle' || S.aim === 'self') {
    const r = S.rad, cx = S.aim === 'self' ? P.x : R.x, cz = S.aim === 'self' ? P.z : R.z;
    circFill.visible = circEdge.visible = true; circFill.position.set(cx, y + 0.02, cz); circEdge.position.set(cx, y + 0.03, cz);
    circFill.scale.set(r, 1, r); circEdge.scale.set(r, 1, r);
    if (S.aim === 'self') { rangeFill.visible = rangeEdge.visible = false; }
  } else if (S.aim === 'line' || S.aim === 'dash') {
    const len = S.range, w = S.w;
    rectFill.visible = rectEdge.visible = head.visible = true;
    for (const m of [rectFill, rectEdge]) { m.position.set(P.x, y + 0.02, P.z); m.rotation.y = ang; m.scale.set(w, 1, len - (S.aim === 'dash' ? 1.2 : 0)); }
    head.position.set(P.x + R.dx * (len - (S.aim === 'dash' ? 1.2 : 0)), y + 0.03, P.z + R.dz * (len - (S.aim === 'dash' ? 1.2 : 0))); head.rotation.y = ang; head.scale.setScalar(Math.max(1, w * 0.8));
  } else if (S.aim === 'cone') {
    const a = S.ang * Math.PI / 180;
    coneFill.visible = coneEdge.visible = true;
    for (const m of [coneFill, coneEdge]) { m.position.set(P.x, y + 0.02, P.z); m.scale.set(S.range, 1, S.range); m.rotation.y = ang - Math.PI / 2 - a / 2; }
    coneFill.geometry.dispose(); coneFill.geometry = flat(new THREE.CircleGeometry(1, 40, 0, a));
    coneEdge.geometry.dispose(); coneEdge.geometry = flat(new THREE.RingGeometry(0.96, 1, 40, 1, 0, a));
  }
  if (!A.manual && aimPt.tgt) showTarget(aimPt.tgt);
}
function showTarget(t) {
  tgtMark.visible = true; tgtMark.position.set(t.x, 0.15, t.z); const s = t.r + 0.5; tgtMark.scale.set(s, 1, s); tgtMark.rotation.y = G.t * 2.5;
}

// Tower/crystal musuh: garis putih saat hero mendekat; diserang tower = area merah berdenyut. Monster jungle: garis kuning.
function drawZones(P) {
  let n = 0;
  for (const e of G.ents) {
    if (n >= zones.length) break;
    if (e.dead) continue;
    const isS = (e.kind === 'tower' || e.kind === 'crystal') && e.team !== P.team, isM = e.kind === 'monster';
    if (!isS && !isM) continue;
    const R = e.range + P.r, d = dist(P, e);
    if (d > R + (isS ? 6 : 4)) continue;
    const z = zones[n++], [fill, edge] = z.children, hit = isS && e.tgt === P;
    z.visible = true; z.position.set(e.x, 0.11, e.z); z.scale.set(R, 1, R);
    const near = Math.max(0, Math.min(1, (R + (isS ? 6 : 4) - d) / 4));
    edge.material.color.set(hit ? '#ff3040' : isS ? '#ffffff' : '#ffd36b');
    edge.material.opacity = (hit ? 0.95 : 0.25 + 0.45 * near);
    fill.material.opacity = hit ? 0.12 + 0.08 * Math.sin(G.t * 10) : 0;
  }
}
