// Render ảnh đại diện SP từ CHÍNH cảnh 3D procedural (SP chưa có ảnh chụp thật).
// Chạy: cd frontend && npm run posters   (cần Chrome cài sẵn; không tải gì từ Internet)
import { execFileSync } from 'node:child_process';
import { mkdirSync, writeFileSync } from 'node:fs';
import { createRequire } from 'node:module';
import { fileURLToPath, pathToFileURL } from 'node:url';
import path from 'node:path';

const root = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '..');
// vite + playwright-core nằm trong frontend/node_modules
const req = createRequire(path.join(root, 'frontend/package.json'));
const { createServer } = await import(pathToFileURL(req.resolve('vite')).href);
const { chromium } = req('playwright-core');
const php = process.env.PHP_BIN || 'C:/xampp/php/php.exe';
const imageDir = path.join(root, 'database/seed/images');
mkdirSync(imageDir, { recursive: true });

const data = JSON.parse(execFileSync(php, [path.join(root, 'scripts/export-models.php')], { encoding: 'utf8' }));

const jobs = [];
// Đợt 5: trang chủ chuyển sang ảnh thật (assets/stage-real, scripts/make-stage-real.py) → chỉ còn render ảnh SP.
{
  for (const p of data.products) {
    jobs.push({ out: path.join(imageDir, `${p.sku}.webp`), w: 1200, h: 1200, qs: `kind=studio&model=${p.model}&finish=${p.finish}&glaze=1&bg=%23FFFFFF${p.part ? `&part=${p.part}` : ''}` }); // nền trắng đồng bộ ảnh chụp thật trên lưới SP
  }
}

const server = await createServer({ root: path.join(root, 'frontend'), server: { port: 5199, strictPort: true }, logLevel: 'error' });
await server.listen();
const browser = await chromium.launch({ channel: 'chrome', args: ['--enable-unsafe-swiftshader', '--ignore-gpu-blocklist'] });
try {
  const page = await browser.newPage();
  page.on('pageerror', (e) => console.error('pageerror', e.message));
  for (const j of jobs) {
    await page.setViewportSize({ width: j.w, height: j.h });
    await page.goto(`http://localhost:5199/poster.html?${j.qs}`);
    await page.waitForFunction(() => window.__poster, null, { timeout: 120000 });
    const url = await page.evaluate(() => window.__poster);
    const buf = Buffer.from(url.split(',')[1], 'base64');
    writeFileSync(j.out, buf);
    console.log(`${path.relative(root, j.out)}  ${(buf.length / 1024).toFixed(1)} KB`);
  }
} finally {
  await browser.close();
  await server.close();
}
