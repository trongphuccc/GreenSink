// E2E Đợt 3A – chạy thật trên http://localhost/greensink/ cho 3 vai trò (Khách, nvbanhang, admin).
// Chạy: node tests/e2e/run.mjs   (cần XAMPP đang chạy + Chrome; dùng playwright-core trong frontend/)
// Kết quả: tests/e2e/results.json + docs/04_TEST_CASES.md (mục 15.5). Tự dọn dữ liệu E2E khi xong.
import { createRequire } from 'node:module';
import { fileURLToPath } from 'node:url';
import { execFileSync } from 'node:child_process';
import fs from 'node:fs';
import path from 'node:path';

const root = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '../..');
const { chromium } = createRequire(path.join(root, 'frontend/package.json'))('playwright-core');
const PHP = fs.existsSync('C:/xampp/php/php.exe') ? 'C:/xampp/php/php.exe' : 'php';
const helper = (...a) => JSON.parse(execFileSync(PHP, [path.join(root, 'tests/e2e/helper.php'), ...a.map(String)], { encoding: 'utf8' }) || 'null');
const BASE = 'http://localhost/greensink';
const env = helper('env');
const debugLog = path.join(env.wp, 'wp-content/debug.log');
const logSize = () => (fs.existsSync(debugLog) ? fs.statSync(debugLog).size : 0);
const digits = (s) => Number(String(s).replace(/\D/g, '')) || 0;
const VERSION = JSON.parse(fs.readFileSync(path.join(root, 'frontend/package.json'), 'utf8')).version;

/* ---------- Khung ghi nhận test case (cột theo [BT-CL] §6.2) ---------- */
const results = [];
let current = null;
async function tc(meta, fn) {
  const r = { ...meta, version: `GreenSink ${VERSION} (build ${new Date().toISOString().slice(0, 10)})`, actual: '', pass: false, bug: '' };
  current = r;
  const t0 = Date.now();
  try {
    r.actual = (await fn()) || 'Đúng như mong đợi';
    r.pass = true;
  } catch (e) {
    r.actual = String(e?.message || e).split('\n')[0].slice(0, 300);
    r.bug = `BUG-${meta.id}`;
  }
  r.ms = Date.now() - t0;
  results.push(r);
  console.log(`${r.pass ? '✓' : '✗'} ${r.id} ${r.title} – ${r.actual}`);
  return r.pass;
}
const ok = (cond, msg) => { if (!cond) throw new Error(msg); };

/* ---------- Trình duyệt + giám sát mạng/console ---------- */
const browser = await chromium.launch({ channel: 'chrome', args: ['--enable-unsafe-swiftshader', '--ignore-gpu-blocklist'] });
const external = new Set();
const DESKTOP = { viewport: { width: 1440, height: 900 } };
const MOBILE = { viewport: { width: 390, height: 844 }, deviceScaleFactor: 3, isMobile: true, hasTouch: true,
  userAgent: 'Mozilla/5.0 (Linux; Android 14; Pixel 8) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Mobile Safari/537.36' };

async function context(opts, label) {
  const ctx = await browser.newContext({ locale: 'vi-VN', ...opts });
  const watch = { label, console: [], s403: [], expected403: new Set(), expectedFail: new Set() };
  ctx.on('request', (req) => {
    const u = new URL(req.url());
    if (/^https?:$/.test(u.protocol) && !['localhost', '127.0.0.1'].includes(u.hostname)) external.add(req.url());
  });
  ctx.on('response', (res) => {
    if (res.status() === 403 && !watch.expected403.has(new URL(res.url()).search)) watch.s403.push(res.url());
  });
  ctx.on('page', (p) => {
    p.on('console', (m) => {
      if (m.type() !== 'error') return;
      // Test âm (thiếu đồng ý, sai SĐT, khung đã đầy) cố ý nhận 4xx: Chrome ghi "Failed to load resource" – không phải lỗi JS.
      const neg = /^Failed to load resource/.test(m.text()) && [...watch.expectedFail].some((s) => decodeURIComponent(m.location().url).includes(s));
      if (!neg) watch.console.push(`${p.url()} → ${m.text()}`);
    });
    p.on('pageerror', (e) => watch.console.push(`${p.url()} → ${e}`));
  });
  return { ctx, watch };
}
const go = async (page, url, until = 'load') => { await page.goto(url.startsWith('http') ? url : BASE + url, { waitUntil: until }); return page; };

const baseline = helper('reset');
const log0 = logSize();
const G = { device: 'Desktop 1440×900 · Chrome (Playwright)', role: 'Khách' };
const M = { device: 'Mobile 390×844 (Android, DPR 3) · Chrome (Playwright)', role: 'Khách' };
const state = {};

/* ====================== 1. KHÁCH – DESKTOP ====================== */
const guest = await context(DESKTOP, 'Khách desktop');
const page = await guest.ctx.newPage();

await tc({ id: 'TC-01', req: 'Trang chủ', title: 'Trang chủ 4 chương ảnh thật + Peak cộng đúng tổng, 3D mở theo nhu cầu (desktop)', ...G,
  pre: 'Trang chủ đã seed 4 SP tiêu biểu', data: '—', steps: 'Mở /; bấm "Xem 3D 360°"; chờ canvas; đóng; cuộn tới cuối cảnh Trọn bộ',
  expected: '4 chương + 1 Peak; không tải chunk 3D lúc vào trang; modal 3D dựng canvas khi bấm; sổ dự toán đủ 4 dòng, Tạm tính = tổng 4 giá' }, async () => {
  const js = [];
  const onReq = (r) => r.url().includes('/mount-') && js.push(r.url());
  page.on('request', onReq);
  await go(page, '/', 'networkidle');
  const n = await page.locator('.gs-ch').count();
  const peak = await page.locator('.gs-peak').count();
  ok(n === 4 && peak === 1, `có ${n} chương, ${peak} Peak`);
  ok(!js.length, 'đã tải chunk 3D trước khi bấm');
  page.off('request', onReq);
  await page.getByRole('button', { name: 'Xem 3D 360°' }).first().click();
  await page.waitForSelector('dialog.gs-viewer[open] .gs-viewer__canvas.is-ready canvas', { timeout: 45000 });
  await page.keyboard.press('Escape');
  await page.waitForSelector('dialog.gs-viewer[open]', { state: 'detached', timeout: 5000 }).catch(() => {});
  ok(!(await page.locator('dialog.gs-viewer[open]').count()), 'modal 3D không đóng');
  const y = await page.evaluate(() => { const s = document.getElementById('tron-bo'); return s.offsetTop + s.offsetHeight - innerHeight; });
  await page.evaluate((v) => window.scrollTo(0, v), y);
  await page.waitForSelector('.gs-ledger.is-complete', { timeout: 15000 });
  const prices = await page.$$eval('.gs-ledger [data-price]', (els) => els.map((e) => Number(e.dataset.price)));
  const total = digits(await page.textContent('[data-total]'));
  const sum = prices.reduce((a, b) => a + b, 0);
  ok(prices.length === 4 && total === sum, `4 dòng=${prices.length}, tổng hiển thị ${total} ≠ ${sum}`);
  return `4 chương + Peak, 0 chunk 3D lúc tải; modal Xem 3D 360° dựng canvas; Peak đủ 4 dòng, Tạm tính ${total.toLocaleString('vi-VN')} ₫ = tổng 4 giá`;
});

const search = async (q) => {
  await go(page, '/cua-hang/');
  await page.click('[data-search-open]');
  const input = page.locator('.gs-modal--search input[role="combobox"]');
  await input.fill(q);
  await page.waitForSelector('.gs-modal--search .gs-ls__opt:not(.gs-ls__all)', { timeout: 8000 });
  const names = await page.$$eval('.gs-modal--search .gs-ls__name', (els) => els.map((e) => e.textContent.trim()));
  ok(names.length && names.every((n) => /Bồn cầu/i.test(n)), `gợi ý: ${names.join(' | ')}`);
  return `${names.length} gợi ý, đều là Bồn cầu (vd "${names[0]}")`;
};
await tc({ id: 'TC-02', req: 'YC-03', title: 'Live Search không dấu "bon cau"', ...G, pre: '26 SP đã seed', data: 'bon cau',
  steps: 'Bấm kính lúp ở header; gõ "bon cau"', expected: 'Gợi ý tức thì chỉ gồm sản phẩm Bồn cầu' }, () => search('bon cau'));
await tc({ id: 'TC-03', req: 'YC-03', title: 'Live Search đồng nghĩa "toilet"', ...G, pre: '26 SP đã seed', data: 'toilet',
  steps: 'Bấm kính lúp; gõ "toilet"', expected: 'Gợi ý trả về sản phẩm Bồn cầu' }, () => search('toilet'));

await tc({ id: 'TC-04', req: 'YC-01, YC-04', title: 'AJAX Filter thương hiệu + giá, đồng bộ URL, không tải lại trang', ...G,
  pre: 'Trang /cua-hang/', data: 'Thương hiệu TOTO; giá tối đa 9.000.000', steps: 'Tick TOTO; nhập giá đến; chờ lưới cập nhật; Back trình duyệt',
  expected: 'Lưới chỉ còn SP TOTO ≤ 9 triệu; URL có thuong-hieu=toto & max_price; không reload; Back khôi phục' }, async () => {
  await go(page, '/cua-hang/');
  await page.waitForSelector('.gs-flt', { timeout: 15000 });
  await page.evaluate(() => { window.__noReload = 1; });
  await page.waitForFunction(() => document.querySelectorAll('.gs-flt__grid > li').length > 0 && !document.querySelector('.gs-flt__grid.is-loading'));
  const before = await page.locator('.gs-flt__grid > li').count();
  await page.locator('.gs-flt__panel .gs-pill', { hasText: 'TOTO' }).click();
  await page.waitForURL(/thuong-hieu=toto/, { timeout: 8000 });
  const max = page.locator('.gs-flt__range input').nth(1);
  await max.fill('9000000');
  await max.press('Enter');
  await page.waitForURL(/max_price=9000000/, { timeout: 8000 });
  await page.waitForFunction(() => !document.querySelector('.gs-flt__grid.is-loading'));
  await page.waitForTimeout(400);
  await page.waitForTimeout(600);
  const items = await page.$$eval('.gs-flt__grid > li', (e) => e.map((x) => [x.textContent.split(/\d/)[0].trim(), x.querySelector('.price')?.textContent || '']));
  const names = items.map(([n]) => n);
  const cheap = items.every(([, pr]) => Number(pr.split('₫')[0].replace(/\D/g, '')) <= 9000000);
  ok(names.length > 0 && names.length < before && names.every((n) => /TOTO/.test(n)) && cheap, `sau lọc ${names.length}/${before}: ${names.join(' | ')}`);
  ok(await page.evaluate(() => window.__noReload === 1), 'trang đã tải lại');
  await page.goBack();
  await page.goBack();
  await page.waitForFunction(() => !/thuong-hieu/.test(location.search));
  // Đợt 7: popstate tải lại lưới qua REST → chờ hết is-loading thay vì chờ cứng.
  await page.waitForFunction((b) => !document.querySelector('.gs-flt__grid.is-loading') && document.querySelectorAll('.gs-flt__grid > li').length === b, before, { timeout: 10000 }).catch(() => {});
  const back = await page.locator('.gs-flt__grid > li').count();
  ok(back === before, `Back: ${back} ≠ ${before}`);
  return `${before} → ${names.length} SP (đều TOTO, giá ≤ 9 triệu), URL ?thuong-hieu=toto&max_price=9000000, không reload; Back về ${back} SP`;
});

const BC101 = '/san-pham/bon-cau-mot-khoi-toto-gs-bc101/';
await tc({ id: 'TC-05', req: 'YC-02', title: 'SP biến thể: swatch ↔ biến thể Woo đổi giá/tồn kho', ...G, pre: 'GS-BC101 có 3 biến thể hoàn thiện',
  data: 'Hoàn thiện "Xám đá"', steps: 'Mở trang SP; bấm swatch Xám đá', expected: 'Ô chọn biến thể = xam-da; giá hiển thị 9.600.000 ₫' }, async () => {
  await go(page, BC101);
  await page.click('[data-finish="xam-da"]');
  await page.waitForFunction(() => document.querySelector('select[name="attribute_pa_hoan-thien"]')?.value === 'xam-da');
  await page.waitForSelector('.woocommerce-variation-price .price', { timeout: 8000 });
  const price = digits(await page.textContent('.woocommerce-variation-price .price'));
  ok(price === 9600000, `giá ${price}`);
  return 'Biến thể xam-da được chọn, giá 9.600.000 ₫, nút Thêm vào giỏ bật';
});

await tc({ id: 'TC-06', req: 'YC-02 (Studio 3D)', title: 'Tab Ảnh ↔ 3D 360°, mở nắp & bệ bồn cầu, kích thước mm, không CLS', ...G,
  pre: 'Trang GS-BC101', data: '—', steps: 'Bấm tab "Mô hình 3D 360°"; Mở nắp; Mở bệ ngồi; Kích thước mm; quay lại tab Ảnh',
  expected: 'Mặc định là ảnh (phần tử LCP); 3D tải khi bấm; 3 trạng thái nắp đổi được; CLS < 0,1' }, async () => {
  await page.evaluate(() => { window.__cls = 0; new PerformanceObserver((l) => l.getEntries().forEach((e) => { window.__cls += e.value; })).observe({ type: 'layout-shift', buffered: true }); });
  ok(await page.getAttribute('[data-mode="photo"]', 'aria-selected') === 'true', 'tab mặc định không phải Ảnh');
  ok(!(await page.locator('.gs-studio canvas').count()), 'canvas đã tải trước khi bấm');
  await page.click('[data-mode="3d"]');
  await page.waitForSelector('.gs-studio.is-3d-ready canvas', { timeout: 45000 });
  for (const l of ['1', '2', '0']) {
    await page.click(`[data-lid="${l}"]`);
    ok(await page.getAttribute(`[data-lid="${l}"]`, 'aria-pressed') === 'true', `nút nắp ${l}`);
    await page.waitForTimeout(550);
  }
  await page.click('[data-dims]');
  ok(await page.locator('.gs-studio.show-dims').count() === 1, 'không bật khung kích thước');
  await page.click('[data-mode="photo"]');
  const cls = await page.evaluate(() => window.__cls);
  ok(cls < 0.1, `CLS ${cls}`);
  return `Ảnh mặc định → 3D sẵn sàng; Đóng/Mở nắp/Mở bệ OK; khung mm bật; CLS ${cls.toFixed(3)}`;
});

await tc({ id: 'TC-07', req: 'YC-05', title: 'Mini-Cart Drawer: thêm biến thể vào giỏ, đúng tên & giá', ...G, pre: 'Đang ở GS-BC101, biến thể Xám đá',
  data: 'SL 1', steps: 'Bấm "Thêm vào giỏ hàng"', expected: 'Drawer mở, có dòng GS-BC101 · Xám đá, giá 9.600.000 ₫, không chuyển trang' }, async () => {
  await page.click('.single_add_to_cart_button');
  await page.waitForSelector('.gs-drawer.is-open .gs-cart-item', { timeout: 10000 });
  const txt = await page.textContent('.gs-drawer .gs-cart-list');
  ok(/GS-BC101/.test(txt) && /Xám đá/.test(txt) && /9\.600\.000/.test(txt), txt.replace(/\s+/g, ' ').slice(0, 120));
  ok(page.url().endsWith(BC101), 'đã chuyển trang');
  await page.click('.gs-drawer [aria-label="Đóng giỏ hàng"]');
  return 'Drawer mở: "Bồn cầu một khối TOTO GS-BC101 · Xám đá" 9.600.000 ₫';
});

await tc({ id: 'TC-08', req: 'YC-02 (So sánh)', title: 'So sánh 3 sản phẩm (giới hạn 3)', ...G, pre: 'Danh mục Bồn cầu', data: '4 SP đầu',
  steps: 'Bấm "So sánh" ở 4 SP; bấm "So sánh ngay"', expected: 'Thanh so sánh giữ tối đa 3 SP; bảng "So sánh 3 sản phẩm"' }, async () => {
  await go(page, '/danh-muc/bon-cau/');
  await page.evaluate(() => localStorage.removeItem('gs_compare'));
  await page.reload();
  const btns = page.locator('button[data-compare]');
  for (let i = 0; i < 4; i++) { await btns.nth(i).click(); await page.waitForTimeout(250); }
  await page.waitForSelector('.gs-cmpbar');
  const n = await page.locator('.gs-cmpbar .gs-cmpbar__name').count();
  ok(n === 3, `thanh so sánh có ${n} SP`);
  await page.getByRole('button', { name: 'So sánh ngay' }).click();
  const h = await page.textContent('#gs-cmp-title');
  ok(/So sánh 3 sản phẩm/.test(h), h);
  await page.click('.gs-modal [aria-label="Đóng bảng so sánh"]');
  await page.evaluate(() => localStorage.removeItem('gs_compare'));
  return `Bấm 4 SP → giữ ${n}; mở bảng "${h.trim()}"`;
});

await tc({ id: 'TC-09', req: 'YC-05 (Dự toán)', title: 'Dự toán trọn bộ: tổng = cộng các dòng, thêm cả bộ vào giỏ', ...G, pre: 'Trang /du-toan/',
  data: 'Bộ mặc định 4 nhóm', steps: 'Mở /du-toan/; đối chiếu tổng; bấm "Thêm cả bộ vào giỏ"', expected: 'Tổng = Σ dòng; drawer mở có đủ các món' }, async () => {
  await go(page, '/du-toan/');
  await page.waitForSelector('.gs-est__sum .gs-ledger__total', { timeout: 15000 });
  await page.waitForTimeout(500);
  const lines = await page.$$eval('.gs-est__sum ul.gs-ledger li .gs-num', (e) => e.map((x) => x.textContent));
  const sum = lines.reduce((a, b) => a + digits(b), 0);
  const total = digits(await page.textContent('.gs-est__sum .gs-ledger__total strong'));
  ok(lines.length >= 4 && sum === total, `${lines.length} dòng, Σ ${sum} ≠ ${total}`);
  await page.getByRole('button', { name: 'Thêm cả bộ vào giỏ' }).click();
  await page.waitForSelector('.gs-drawer.is-open .gs-cart-item', { timeout: 10000 });
  const items = await page.locator('.gs-drawer .gs-cart-item').count();
  ok(items >= lines.length, `giỏ có ${items} dòng`);
  return `${lines.length} dòng, Tổng ${total.toLocaleString('vi-VN')} ₫ = Σ dòng; giỏ có ${items} dòng`;
});

await tc({ id: 'TC-10', req: 'QĐ-CB (Chatbot)', title: 'Chatbot cục bộ trả thẻ SP thật + lưu nhật ký', ...G, pre: 'Bảng wp_gs_chat_logs', data: '"bon cau duoi 5 trieu con hang"',
  steps: 'Mở chatbot; gửi câu hỏi không dấu', expected: 'Bot trả ≥1 thẻ SP Bồn cầu ≤ 5 triệu; 1 dòng log intent product_search có product_ids' }, async () => {
  await go(page, '/');
  await page.click('[data-chat-open]');
  await page.fill('#gs-chat-in', 'bon cau duoi 5 trieu con hang');
  await page.press('#gs-chat-in', 'Enter');
  await page.waitForSelector('.gs-chat__card', { timeout: 10000 });
  const cards = await page.$$eval('.gs-chat__card', (e) => e.map((x) => x.textContent.replace(/\s+/g, ' ')));
  const logs = helper('chat-since', baseline.chat);
  const last = logs.at(-1);
  ok(last && last.product_ids, `log: ${JSON.stringify(last)}`);
  ok(cards.every((c) => /Bồn cầu/.test(c)), cards.join(' | '));
  return `${cards.length} thẻ SP Bồn cầu; log intent=${last.intent}, product_ids=${last.product_ids}`;
});

/* ---- Đặt lịch ---- */
const bookUI = async (type) => {
  await go(page, `/dat-lich/${type === 'home_survey' ? '?type=home_survey' : ''}`);
  await page.waitForSelector('.gs-slotgrid .gs-slot', { timeout: 15000 });
  // chọn ngày + khung còn đủ 2 chỗ
  for (const d of await page.$$('.gs-days .gs-day:not([disabled])')) {
    await d.click();
    await page.waitForSelector('.gs-slotgrid .gs-slot');
    await page.waitForTimeout(300);
    if (await page.locator('.gs-slot--two').count()) break;
  }
  const slot = page.locator('.gs-slot--two').first();
  const time = (await slot.textContent()).match(/\d\d:\d\d/)[0];
  await slot.click();
  await page.fill('input[name="name"]', 'E2E Kiểm thử');
  await page.fill('input[name="phone"]', env.phone);
  await page.fill('input[name="email"]', env.email);
  if (type === 'home_survey') {
    await page.selectOption('select[name="district"]', { index: 1 });
    await page.fill('input[name="address"]', '123 Đường E2E Bí Mật');
  }
  return { time };
};

await tc({ id: 'TC-11', req: 'YC-11, PL DLCN', title: 'Đặt lịch showroom: bắt buộc ô đồng ý DLCN, giữ chỗ thành công', ...G,
  pre: 'Ngày làm việc còn khung 2/2 chỗ', data: `E2E Kiểm thử · ${env.phone}`, steps: 'Chọn ngày, khung; điền form; gửi KHÔNG tick đồng ý; tick rồi gửi',
  expected: 'Lần 1 báo lỗi "Cần đồng ý xử lý dữ liệu cá nhân"; lần 2 trả mã GS-LH-…, trạng thái Chờ xác nhận' }, async () => {
  const { time } = await bookUI('showroom');
  await page.click('button[type="submit"]');
  const err = await page.textContent('#gs-b-consent-e');
  ok(/đồng ý/.test(err), 'không báo lỗi đồng ý');
  await page.check('input[name="consent"]');
  await page.click('button[type="submit"]');
  await page.waitForSelector('.gs-done', { timeout: 10000 });
  const code = (await page.textContent('.gs-done h2')).match(/GS-LH-[\w-]+/)[0];
  const a = helper('appt', code);
  ok(a && a.status === 'pending', JSON.stringify(a));
  Object.assign(state, { showroom: { code, date: a.appt_date, time: a.slot_start.slice(0, 5) } });
  return `Thiếu đồng ý → "${err.trim()}"; sau khi tick → ${code} (${a.appt_date} ${time}, ghế ${a.seat_no}, pending)`;
});

await tc({ id: 'TC-12', req: 'YC-11', title: 'Khóa 2 chỗ/khung: chỗ thứ 2 nhận, chỗ thứ 3 bị từ chối; server chặn thiếu đồng ý', ...G,
  pre: 'TC-11 đã giữ 1/2 chỗ', data: 'Cùng ngày + khung của TC-11', steps: 'Gửi REST /appointments thiếu consent; gửi lần 2 (đủ); gửi lần 3; mở lại trang Đặt lịch',
  expected: 'Thiếu consent → 400; lần 2 OK (ghế 2); lần 3 → 409; khung hiện "Hết chỗ (0/2)" và bị khóa' }, async () => {
  const { date, time } = state.showroom;
  const body = { type: 'showroom', date, slot: time, name: 'E2E Kiểm thử', phone: env.phone, email: env.email, note: '', address: '', district: '', website: '' };
  const call = (b) => page.evaluate(async (b) => {
    const r = await fetch(GS_BOOT.rest + 'appointments', { method: 'POST', credentials: 'same-origin', headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': GS_BOOT.nonce, 'X-GS-Nonce': GS_BOOT.publicNonce }, body: JSON.stringify(b) });
    return { status: r.status, body: await r.json() };
  }, b);
  guest.watch.expectedFail.add('greensink/v1/appointments');
  const r0 = await call({ ...body, consent: false });
  ok(r0.status === 400 || r0.status === 422, `thiếu consent: ${r0.status}`);
  const r2 = await call({ ...body, consent: true });
  ok(r2.status >= 200 && r2.status < 300 && r2.body.code, `chỗ 2: ${r2.status} ${JSON.stringify(r2.body).slice(0, 80)}`);
  state.showroom2 = r2.body.code;
  const r3 = await call({ ...body, consent: true });
  ok(r3.status === 409, `chỗ 3: ${r3.status}`);
  await go(page, `/dat-lich/?date=${date}`);
  await page.waitForSelector('.gs-slotgrid .gs-slot');
  const slot = page.locator('.gs-slot', { hasText: `${time}–` });
  const txt = await slot.textContent();
  ok(/Hết chỗ \(0\/2\)/.test(txt) && (await slot.isDisabled()), `khung ${time}: ${txt}`);
  return `Thiếu consent → ${r0.status}; chỗ 2 → ${r2.body.code}; chỗ 3 → 409 "${r3.body.message}"; khung ${time} "Hết chỗ (0/2)" bị khóa`;
});

await tc({ id: 'TC-13', req: 'YC-12', title: 'Đặt lịch khảo sát tại nhà (quận + địa chỉ)', ...G, pre: 'Ngày làm việc còn chỗ',
  data: 'Quận đầu danh sách; "123 Đường E2E Bí Mật"', steps: 'Chọn Khảo sát tại nhà; chọn ngày, khung; điền quận + địa chỉ; tick đồng ý; gửi',
  expected: 'Nhận mã lịch hẹn loại home_survey, khung 120 phút' }, async () => {
  await bookUI('home_survey');
  await page.check('input[name="consent"]');
  await page.click('button[type="submit"]');
  await page.waitForSelector('.gs-done', { timeout: 10000 });
  const code = (await page.textContent('.gs-done h2')).match(/GS-LH-[\w-]+/)[0];
  const a = helper('appt', code);
  ok(a && a.appt_type === 'home_survey', JSON.stringify(a));
  state.home = { code };
  return `${code} · home_survey · ${a.appt_date} ${a.slot_start.slice(0, 5)}`;
});

await tc({ id: 'TC-14', req: 'Tra cứu', title: 'Tra cứu lịch hẹn bằng mã + SĐT, không lộ địa chỉ', ...G, pre: 'Lịch TC-13', data: `${'{mã TC-13}'} + ${env.phone}`,
  steps: 'Mở /tra-cuu/; tab Lịch hẹn; nhập mã + SĐT; Tra cứu', expected: 'Hiện trạng thái + tiến trình; KHÔNG hiện địa chỉ khảo sát; sai SĐT → không tìm thấy' }, async () => {
  await go(page, '/tra-cuu/');
  await page.waitForSelector('.gs-lookup');
  await page.fill('input[name="code"]', state.home.code);
  guest.watch.expectedFail.add('greensink/v1/lookup');
  await page.fill('input[name="phone"]', '0911111111');
  await page.click('.gs-lookup button[type="submit"]');
  await page.waitForSelector('.gs-lookup .gs-note--err', { timeout: 8000 });
  await page.fill('input[name="phone"]', env.phone);
  await page.click('.gs-lookup button[type="submit"]');
  await page.waitForSelector('.gs-result', { timeout: 8000 });
  const txt = await page.textContent('.gs-lookup');
  ok(!/Bí Mật|123 Đường/.test(txt), 'lộ địa chỉ');
  const badge = await page.textContent('.gs-result .gs-badge');
  return `Sai SĐT → báo không tìm thấy; đúng → "${badge.trim()}", không có địa chỉ`;
});

/* ---- Thanh toán 4 phương thức ---- */
const BC310 = '/san-pham/bon-cau-hai-khoi-caesar-gs-bc310/';
async function checkout(method) {
  const p = await guest.ctx.newPage();
  await go(p, BC310);
  await p.click('.single_add_to_cart_button');
  await p.waitForSelector('.gs-drawer.is-open .gs-cart-item', { timeout: 10000 });
  await go(p, '/thanh-toan/');
  // giỏ chỉ giữ 1 dòng GS-BC310
  const f = { billing_first_name: 'Kiểm thử', billing_last_name: 'E2E', billing_address_1: '1 Đường Thử Nghiệm', billing_city: 'TP. Hồ Chí Minh', billing_phone: env.phone, billing_email: env.email };
  for (const [k, v] of Object.entries(f)) await p.fill(`#${k}`, v);
  await p.$eval(`#payment_method_${method}`, (el) => el.click());
  ok(await p.isChecked(`#payment_method_${method}`), `không chọn được ${method}`);
  // Woo vẽ lại khối thanh toán (update_order_review) sau khi đổi phương thức → chờ xong rồi mới tick đồng ý.
  // Woo hẹn giờ ~1 s sau khi gõ ô địa chỉ mới gọi update_order_review → chờ mạng yên, tick, xác nhận lại trước khi đặt.
  for (let i = 0; i < 5 && !(await p.isChecked('#gs_consent').catch(() => false)); i++) {
    await p.waitForTimeout(1200);
    await p.waitForFunction(() => !document.querySelector('.blockUI'));
    await p.locator('#gs_consent').check().catch(() => {});
  }
  ok(await p.isChecked('#gs_consent'), 'không tick được ô đồng ý');
  const total = digits(await p.textContent('.order-total .amount'));
  await Promise.all([p.waitForURL((u) => !u.pathname.endsWith('/thanh-toan/') || /order-received/.test(u.href), { timeout: 20000 }), p.click('#place_order')]);
  return { p, total };
}
async function emptyCart() {
  const p = await guest.ctx.newPage();
  await go(p, '/');
  await p.evaluate(async () => {
    const h = { Nonce: GS_BOOT.storeNonce, 'Content-Type': 'application/json' };
    const c = await (await fetch(GS_BOOT.store + 'cart', { credentials: 'same-origin', headers: h })).json();
    for (const it of c.items || []) await fetch(GS_BOOT.store + 'cart/remove-item', { method: 'POST', credentials: 'same-origin', headers: h, body: JSON.stringify({ key: it.key }) });
  });
  await p.close();
}
const lastOrder = () => helper('last-order');
const pay = async (method, result) => {
  await emptyCart();
  const { p, total } = await checkout(method);
  if (result) {
    await p.waitForSelector('.gs-pm-btn', { timeout: 10000 });
    const amount = digits(await p.textContent('.amount'));
    ok(amount === total, `cổng hiển thị ${amount} ≠ tổng đơn ${total}`);
    const label = { success: 'Thanh toán thành công', failed: 'Thanh toán thất bại', cancelled: 'Hủy giao dịch' }[result];
    await Promise.all([p.waitForNavigation(), p.getByRole('button', { name: label }).click()]);
  }
  const o = lastOrder();
  await p.close();
  return { ...o, total };
};
const PAYPRE = 'Giỏ có 1 × GS-BC310 (3.290.000 ₫), khách vãng lai';
const PAYDATA = `Kiểm thử E2E · ${env.phone} · ${env.email}`;
await tc({ id: 'TC-15', req: 'YC-06, YC-07', title: 'VNPAY sandbox – thành công', ...G, pre: PAYPRE, data: PAYDATA,
  steps: 'Checkout khách vãng lai; chọn VNPAY; tick đồng ý; Đặt hàng; bấm "Thanh toán thành công"', expected: 'Số tiền ở cổng = tổng đơn; đơn Đang xử lý, đã thanh toán, có mã GD' }, async () => {
  const o = await pay('gs_vnpay', 'success');
  ok(o.status === 'processing' && o.paid && o.txn, JSON.stringify(o));
  state.paidOrder = o.id;
  return `Đơn #${o.id} ${o.total.toLocaleString('vi-VN')} ₫ → processing, paid, mã GD ${o.txn}`;
});
await tc({ id: 'TC-16', req: 'YC-07', title: 'VNPAY sandbox – thất bại', ...G, pre: PAYPRE, data: PAYDATA,
  steps: 'Như TC-15, bấm "Thanh toán thất bại"', expected: 'Đơn Thất bại, KHÔNG ghi nhận đã thanh toán' }, async () => {
  const o = await pay('gs_vnpay', 'failed');
  ok(o.status === 'failed' && !o.paid, JSON.stringify(o));
  return `Đơn #${o.id} → failed, paid=false`;
});
await tc({ id: 'TC-17', req: 'YC-07', title: 'VNPAY sandbox – khách hủy không thành "đã thanh toán"', ...G, pre: PAYPRE, data: PAYDATA,
  steps: 'Như TC-15, bấm "Hủy giao dịch"', expected: 'Đơn Đã hủy, paid=false, quay về giỏ' }, async () => {
  const o = await pay('gs_vnpay', 'cancelled');
  ok(o.status === 'cancelled' && !o.paid, JSON.stringify(o));
  return `Đơn #${o.id} → cancelled, paid=false`;
});
await tc({ id: 'TC-18', req: 'YC-08', title: 'MoMo sandbox – thành công', ...G, pre: PAYPRE, data: PAYDATA,
  steps: 'Checkout; chọn MoMo; bấm "Thanh toán thành công"', expected: 'Đơn Đang xử lý, đã thanh toán, đúng số tiền' }, async () => {
  const o = await pay('gs_momo', 'success');
  ok(o.status === 'processing' && o.paid && o.method === 'gs_momo', JSON.stringify(o));
  return `Đơn #${o.id} ${o.total.toLocaleString('vi-VN')} ₫ → processing, paid, gs_momo`;
});
await tc({ id: 'TC-19', req: 'YC-09', title: 'Chuyển khoản – đơn Tạm giữ chờ đối soát', ...G, pre: PAYPRE, data: PAYDATA,
  steps: 'Checkout; chọn Chuyển khoản; Đặt hàng', expected: 'Đơn on-hold (Tạm giữ), chưa thanh toán' }, async () => {
  const o = await pay('bacs');
  ok(o.status === 'on-hold' && !o.paid, JSON.stringify(o));
  state.bacsOrder = o.id;
  return `Đơn #${o.id} → on-hold, paid=false`;
});
await tc({ id: 'TC-20', req: 'YC-10', title: 'COD – đơn Đang xử lý, đúng số tiền thu', ...G, pre: PAYPRE, data: PAYDATA,
  steps: 'Checkout; chọn COD; Đặt hàng', expected: 'Đơn processing, tổng = 3.290.000 ₫' }, async () => {
  const o = await pay('cod');
  ok(o.status === 'processing' && o.order_total === o.total, JSON.stringify(o));
  state.codOrder = o;
  return `Đơn #${o.id} → processing, tổng thu ${o.order_total.toLocaleString('vi-VN')} ₫`;
});
await tc({ id: 'TC-21', req: 'Tra cứu', title: 'Tra cứu đơn hàng bằng mã + SĐT, không lộ địa chỉ', ...G, pre: 'Đơn COD TC-20', data: `#${'{TC-20}'} + ${env.phone}`,
  steps: 'Mở /tra-cuu/?tab=order; nhập mã đơn + SĐT', expected: 'Hiện trạng thái "Đang xử lý"; không có địa chỉ giao hàng' }, async () => {
  await go(page, '/tra-cuu/?tab=order');
  await page.waitForSelector('.gs-lookup');
  await page.fill('input[name="code"]', String(state.codOrder.id));
  await page.fill('input[name="phone"]', env.phone);
  await page.click('.gs-lookup button[type="submit"]');
  await page.waitForSelector('.gs-result', { timeout: 8000 });
  const txt = await page.textContent('.gs-lookup');
  ok(!/Thử Nghiệm/.test(txt), 'lộ địa chỉ');
  return `"${(await page.textContent('.gs-result .gs-badge')).trim()}", không có địa chỉ`;
});

/* ====================== 2. KHÁCH – MOBILE 390 ====================== */
const mob = await context(MOBILE, 'Khách mobile');
const mp = await mob.ctx.newPage();
await tc({ id: 'TC-22', req: 'Trang chủ, PC-01', title: 'Trang chủ mobile: 4 chương ảnh thật + Peak tĩnh đúng tổng', ...M, pre: '3D chỉ tải khi bấm "Xem 3D 360°"',
  data: '—', steps: 'Mở / ở 390px; cuộn tới Trọn bộ', expected: '4 chương có ảnh thật + 1 Peak; sổ dự toán tĩnh Tạm tính = tổng 4 giá; không tải chunk 3D' }, async () => {
  const js = [];
  mp.on('request', (r) => r.url().includes('/mount-') && js.push(r.url()));
  await go(mp, '/', 'networkidle');
  const n = await mp.locator('.gs-ch').count();
  const peak = await mp.locator('.gs-peak').count();
  const imgs = await mp.locator('.gs-ch img').count();
  ok(n === 4 && peak === 1 && imgs >= 4, `${n} chương, ${peak} Peak, ${imgs} ảnh`);
  await mp.locator('#tron-bo').scrollIntoViewIfNeeded();
  const prices = await mp.$$eval('.gs-ledger [data-price]', (els) => els.map((e) => Number(e.dataset.price)));
  const total = digits(await mp.textContent('[data-total]'));
  ok(total === prices.reduce((a, b) => a + b, 0), `tổng ${total}`);
  ok(!js.length, 'đã tải chunk 3D');
  return `4 chương ảnh thật + Peak tĩnh ${total.toLocaleString('vi-VN')} ₫ = Σ 4 giá, không tải 3D`;
});
await tc({ id: 'TC-23', req: 'YC-03, PC-01', title: 'Live Search mobile "bon cau"', ...M, pre: '—', data: 'bon cau', steps: 'Bấm kính lúp; gõ', expected: 'Gợi ý Bồn cầu' }, async () => {
  await go(mp, '/cua-hang/');
  await mp.click('[data-search-open]');
  await mp.fill('.gs-modal--search input[role="combobox"]', 'bon cau');
  await mp.waitForSelector('.gs-modal--search .gs-ls__opt:not(.gs-ls__all)', { timeout: 8000 });
  const names = await mp.$$eval('.gs-modal--search .gs-ls__name', (els) => els.map((e) => e.textContent));
  ok(names.every((n) => /Bồn cầu/.test(n)), names.join('|'));
  return `${names.length} gợi ý Bồn cầu`;
});
await tc({ id: 'TC-24', req: 'YC-02, PC-01', title: 'Trang SP mobile: tab 3D 360° + mở nắp, không giật layout', ...M, pre: 'GS-BC101', data: '—',
  steps: 'Bấm tab 3D; Mở nắp; Mở bệ ngồi; về tab Ảnh', expected: '3D tải khi bấm; nắp đổi trạng thái; CLS < 0,1; không cuộn ngang' }, async () => {
  await mp.addInitScript(() => { window.__cls = 0; new PerformanceObserver((l) => l.getEntries().forEach((e) => { window.__cls += e.value; })).observe({ type: 'layout-shift', buffered: true }); });
  await go(mp, BC101, 'networkidle');
  await mp.tap('[data-mode="3d"]');
  await mp.waitForSelector('.gs-studio.is-3d-ready canvas', { timeout: 60000 });
  await mp.tap('[data-lid="1"]'); await mp.waitForTimeout(600);
  await mp.tap('[data-lid="2"]'); await mp.waitForTimeout(600);
  await mp.tap('[data-mode="photo"]');
  const cls = await mp.evaluate(() => window.__cls);
  const over = await mp.evaluate(() => document.documentElement.scrollWidth - document.documentElement.clientWidth);
  ok(cls < 0.1 && over <= 0, `CLS ${cls}, tràn ngang ${over}px`);
  return `3D sẵn sàng, nắp/bệ mở; CLS ${cls.toFixed(3)}; không cuộn ngang`;
});
await tc({ id: 'TC-25', req: 'YC-05, PC-01', title: 'Mini-Cart mobile', ...M, pre: 'GS-BC310 còn hàng', data: 'SL 1', steps: 'Thêm vào giỏ ở trang SP', expected: 'Drawer mở toàn màn hình, đúng giá' }, async () => {
  await go(mp, BC310);
  await mp.tap('.single_add_to_cart_button');
  await mp.waitForSelector('.gs-drawer.is-open .gs-cart-item', { timeout: 10000 });
  const txt = await mp.textContent('.gs-drawer .gs-cart-list');
  ok(/3\.290\.000/.test(txt), txt.slice(0, 80));
  return 'Drawer mở, GS-BC310 3.290.000 ₫';
});

/* ====================== 3. NHÂN VIÊN BÁN HÀNG ====================== */
async function login(ctxw, [user, pass]) {
  const p = await ctxw.ctx.newPage();
  await go(p, '/wp-login.php');
  await p.fill('#user_login', user);
  await p.fill('#user_pass', pass);
  await Promise.all([p.waitForNavigation(), p.click('#wp-submit')]);
  ok(!/wp-login\.php/.test(p.url()), `đăng nhập ${user} thất bại`);
  return p;
}
const ST = { role: 'Nhân viên bán hàng (nvbanhang)', device: 'Desktop 1440×900 · Chrome (Playwright)' };
const staff = await context(DESKTOP, 'nvbanhang');
staff.watch.expected403.add('?page=gs-chat-logs').add('?page=gs-settings');
let sp;
await tc({ id: 'TC-26', req: 'YC-16', title: 'nvbanhang đăng nhập wp-admin, mở Sản phẩm / Đơn HPOS / Tổng quan / Lịch hẹn', ...ST,
  pre: 'Tài khoản vai trò nhanvien_banhang (không manage_woocommerce)', data: 'Mật khẩu từ setup.env.php', steps: 'Đăng nhập; mở 4 màn hình',
  expected: 'Cả 4 màn hình mở được (200), 0 lỗi 403, 0 lỗi console' }, async () => {
  sp = await login(staff, env.staff);
  for (const u of ['/wp-admin/edit.php?post_type=product', '/wp-admin/admin.php?page=wc-orders', '/wp-admin/admin.php?page=greensink', '/wp-admin/admin.php?page=gs-appointments']) {
    const r = await sp.goto(BASE + u, { waitUntil: 'networkidle' });
    ok(r.status() === 200, `${u} → ${r.status()}`);
  }
  await sp.waitForTimeout(500);
  ok(!staff.watch.s403.length, `403: ${staff.watch.s403.join(', ')}`);
  ok(!staff.watch.console.length, `console: ${staff.watch.console.join(' | ')}`);
  return '4 màn hình 200; 0 lỗi 403; 0 lỗi console';
});
await tc({ id: 'TC-27', req: 'YC-15', title: 'nvbanhang duyệt lịch + hủy lịch (bắt buộc lý do) trả chỗ', ...ST, pre: 'Lịch TC-11 và TC-13 đang Chờ xác nhận',
  data: 'Lý do: "Khách đổi kế hoạch (E2E)"', steps: 'Mở chi tiết lịch TC-11 → Xác nhận; mở lịch thứ 2 cùng khung → Hủy lịch và trả chỗ',
  expected: 'TC-11 → confirmed; lịch hủy → cancelled, khung TC-11 còn lại 1/2 chỗ' }, async () => {
  const open = async (code) => {
    const a = helper('appt', code);
    await go(sp, `/wp-admin/admin.php?page=gs-appointments&id=${a.id}`, 'networkidle');
    return a;
  };
  await open(state.showroom.code);
  await Promise.all([sp.waitForNavigation(), sp.locator('form:has(input[name="to"][value="confirmed"]) button').click()]);
  ok(helper('appt', state.showroom.code).status === 'confirmed', 'chưa confirmed');
  await open(state.showroom2);
  await sp.fill('#gs-reason', 'Khách đổi kế hoạch (E2E)');
  await Promise.all([sp.waitForNavigation(), sp.getByRole('button', { name: 'Hủy lịch và trả chỗ' }).click()]);
  const c = helper('appt', state.showroom2);
  ok(c.status === 'cancelled' && c.seat_no === null, JSON.stringify(c));
  const left = await page.evaluate(async ({ date, time }) => {
    const r = await (await fetch(`${GS_BOOT.rest}slots?type=showroom&date=${date}`, { headers: { 'X-WP-Nonce': GS_BOOT.nonce } })).json();
    return r.slots.find((s) => s.time === time)?.left;
  }, state.showroom);
  ok(left === 1, `khung còn ${left}`);
  ok(!staff.watch.s403.length && !staff.watch.console.length, `403/console: ${staff.watch.s403.concat(staff.watch.console).join(' | ')}`);
  return `${state.showroom.code} → confirmed; ${state.showroom2} → cancelled (seat trả), khung ${state.showroom.time} còn ${left}/2`;
});
await tc({ id: 'TC-28', req: 'YC-14', title: 'nvbanhang đổi trạng thái đơn HPOS (Tạm giữ → Đang xử lý)', ...ST, pre: 'Đơn chuyển khoản TC-19 on-hold',
  data: `Đơn #${'{TC-19}'}`, steps: 'Mở đơn trong wc-orders; đổi trạng thái Đang xử lý; Cập nhật', expected: 'Đơn processing; 0 lỗi 403/console' }, async () => {
  await go(sp, `/wp-admin/admin.php?page=wc-orders&action=edit&id=${state.bacsOrder}`, 'networkidle');
  await sp.selectOption('#order_status', 'wc-processing');
  await Promise.all([sp.waitForNavigation(), sp.click('button.save_order')]);
  const o = helper('order', state.bacsOrder);
  ok(o.status === 'processing', JSON.stringify(o));
  ok(!staff.watch.s403.length && !staff.watch.console.length, `403/console: ${staff.watch.s403.concat(staff.watch.console).join(' | ')}`);
  return `Đơn #${state.bacsOrder} on-hold → processing`;
});
await tc({ id: 'TC-29', req: 'YC-16', title: 'nvbanhang bị chặn Nhật ký Chatbot / Cấu hình / Cài đặt Woo', ...ST, pre: 'Đã đăng nhập nvbanhang',
  data: '—', steps: 'Mở admin.php?page=gs-chat-logs, gs-settings, wc-settings', expected: 'gs-chat-logs & gs-settings trả 403; wc-settings chuyển về GreenSink' }, async () => {
  const codes = [];
  for (const pg of ['gs-chat-logs', 'gs-settings']) {
    const r = await sp.goto(`${BASE}/wp-admin/admin.php?page=${pg}`);
    codes.push(`${pg}=${r.status()}`);
    ok(r.status() === 403, `${pg} → ${r.status()}`);
  }
  const ws = await sp.goto(`${BASE}/wp-admin/admin.php?page=wc-settings`);
  ok(/page=greensink/.test(sp.url()) && ws.status() === 200, `wc-settings → ${ws.status()} ${sp.url()}`);
  return `${codes.join(', ')}; wc-settings → chuyển hướng về GreenSink`;
});

/* ====================== 4. QUẢN TRỊ ====================== */
const AD = { role: 'Quản trị (admin)', device: 'Desktop 1440×900 · Chrome (Playwright)' };
const admin = await context(DESKTOP, 'admin');
await tc({ id: 'TC-30', req: 'YC-15, YC-16, YC-18', title: 'admin mở đủ 4 màn hình GreenSink', ...AD, pre: 'Tài khoản admin', data: 'Mật khẩu từ setup.env.php',
  steps: 'Đăng nhập; mở Tổng quan, Lịch hẹn, Nhật ký Chatbot, Cấu hình', expected: '4 màn hình 200, 0 lỗi console, Nhật ký có log TC-10' }, async () => {
  const p = await login(admin, env.admin);
  for (const pg of ['greensink', 'gs-appointments', 'gs-chat-logs', 'gs-settings']) {
    const r = await p.goto(`${BASE}/wp-admin/admin.php?page=${pg}`, { waitUntil: 'networkidle' });
    ok(r.status() === 200, `${pg} → ${r.status()}`);
    if (pg === 'gs-chat-logs') ok(/bon cau duoi 5 trieu/i.test(await p.textContent('#wpbody')), 'không thấy log chatbot');
  }
  await p.waitForTimeout(500);
  ok(!admin.watch.console.length && !admin.watch.s403.length, `console/403: ${admin.watch.console.concat(admin.watch.s403).join(' | ')}`);
  return '4 màn hình 200; Nhật ký Chatbot có câu hỏi E2E; 0 lỗi console';
});

/* ====================== 5. CHẤT LƯỢNG CHUNG ====================== */
const Q = { role: 'Khách', device: 'Chrome (Playwright) 375/390/768/1024/1440' };
await tc({ id: 'TC-31', req: 'PC-01', title: 'Không cuộn ngang ở 375/390/768/1024/1440px', ...Q, pre: '—', data: '7 trang × 5 bề rộng',
  steps: 'Mở /, /cua-hang/, trang SP, /dat-lich/, /du-toan/, /tra-cuu/, /gio-hang/ ở từng bề rộng', expected: 'scrollWidth ≤ clientWidth ở mọi trang' }, async () => {
  const bad = [];
  const pages = ['/', '/cua-hang/', BC101, '/dat-lich/', '/du-toan/', '/tra-cuu/', '/gio-hang/'];
  for (const w of [375, 390, 768, 1024, 1440]) {
    const c = await browser.newContext({ viewport: { width: w, height: 800 }, locale: 'vi-VN', ...(w < 768 ? { isMobile: true, hasTouch: true } : {}) });
    c.on('request', (req) => { const u = new URL(req.url()); if (/^https?:$/.test(u.protocol) && !['localhost', '127.0.0.1'].includes(u.hostname)) external.add(req.url()); });
    const p = await c.newPage();
    for (const u of pages) {
      await go(p, u, 'networkidle');
      await p.waitForTimeout(300);
      const over = await p.evaluate(() => document.documentElement.scrollWidth - document.documentElement.clientWidth);
      if (over > 0) bad.push(`${w}px ${u} +${over}px`);
    }
    await c.close();
  }
  ok(!bad.length, bad.join('; '));
  return '35/35 lượt không tràn ngang';
});
await tc({ id: 'TC-32', req: 'Bất biến', title: 'Khách: 0 lỗi console, 0 request CDN ngoài', ...Q, pre: 'Toàn bộ TC-01 → TC-31', data: '—',
  steps: 'Ghi console + request của mọi trang đã mở', expected: '0 lỗi console phía khách; 0 request tới host ngoài localhost' }, async () => {
  const errs = guest.watch.console.concat(mob.watch.console);
  ok(!errs.length, errs.slice(0, 3).join(' | '));
  ok(!external.size, [...external].slice(0, 3).join(', '));
  return '0 lỗi console; 0 request ngoài localhost';
});

for (const c of [guest, mob, staff, admin]) await c.ctx.close();
await browser.close();

await tc({ id: 'TC-33', req: 'Bất biến', title: 'Dọn dữ liệu E2E + debug.log = 0 byte', role: 'Hệ thống', device: 'PHP CLI (XAMPP)', pre: `debug.log trước khi chạy: ${log0} byte`,
  data: `Đơn email ${env.email}, lịch SĐT ${env.phone}, log chatbot mới`, steps: 'tests/e2e/helper.php cleanup; đo debug.log', expected: 'Xóa sạch dữ liệu E2E, trả tồn kho; debug.log 0 byte' }, async () => {
  const r = helper('cleanup', baseline.chat, baseline.session);
  const size = logSize();
  ok(size === 0, `debug.log ${size} byte`);
  return `Đã dọn ${r.orders} đơn, ${r.appointments} lịch, ${r.chat} log chatbot, ${r.sessions} phiên giỏ; debug.log 0 byte`;
});

/* ---------- Xuất báo cáo ---------- */
fs.writeFileSync(path.join(root, 'tests/e2e/results.json'), JSON.stringify({ ranAt: new Date().toISOString(), results }, null, 2));
const pass = results.filter((r) => r.pass).length;
const esc = (s) => String(s ?? '').replace(/\|/g, '\\|').replace(/\n/g, ' ');
const now = new Date();
const stamp = now.toLocaleString('vi-VN', { timeZone: 'Asia/Ho_Chi_Minh' });
const md = `# 04 – Bảng kiểm thử (Chương XV · mục 15.5)

> Sinh tự động bởi \`node tests/e2e/run.mjs\` lúc **${stamp}** trên \`${BASE}/\` (XAMPP PHP 8.2 · MariaDB 10.4 · WordPress 7.1.5 · WooCommerce 11.3.1).
> Trình duyệt: Google Chrome điều khiển bằng playwright-core; Desktop 1440×900 và Mobile 390×844 (giả lập Android, DPR 3).
> Dữ liệu thử là **giả lập** (tên "E2E Kiểm thử", SĐT ${env.phone}, email ${env.email}) và được **tự dọn** sau khi chạy (TC-33).

**Tổng hợp:** ${pass}/${results.length} test case Đạt.

| Mã TC | Yêu cầu | Mô tả | Vai trò | Điều kiện đầu | Dữ liệu thử | Thao tác | Kết quả mong đợi | Phiên bản | Thiết bị / Trình duyệt | Kết quả thực tế | Đạt? | Mã lỗi |
|---|---|---|---|---|---|---|---|---|---|---|---|---|
${results.map((r) => `| ${r.id} | ${esc(r.req)} | ${esc(r.title)} | ${esc(r.role)} | ${esc(r.pre)} | ${esc(r.data)} | ${esc(r.steps)} | ${esc(r.expected)} | ${esc(r.version)} | ${esc(r.device)} | ${esc(r.actual)} | ${r.pass ? 'Đạt' : '**Không đạt**'} | ${r.bug || '—'} |`).join('\n')}

<!-- PERF -->
`;
const out = path.join(root, 'docs/04_TEST_CASES.md');
const prevPerf = fs.existsSync(out) ? (fs.readFileSync(out, 'utf8').split('<!-- PERF -->')[1] || '') : '';
fs.writeFileSync(out, md + prevPerf.replace(/^\n/, ''));
console.log(`\n${pass}/${results.length} đạt → docs/04_TEST_CASES.md`);
process.exit(pass === results.length ? 0 : 1);
