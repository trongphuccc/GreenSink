// Ảnh minh chứng Chương XV (§15.4) → docs/screenshots_15_4/. Chạy SAU scripts/seed-demo.php: node scripts/shoot-15-4.mjs
// Desktop 1440px (DPR 1), mobile 390px (DPR 2). Admin đăng nhập bằng cookie sinh qua PHP (không gõ mật khẩu);
// xong thì hủy phiên đó, dọn giỏ thử và log chatbot phát sinh để CSDL giữ đúng bộ dữ liệu mẫu sạch.
import { createRequire } from 'node:module';
import { fileURLToPath } from 'node:url';
import { execFileSync } from 'node:child_process';
import { mkdirSync } from 'node:fs';
import path from 'node:path';
const root = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '..');
const { chromium } = createRequire(path.join(root, 'frontend/package.json'))('playwright-core');
const out = path.join(root, 'docs/screenshots_15_4');
mkdirSync(out, { recursive: true });
const BASE = 'http://localhost/greensink/';
const PRODUCT = `${BASE}san-pham/bon-cau-mot-khoi-toto-gs-bc101/`;
const shot = (name) => path.join(out, name);
const php = (code) => execFileSync('C:\\xampp\\php\\php.exe', ['-r', `$_SERVER['HTTP_HOST']='localhost';$_SERVER['REQUEST_URI']='/greensink/';require 'C:/xampp/htdocs/greensink/wp-load.php';${code}`], { encoding: 'utf8' });

const browser = await chromium.launch({ channel: 'chrome', args: ['--enable-unsafe-swiftshader', '--ignore-gpu-blocklist'] });
const errors = [];
const external = new Set();
const watch = (page, tag) => {
  page.on('console', (m) => m.type() === 'error' && errors.push(`[${tag}] ${m.text()}`));
  page.on('pageerror', (e) => errors.push(`[${tag}] ${e}`));
  page.on('request', (r) => { const u = new URL(r.url()); if (!['localhost', '127.0.0.1'].includes(u.hostname) && u.protocol.startsWith('http')) external.add(r.url()); });
};
const settle = (p, ms = 700) => p.waitForTimeout(ms);
// Ảnh toàn trang nhưng dừng trước footer (footer đã có riêng ở ảnh 01b/08).
const aboveFooter = async (p) => ({ x: 0, y: 0, width: p.viewportSize().width, height: Math.ceil(await p.locator('.gs-footer').evaluate((el) => el.getBoundingClientRect().top + scrollY)) });

const ctx = await browser.newContext({ viewport: { width: 1440, height: 900 } });
const page = await ctx.newPage();
watch(page, 'desktop');

// 01a – Trang chủ: màn hình đầu (hero).
await page.goto(BASE, { waitUntil: 'networkidle' });
await settle(page, 1500);
await page.screenshot({ path: shot('01a-trang-chu-hero.png') });
// 01b = khối "Trọn bộ" (cuộn tới 80% đoạn ghim để 4 thẻ ảnh thật + tạm tính chạy xong) + khối Showroom; ghép dọc ở cuối.
const peak = await page.evaluate(() => { const e = document.querySelector('#tron-bo'); return e.getBoundingClientRect().top + scrollY + (e.offsetHeight - innerHeight) * 0.8; });
await page.evaluate(async (t) => { for (let y = scrollY; y < t; y += 200) { scrollTo(0, y); await new Promise((r) => setTimeout(r, 80)); } scrollTo(0, t); }, peak);
await settle(page, 2500);
await page.screenshot({ path: shot('_01b1.png') });
await page.locator('#showroom').scrollIntoViewIfNeeded();
await settle(page, 1200);
// Khối cao hơn khung nhìn → ảnh chụp ghép: ẩn tạm header/nút chat cố định để không bị in đè giữa ảnh.
const fixedOff = await page.addStyleTag({ content: '.gs-header, [data-chat-open] { visibility: hidden !important; }' });
await page.locator('#showroom').screenshot({ path: shot('_01b2.png') });
await fixedOff.evaluate((el) => el.remove());

// 02 – Danh mục + bộ lọc AJAX ("Chỉ hiện hàng còn").
await page.goto(`${BASE}danh-muc/bon-cau/`, { waitUntil: 'networkidle' });
await page.getByLabel('Chỉ hiện hàng còn').check();
await page.waitForResponse((r) => r.url().includes('wp-json') && r.ok()).catch(() => {});
await page.waitForFunction(() => !document.querySelector('.gs-flt__status')?.textContent?.includes('Đang lọc'));
await settle(page, 900);
await page.screenshot({ path: shot('02-danh-muc-bo-loc.png'), fullPage: true, clip: await aboveFooter(page) });

// 03a/03b – Chi tiết SP: tab Ảnh thật; tab 3D 360° mở nắp + khung kích thước mm.
await page.goto(PRODUCT, { waitUntil: 'networkidle' });
await settle(page);
await page.screenshot({ path: shot('03a-chi-tiet-anh-that.png') });
await page.click('[data-mode="3d"]');
await page.waitForSelector('.gs-studio.is-3d-ready', { timeout: 30000 });
await page.click('[data-lid="1"]');
await page.click('[data-dims]');
await page.evaluate(() => scrollTo(0, 0));
await settle(page, 1200);
await page.screenshot({ path: shot('03b-chi-tiet-3d-mo-nap.png') });

// 04 – Thêm vào giỏ → Mini-Cart Drawer (thêm 1 lavabo trước để giỏ có 2 dòng).
await page.goto(`${BASE}san-pham/lavabo-dat-ban-toto-gs-lv110/`, { waitUntil: 'networkidle' });
await page.evaluate(() => document.querySelector('.single_add_to_cart_button').click());
await page.waitForSelector('.gs-drawer[data-state="open"] .gs-cart-item', { timeout: 15000 });
await page.keyboard.press('Escape');
await page.goto(PRODUCT, { waitUntil: 'networkidle' });
await page.evaluate(() => { scrollTo(0, 0); document.querySelector('.single_add_to_cart_button').click(); });
await page.waitForFunction(() => document.querySelectorAll('.gs-drawer[data-state="open"] .gs-cart-item').length >= 2, null, { timeout: 15000 });
await settle(page);
await page.screenshot({ path: shot('04-gio-hang-minicart.png') });
await page.keyboard.press('Escape');

// 05 – Thanh toán: 4 phương thức + ô đồng ý xử lý DLCN (toàn trang).
await page.goto(`${BASE}thanh-toan/`, { waitUntil: 'networkidle' });
await settle(page, 1200);
await page.screenshot({ path: shot('05-thanh-toan-4-cong.png'), fullPage: true, clip: await aboveFooter(page) });

// 06 – Đặt lịch: chọn hôm nay (lưới khung giờ còn 2/1 chỗ) + Chatbot trả thẻ sản phẩm.
await page.goto(`${BASE}dat-lich/?type=showroom`, { waitUntil: 'networkidle' });
await page.locator('.gs-day:not([disabled])').first().click();
await page.waitForSelector('.gs-slotgrid');
await page.locator('.gs-slotgrid').evaluate((el) => el.scrollIntoView({ block: 'center' }));
const chatMax = Number(php("global $wpdb;echo (int)$wpdb->get_var('SELECT MAX(id) FROM '.$wpdb->prefix.'gs_chat_logs');"));
await page.click('[data-chat-open]');
await page.fill('#gs-chat-in', 'Bồn cầu dưới 10 triệu còn hàng');
await page.press('#gs-chat-in', 'Enter');
await page.waitForResponse((r) => r.url().includes('/chat') && r.ok(), { timeout: 15000 });
await settle(page, 1500);
await page.screenshot({ path: shot('06-dat-lich-chatbot.png') });

// Dọn giỏ thử.
await page.evaluate(async () => {
  const res = await fetch('/greensink/wp-json/wc/store/v1/cart');
  const nonce = res.headers.get('Nonce');
  for (const it of (await res.json()).items) await fetch(`/greensink/wp-json/wc/store/v1/cart/remove-item?key=${it.key}`, { method: 'POST', headers: { Nonce: nonce } });
});

// 07 – Quản trị: GreenSink › Tổng quan + Lịch hẹn (2 ảnh, ghép ngang bằng Python sau).
const ck = JSON.parse(php("$e=time()+3600;echo json_encode([AUTH_COOKIE=>wp_generate_auth_cookie(1,$e,'auth'),LOGGED_IN_COOKIE=>wp_generate_auth_cookie(1,$e,'logged_in')]);"));
const admin = await browser.newContext({ viewport: { width: 1440, height: 1000 } });
await admin.addCookies(Object.entries(ck).map(([name, value]) => ({ name, value, domain: 'localhost', path: '/' })));
const ap = await admin.newPage();
// Nhắc cập nhật lõi WordPress không thuộc nội dung minh chứng.
const hideNag = () => ap.addStyleTag({ content: '.update-nag, #footer-upgrade { display: none !important; }' });
watch(ap, 'admin');
await ap.goto(`${BASE}wp-admin/admin.php?page=greensink`, { waitUntil: 'networkidle' });
await hideNag();
await settle(ap, 1000);
await ap.screenshot({ path: shot('_07a.png'), fullPage: true });
await ap.goto(`${BASE}wp-admin/admin.php?page=gs-appointments`, { waitUntil: 'networkidle' });
await hideNag();
await settle(ap);
await ap.screenshot({ path: shot('_07b.png'), fullPage: true });
await admin.close();
const tokens = [...new Set(Object.values(ck).map((v) => decodeURIComponent(v).split('|')[2]))];
php(`$s=WP_Session_Tokens::get_instance(1);foreach(${JSON.stringify(tokens)} as $t){$s->destroy($t);}`);

// 08 – Mobile 390px: hero + footer 2 cột; đo cuộn ngang trên 5 trang.
const mob = await browser.newPage({ viewport: { width: 390, height: 844 }, deviceScaleFactor: 2, isMobile: true, hasTouch: true });
watch(mob, 'mobile');
const overflow = {};
for (const [k, u] of Object.entries({ home: BASE, shop: `${BASE}cua-hang/`, product: PRODUCT, booking: `${BASE}dat-lich/`, checkout: `${BASE}gio-hang/` })) {
  await mob.goto(u, { waitUntil: 'networkidle' });
  overflow[k] = await mob.evaluate(() => document.documentElement.scrollWidth - innerWidth);
}
await mob.goto(BASE, { waitUntil: 'networkidle' });
await settle(mob, 1200);
// Đợt 7: 2 khung đầu chụp cao bằng footer (đổi chiều cao viewport) để ảnh ghép 3 cột đều nhau, giữ header dính + nút chat đúng chỗ.
const fh = await mob.evaluate(() => Math.ceil(document.querySelector('.gs-footer').getBoundingClientRect().height));
const imgsReady = () => mob.waitForFunction(() => [...document.images].filter((i) => i.getBoundingClientRect().top < innerHeight).every((i) => i.complete && i.naturalWidth > 0), null, { timeout: 15000 }).catch(() => {});
await mob.setViewportSize({ width: 390, height: fh });
await mob.goto(BASE, { waitUntil: 'networkidle' });
await settle(mob, 1200);
await imgsReady();
await mob.screenshot({ path: shot('_08a.png') });
await mob.goto(`${BASE}danh-muc/lavabo/`, { waitUntil: 'networkidle' });
await mob.evaluate(() => { document.querySelector('ul.products')?.scrollIntoView(); scrollBy(0, -88); });
await settle(mob);
await imgsReady();
await mob.screenshot({ path: shot('_08b.png') });
await mob.setViewportSize({ width: 390, height: 844 });
await mob.locator('.gs-footer').screenshot({ path: shot('_08c.png') });
await browser.close();

// Log chatbot sinh ra khi chụp ảnh 06 → xóa, giữ nguyên bộ log mẫu.
php(`global $wpdb;$wpdb->query($wpdb->prepare('DELETE FROM '.$wpdb->prefix.'gs_chat_logs WHERE id > %d', ${chatMax}));`);

// Ghép: 07 = Tổng quan trên Lịch hẹn; 08 = 3 màn hình 390px cạnh nhau (hero, danh mục, footer 2 cột). Cần Pillow.
execFileSync('python', ['-I', '-c', `
import sys, pathlib
from PIL import Image
d = pathlib.Path(sys.argv[1])
def join(names, out, vertical):
    ims = [Image.open(d / n).convert('RGB') for n in names]
    gap = 24 if vertical else 40
    W = max(i.width for i in ims) if vertical else sum(i.width for i in ims) + gap * (len(ims) - 1)
    H = sum(i.height for i in ims) + gap * (len(ims) - 1) if vertical else max(i.height for i in ims)
    c = Image.new('RGB', (W, H), (236, 239, 237))
    o = 0
    for i in ims:
        c.paste(i, (0, o) if vertical else (o, 0))
        o += (i.height if vertical else i.width) + gap
    c.save(d / out, optimize=True)
    for n in names: (d / n).unlink()
join(['_01b1.png', '_01b2.png'], '01b-trang-chu-tron-bo-showroom.png', True)
join(['_07a.png', '_07b.png'], '07-quan-tri-tong-quan-lich-hen.png', True)
join(['_08a.png', '_08b.png', '_08c.png'], '08-mobile-390px.png', False)
`, out], { stdio: 'inherit' });

console.log('horizontal overflow @390 (px):', JSON.stringify(overflow));
console.log('external requests:', external.size ? [...external].join('\n') : 0);
console.log(errors.length ? 'console errors:\n' + errors.join('\n') : 'console errors: 0');
