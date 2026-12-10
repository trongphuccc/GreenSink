/** E-02 Mini-Cart Drawer: Store API /wc/store/v1/cart – tăng/giảm, xóa, Esc đóng, focus trap. */
import { useEffect, useRef } from 'react';
import { BOOT, store, post, ApiError } from './api';
import { bodyRoot, createStore, stateOf, useDialog, usePresence } from './ui';

interface CartItem {
  key: string; id: number; name: string; quantity: number; permalink: string;
  images: { thumbnail: string; alt: string }[];
  variation: { attribute: string; value: string }[];
  totals: { line_total: string; currency_minor_unit: number };
  quantity_limits: { minimum: number; maximum: number };
}
interface Cart { items: CartItem[]; items_count: number; totals: { total_items: string; total_price: string; currency_minor_unit: number } }
export interface AddLine { id: number; quantity: number; variation?: { attribute: string; value: string }[] }

const S = createStore({ open: false, cart: null as Cart | null, busy: '' as string, error: '', note: '' });

const money = (v: string, minor: number) => `${Math.round(Number(v) / 10 ** minor).toLocaleString('vi-VN')} ₫`;

function syncHeader(cart: Cart) {
  const calm = matchMedia('(prefers-reduced-motion: reduce)').matches;
  document.querySelectorAll<HTMLElement>('[data-cart-count]').forEach((el) => {
    const changed = el.textContent !== String(cart.items_count);
    el.textContent = String(cart.items_count);
    el.hidden = cart.items_count === 0;
    // Huy hiệu số lượng nảy nhẹ khi đổi (chỉ transform, Web Animations API).
    if (changed && !el.hidden && !calm) el.animate([{ transform: 'scale(1)' }, { transform: 'scale(1.3)' }, { transform: 'scale(1)' }], { duration: 280, easing: 'cubic-bezier(0.23, 1, 0.32, 1)' });
  });
  document.querySelectorAll<HTMLElement>('[data-cart-open]').forEach((a) => a.setAttribute('aria-label', `Giỏ hàng, ${cart.items_count} sản phẩm`));
}

async function run(label: string, fn: () => Promise<Cart>) {
  S.set({ busy: label, error: '' });
  try {
    const cart = await fn();
    S.set({ cart, busy: '' });
    syncHeader(cart);
    return true;
  } catch (e) {
    S.set({ busy: '', error: e instanceof ApiError ? decode(e.message) : 'Có lỗi xảy ra, vui lòng thử lại.' });
    return false;
  }
}

/** Store API trả thông báo có thực thể HTML (&quot;…). */
const decode = (s: string) => new DOMParser().parseFromString(s, 'text/html').body.textContent || s;

export function ensure() {
  bodyRoot('gs-minicart', <MiniCart />);
}

export function open() {
  ensure();
  S.set({ open: true, note: '' });
  if (!S.get().cart) void run('load', () => store<Cart>('cart'));
}

/** Thêm lần lượt từng dòng (bộ dự toán có thể 4 món) rồi mở drawer. */
export async function add(lines: AddLine[], note = '') {
  ensure();
  S.set({ open: true, note: '' });
  const ok = await run('add', async () => {
    let cart: Cart | null = null;
    for (const l of lines) cart = await store<Cart>('cart/add-item', post(l));
    return cart ?? store<Cart>('cart');
  });
  if (ok) S.set({ note: note || 'Đã thêm vào giỏ hàng.' });
  return ok;
}

function MiniCart() {
  const { open: isOpen, cart, busy, error, note } = S.use();
  const box = useRef<HTMLDivElement>(null);
  const close = () => S.set({ open: false });
  useDialog(isOpen, close, box);
  const shown = usePresence(isOpen);
  useEffect(() => { if (isOpen) box.current?.scrollTo(0, 0); }, [isOpen]);

  const setQty = (it: CartItem, q: number) =>
    run(it.key, () => (q <= 0 ? store<Cart>('cart/remove-item', post({ key: it.key })) : store<Cart>('cart/update-item', post({ key: it.key, quantity: q }))));

  const minor = cart?.totals.currency_minor_unit ?? 0;
  return (
    <div className={`gs-drawer${isOpen ? ' is-open' : ''}`} hidden={!shown} data-state={stateOf(isOpen)}>
      <div className="gs-drawer__scrim" onClick={close} aria-hidden="true" />
      <div ref={box} className="gs-drawer__panel" role="dialog" aria-modal="true" aria-labelledby="gs-cart-title">
        <header className="gs-drawer__head">
          <h2 id="gs-cart-title">Giỏ hàng{cart ? <> (<span key={cart.items_count} className="gs-tick gs-num">{cart.items_count}</span>)</> : ''}</h2>
          <button type="button" className="gs-x" onClick={close} aria-label="Đóng giỏ hàng">×</button>
        </header>
        <p className="gs-sr" aria-live="polite">{busy ? 'Đang cập nhật giỏ hàng' : note}</p>
        {note && !busy && <p className="gs-note gs-note--ok">{note}</p>}
        {error && <p className="gs-note gs-note--err" role="alert">{error}</p>}
        {!cart && busy && <p className="gs-muted gs:p-6">Đang tải giỏ hàng…</p>}
        {cart && !cart.items.length && (
          <div className="gs-drawer__empty">
            <p>Giỏ hàng đang trống.</p>
            <a className="gs-btn" href={BOOT.urls.shop}>Xem sản phẩm</a>
          </div>
        )}
        {cart && cart.items.length > 0 && (
          <>
            <ul className="gs-cart-list" aria-busy={!!busy}>
              {cart.items.map((it) => (
                <li key={it.key} className="gs-cart-item">
                  {it.images[0] ? <img src={it.images[0].thumbnail} alt="" width={72} height={72} loading="lazy" /> : <span className="gs-tile__noimg" />}
                  <div className="gs:min-w-0 gs:flex-1">
                    <a href={it.permalink} className="gs-cart-item__name">{it.name}</a>
                    {it.variation.length > 0 && <p className="gs-cart-item__var">{it.variation.map((v) => v.value).join(' · ')}</p>}
                    <div className="gs:flex gs:items-center gs:justify-between gs:gap-2 gs:mt-2">
                      <div className="gs-qty" role="group" aria-label={`Số lượng ${it.name}`}>
                        <button type="button" onClick={() => setQty(it, it.quantity - 1)} disabled={!!busy || it.quantity <= it.quantity_limits.minimum} aria-label="Giảm 1">−</button>
                        <span key={it.quantity} className="gs-num gs-tick" aria-live="polite">{it.quantity}</span>
                        <button type="button" onClick={() => setQty(it, it.quantity + 1)} disabled={!!busy || it.quantity >= it.quantity_limits.maximum} aria-label="Tăng 1">+</button>
                      </div>
                      <strong key={it.totals.line_total} className="gs-num gs-tick">{money(it.totals.line_total, it.totals.currency_minor_unit)}</strong>
                    </div>
                    <button type="button" className="gs-linkbtn" onClick={() => setQty(it, 0)} disabled={!!busy}>Xóa</button>
                  </div>
                </li>
              ))}
            </ul>
            <footer className="gs-drawer__foot">
              <p className="gs:flex gs:justify-between"><span>Tạm tính</span><strong key={cart.totals.total_price} className="gs-num gs-tick">{money(cart.totals.total_price, minor)}</strong></p>
              <p className="gs-muted gs-small">Phí giao hàng và lắp đặt tính ở bước thanh toán.</p>
              <div className="gs:grid gs:grid-cols-2 gs:gap-2">
                <a className="gs-btn gs-btn--ghost" href={BOOT.urls.cart}>Xem giỏ hàng</a>
                <a className="gs-btn" href={BOOT.urls.checkout}>Thanh toán</a>
              </div>
            </footer>
          </>
        )}
      </div>
    </div>
  );
}
