/**
 * Bộ nạp island (nằm trong bundle chính, vài KB): React + island chỉ tải khi trang cần hoặc khi người dùng tương tác,
 * nên JS ban đầu không tăng. Dùng chung chunk React với cảnh 3D.
 */
import { whenIdle } from '../lib/caps';
import { compareIds, toggleCompare } from './compare-store';

const pages: Record<string, () => Promise<{ mount: (el: HTMLElement, props: any) => void }>> = {
  filter: () => import('./Filter'),
  booking: () => import('./Booking'),
  lookup: () => import('./Lookup'),
  estimator: () => import('./Estimator'),
};
const cart = () => import('./MiniCart');
const body = document.body.classList;

export function initIslands() {
  document.querySelectorAll<HTMLElement>('[data-island]').forEach((el) => {
    const load = pages[el.dataset.island || ''];
    if (!load) return;
    let props = {};
    try { props = JSON.parse(el.dataset.props || '{}'); } catch { /* giữ mặc định */ }
    const go = () => load().then((m) => m.mount(el, props));
    if (el.dataset.island === 'filter') whenIdle(go); else void go();
  });

  // E-01: nút kính lúp ở header mở Live Search; form hero trang chủ được nâng cấp thành combobox.
  document.querySelector('[data-search-open]')?.addEventListener('click', () => import('./LiveSearch').then((m) => m.openModal()));
  const hero = document.querySelector<HTMLFormElement>('.gs-hero-search');
  if (hero) {
    let done = false;
    const up = () => { if (!done) { done = true; void import('./LiveSearch').then((m) => m.mountInline(hero)); } };
    hero.addEventListener('focusin', up, { once: true });
    whenIdle(up);
  }

  // E-02: icon giỏ mở drawer (trừ trang giỏ/thanh toán: giữ liên kết thường).
  if (!body.contains('woocommerce-cart') && !body.contains('woocommerce-checkout')) {
    document.querySelectorAll<HTMLAnchorElement>('[data-cart-open]').forEach((a) =>
      a.addEventListener('click', (e) => {
        if (e.metaKey || e.ctrlKey || e.shiftKey || e.button !== 0) return;
        e.preventDefault();
        void cart().then((m) => m.open());
      }));
    interceptSingleAdd();
    // Nút "Thêm vào giỏ" AJAX của Woo (sản phẩm liên quan…) phát sự kiện jQuery added_to_cart.
    window.jQuery?.(document.body).on('added_to_cart', () => void cart().then((m) => m.open()));
  }

  // E-04: ủy quyền click cho mọi nút [data-compare] (kể cả nút do React vẽ).
  const sync = () => {
    const ids = compareIds();
    document.querySelectorAll<HTMLButtonElement>('button[data-compare]').forEach((b) => b.setAttribute('aria-pressed', String(ids.includes(Number(b.dataset.compare)))));
  };
  document.addEventListener('click', (e) => {
    const b = (e.target as Element).closest<HTMLButtonElement>('button[data-compare]');
    if (!b) return;
    toggleCompare(Number(b.dataset.compare));
    void import('./Compare').then((m) => m.ensure());
  });
  window.addEventListener('gs:compare', sync);
  sync();
  if (compareIds().length) whenIdle(() => void import('./Compare').then((m) => m.ensure()));

  // E-08: chatbot chỉ tải khi mở. Trên màn hẹp, tự ẩn khi nút CTA mua hàng / thanh toán / ô mật khẩu đang trong khung nhìn.
  const launch = document.querySelector<HTMLButtonElement>('[data-chat-open]');
  launch?.addEventListener('click', () => void import('./Chat').then((m) => m.toggle()));
  const guard = document.querySelectorAll('#place_order, .single_add_to_cart_button, .wc-proceed-to-checkout, .gs-buybox, .woocommerce-form-login__submit, input[type="password"]');
  if (launch && guard.length) {
    const seen = new Set<Element>();
    const io = new IntersectionObserver((es) => {
      es.forEach((x) => (x.isIntersecting ? seen.add(x.target) : seen.delete(x.target)));
      document.documentElement.classList.toggle('gs-cta-visible', seen.size > 0);
    });
    guard.forEach((g) => io.observe(g));
  }
}

/** Trang sản phẩm: gửi form thêm giỏ qua Store API rồi mở drawer (lỗi nghiệp vụ hiện trong drawer). */
function interceptSingleAdd() {
  const form = document.querySelector<HTMLFormElement>('form.cart:not(.grouped_form)');
  if (!form) return;
  form.addEventListener('submit', async (e) => {
    const btn = form.querySelector<HTMLButtonElement>('.single_add_to_cart_button');
    if (!btn || btn.classList.contains('disabled')) return;
    const data = new FormData(form);
    const variation = Number(data.get('variation_id')) || 0;
    const id = variation || Number(data.get('add-to-cart') || btn.value) || 0;
    if (!id) return;
    e.preventDefault();
    const attrs = [...data.entries()].filter(([k]) => k.startsWith('attribute_')).map(([k, v]) => ({ attribute: k.slice(10), value: String(v) }));
    btn.classList.add('loading');
    btn.disabled = true;
    try {
      const m = await cart();
      await m.add([{ id, quantity: Math.max(1, Number(data.get('quantity')) || 1), ...(attrs.length ? { variation: attrs } : {}) }]);
    } catch {
      // Không tải được island (mất mạng giữa chừng…): gửi form gốc, giữ giá trị của nút submit.
      if (btn.name) form.insertAdjacentHTML('beforeend', `<input type="hidden" name="${btn.name}" value="${btn.value}">`);
      HTMLFormElement.prototype.submit.call(form);
    } finally {
      btn.classList.remove('loading');
      btn.disabled = false;
    }
  });
}
