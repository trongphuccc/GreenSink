import './styles/app.css';
import './lib/types';
import { initProduct } from './product';
import { initIslands } from './islands/boot';

// Menu mobile: nút ☰ mở/đóng danh sách chỉ mục.
const toggle = document.querySelector<HTMLButtonElement>('[data-menu-toggle]');
toggle?.addEventListener('click', () => {
  const open = toggle.getAttribute('aria-expanded') !== 'true';
  toggle.setAttribute('aria-expanded', String(open));
  document.documentElement.classList.toggle('gs-menu-open', open);
});

const home = document.querySelector<HTMLElement>('.gs-home');
// GSAP + ScrollTrigger + Lenis chỉ cần ở trang chủ → tách chunk riêng, các trang khác không tải.
if (home) void import('./motion/home').then((m) => m.initHome(home));

const studio = document.querySelector<HTMLElement>('.gs-studio');
if (studio) initProduct(studio);

// Giỏ hàng: nút −/+ (PHP in sẵn, sống sót khi Woo thay form bằng AJAX) → stepUp/Down ô số gốc; 'change' bật nút "Cập nhật giỏ hàng".
document.addEventListener('click', (e) => {
  const b = (e.target as Element).closest<HTMLButtonElement>('[data-qty]');
  const input = b?.parentElement?.querySelector<HTMLInputElement>('input.qty');
  if (!b || !input) return;
  if (b.dataset.qty === '1') input.stepUp(); else input.stepDown();
  input.dispatchEvent(new Event('change', { bubbles: true }));
});

initIslands();
