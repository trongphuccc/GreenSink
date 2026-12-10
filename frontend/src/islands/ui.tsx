/** Phần dùng chung của các island: mount, hộp thoại có focus trap, chấm tồn kho, thẻ sản phẩm. */
import { createRoot } from 'react-dom/client';
import { useEffect, useRef, useState, useSyncExternalStore, type ReactNode, type RefObject } from 'react';
import { compareIds, COMPARE_MAX } from './compare-store';
import type { Card, Stock } from './api';
import '../styles/islands.css';

export function render(el: Element, node: ReactNode) {
  el.classList.add('gs-island--ready');
  createRoot(el).render(node);
}

/** Singleton cho island gắn vào <body> (Mini-Cart, Live Search, Chat, So sánh). */
export function bodyRoot(id: string, node: ReactNode) {
  if (document.getElementById(id)) return;
  const el = document.createElement('div');
  el.id = id;
  el.className = 'gs-scope';
  document.body.appendChild(el);
  createRoot(el).render(node);
}

/** Store nhỏ cho useSyncExternalStore. */
export function createStore<T extends object>(initial: T) {
  let state = initial;
  const subs = new Set<() => void>();
  return {
    get: () => state,
    set(patch: Partial<T>) { state = { ...state, ...patch }; subs.forEach((f) => f()); },
    use: () => useSyncExternalStore((f) => { subs.add(f); return () => subs.delete(f); }, () => state),
  };
}

/** Giữ phần tử thêm `ms` sau khi đóng để chạy animation thoát (data-state="closed"); reduced-motion gỡ ngay. */
export function usePresence(open: boolean, ms = 180) {
  const [mounted, setMounted] = useState(open);
  useEffect(() => {
    if (open) { setMounted(true); return; }
    const t = setTimeout(() => setMounted(false), matchMedia('(prefers-reduced-motion: reduce)').matches ? 0 : ms);
    return () => clearTimeout(t);
  }, [open, ms]);
  return open || mounted;
}
export const stateOf = (open: boolean) => (open ? 'open' : 'closed');

const FOCUSABLE = 'a[href],button:not([disabled]),input:not([disabled]):not([type="hidden"]),select:not([disabled]),textarea:not([disabled]),[tabindex]:not([tabindex="-1"])';

/** Esc đóng, Tab vòng trong hộp thoại, trả focus về nút đã mở, khóa cuộn nền. */
export function useDialog(open: boolean, onClose: () => void, ref: RefObject<HTMLElement | null>, modal = true) {
  const close = useRef(onClose);
  close.current = onClose;
  useEffect(() => {
    if (!open) return;
    const back = document.activeElement as HTMLElement | null;
    const box = ref.current;
    const first = box?.querySelector<HTMLElement>('[data-autofocus]') || box?.querySelector<HTMLElement>(FOCUSABLE);
    requestAnimationFrame(() => first?.focus());
    if (modal) document.documentElement.classList.add('gs-lock');
    const key = (e: KeyboardEvent) => {
      if (e.key === 'Escape') { e.preventDefault(); close.current(); return; }
      if (e.key !== 'Tab' || !box || !modal) return;
      const els = [...box.querySelectorAll<HTMLElement>(FOCUSABLE)].filter((x) => x.offsetParent !== null);
      if (!els.length) return;
      const [a, z] = [els[0], els[els.length - 1]];
      if (e.shiftKey && document.activeElement === a) { e.preventDefault(); z.focus(); }
      else if (!e.shiftKey && document.activeElement === z) { e.preventDefault(); a.focus(); }
    };
    document.addEventListener('keydown', key);
    return () => {
      document.removeEventListener('keydown', key);
      if (modal) document.documentElement.classList.remove('gs-lock');
      if (back && document.contains(back)) back.focus();
    };
  }, [open, modal, ref]);
}

export function StockDot({ stock }: { stock: Stock }) {
  return <span className={`gs-stock gs-stock--${stock.status}`}>{stock.label}</span>;
}

export function useCompareIds() {
  return useSyncExternalStore(
    (f) => { window.addEventListener('gs:compare', f); return () => window.removeEventListener('gs:compare', f); },
    () => compareIds().join(','),
  );
}

export const mm = (d: Card['dims']) => (d ? `${d.join(' × ')} mm` : 'Đang cập nhật');

/** Thẻ sản phẩm theo đúng markup lưới Woo (li.product) để dùng lại CSS sẵn có. */
export function ProductTile({ p, onAdd, busy, compared }: { p: Card; onAdd: (p: Card) => void; busy: boolean; compared: boolean }) {
  return (
    <li className="product type-product gs-tile">
      <a href={p.url} className="woocommerce-LoopProduct-link woocommerce-loop-product__link">
        {p.image ? <img src={p.image.src} srcSet={p.image.srcset} sizes="(max-width: 767px) 50vw, 300px" width={p.image.w} height={p.image.h} alt="" loading="lazy" decoding="async" /> : <span className="gs-tile__noimg" />}
        <h2 className="woocommerce-loop-product__title">{p.name}</h2>
        <span className="price">{p.priceLabel}</span>
      </a>
      <span className="gs-card-meta">
        {p.dims && <span className="gs-num">{mm(p.dims)}</span>}
        {p.finishes.map((f) => <i key={f.slug} className="gs-dot" style={{ ['--c' as string]: f.swatch }} title={f.name} />)}
      </span>
      <StockDot stock={p.stock} />
      <div className="gs-tile__actions">
        {p.canAdd
          ? <button type="button" className="button gs-tile__add" onClick={() => onAdd(p)} disabled={busy}>{busy ? 'Đang thêm…' : 'Thêm vào giỏ'}</button>
          : <a className="button" href={p.url}>{p.stock.status === 'out' ? 'Xem chi tiết' : 'Chọn màu'}</a>}
        <button type="button" className="gs-compare-btn" data-compare={p.id} aria-pressed={compared} title={`So sánh tối đa ${COMPARE_MAX} sản phẩm`}>So sánh</button>
      </div>
      {p.has3d && (
        <span className="gs-badge-3d" aria-label="Có mô hình 3D 360 độ">
          <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" aria-hidden="true"><path d="M12 3 4 7.5v9L12 21l8-4.5v-9L12 3Z"/><path d="M4 7.5 12 12l8-4.5M12 12v9"/></svg>
          3D 360°
        </span>
      )}
    </li>
  );
}
