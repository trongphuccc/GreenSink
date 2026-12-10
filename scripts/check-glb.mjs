// Duyệt chất lượng mô hình .glb trước khi dùng (Đợt 6): render 2 góc (3/4 + chính diện) trên nền sáng, in số node,
// tam giác, kích thước hộp bao (m) → <out>/<tên>.png + report.json.
// Chạy: node scripts/check-glb.mjs <thư mục .glb> <thư mục ảnh ra>
// (mặc định: src/themes/greensink-child/assets/models → tests/preview_batch6/glb-check)
import { createRequire } from 'node:module';
import { fileURLToPath } from 'node:url';
import { createServer } from 'node:http';
import { readFileSync, readdirSync, mkdirSync, writeFileSync, existsSync } from 'node:fs';
import path from 'node:path';

const root = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '..');
const req = createRequire(path.join(root, 'frontend/package.json'));
const { chromium } = req('playwright-core');
const threeDir = path.join(root, 'frontend/node_modules/three');
const src = path.resolve(process.argv[2] ?? path.join(root, 'src/themes/greensink-child/assets/models'));
const out = path.resolve(process.argv[3] ?? path.join(root, 'tests/preview_batch6/glb-check'));
mkdirSync(out, { recursive: true });
const files = readdirSync(src).filter((f) => f.endsWith('.glb')).sort();

const PAGE = `<!doctype html><html><body style="margin:0;background:#F5F6F5">
<script type="importmap">{"imports":{"three":"/three/build/three.module.js","three/addons/":"/three/examples/jsm/"}}</script>
<script type="module">
import * as THREE from 'three';
import { GLTFLoader } from 'three/addons/loaders/GLTFLoader.js';
import { RoomEnvironment } from 'three/addons/environments/RoomEnvironment.js';
const r = new THREE.WebGLRenderer({ antialias: true, preserveDrawingBuffer: true });
r.setSize(900, 600); r.setPixelRatio(1); r.toneMapping = THREE.ACESFilmicToneMapping; r.outputColorSpace = THREE.SRGBColorSpace;
document.body.appendChild(r.domElement);
const scene = new THREE.Scene(); scene.background = new THREE.Color('#F5F6F5');
scene.environment = new THREE.PMREMGenerator(r).fromScene(new RoomEnvironment(), 0.04).texture;
const sun = new THREE.DirectionalLight('#fff', 1.4); sun.position.set(2, 4, 3); scene.add(sun);
const cam = new THREE.PerspectiveCamera(32, 1.5, 0.01, 100);
window.render = async (url, view) => {
  const g = (await new GLTFLoader().loadAsync(url)).scene;
  scene.add(g);
  const box = new THREE.Box3().setFromObject(g), size = box.getSize(new THREE.Vector3()), c = box.getCenter(new THREE.Vector3());
  const d = Math.max(size.x, size.y, size.z) * 2.2;
  const dir = view === 'front' ? new THREE.Vector3(0, 0.15, 1) : new THREE.Vector3(0.9, 0.55, 1.1);
  cam.position.copy(c).add(dir.normalize().multiplyScalar(d)); cam.lookAt(c);
  r.render(scene, cam);
  let tris = 0, nodes = 0; g.traverse((o) => { nodes++; if (o.isMesh) tris += (o.geometry.index ? o.geometry.index.count : o.geometry.attributes.position.count) / 3; });
  scene.remove(g);
  return { size: size.toArray().map((v) => +v.toFixed(3)), tris, nodes };
};
window.ready = true;
</script></body></html>`;

const types = { '.js': 'text/javascript', '.glb': 'model/gltf-binary', '.html': 'text/html' };
const server = createServer((q, s) => {
  const u = decodeURIComponent(new URL(q.url, 'http://x').pathname);
  let f = null;
  if (u === '/') return s.writeHead(200, { 'content-type': 'text/html' }).end(PAGE);
  if (u.startsWith('/three/')) f = path.join(threeDir, u.slice(7));
  if (u.startsWith('/glb/')) f = path.join(src, path.basename(u));
  if (!f || !existsSync(f)) return s.writeHead(404).end();
  s.writeHead(200, { 'content-type': types[path.extname(f)] ?? 'application/octet-stream' }).end(readFileSync(f));
}).listen(0);
const base = `http://127.0.0.1:${server.address().port}`;

const browser = await chromium.launch({ channel: 'chrome', args: ['--enable-unsafe-swiftshader', '--ignore-gpu-blocklist'] });
const page = await browser.newPage({ viewport: { width: 900, height: 600 } });
const errors = [];
page.on('pageerror', (e) => errors.push(String(e)));
await page.goto(base);
await page.waitForFunction(() => window.ready);
const report = {};
for (const f of files) {
  const name = f.replace(/\.glb$/, '');
  for (const view of ['34', 'front']) {
    report[name] = await page.evaluate(([u, v]) => window.render(u, v), [`/glb/${f}`, view]);
    await page.screenshot({ path: path.join(out, `${name}-${view}.png`) });
  }
  report[name].kb = Math.round(readFileSync(path.join(src, f)).length / 1024);
  console.log(name, JSON.stringify(report[name]));
}
writeFileSync(path.join(out, 'report.json'), JSON.stringify(report, null, 1));
await browser.close();
server.close();
if (errors.length) console.log('errors', errors);
