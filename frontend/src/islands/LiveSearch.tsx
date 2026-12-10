/** E-01 Live Search: GET /search?q= (debounce 200 ms, không dấu qua _gs_norm), combobox điều hướng bằng phím. */
import { useEffect, useId, useRef, useState } from 'react';
import { BOOT, gs, qs, type Card } from './api';
import { bodyRoot, createStore, render, stateOf, StockDot, useDialog, usePresence } from './ui';

function useResults(q: string) {
  const [state, set] = useState<{ items: Card[]; loading: boolean; error: string; q: string }>({ items: [], loading: false, error: '', q: '' });
  useEffect(() => {
    const term = q.trim();
    if (term.length < 2) { set({ items: [], loading: false, error: '', q: '' }); return; }
    const ac = new AbortController();
    set((s) => ({ ...s, loading: true }));
    const t = setTimeout(() => {
      gs<{ items: Card[] }>(`search?${qs({ q: term })}`, { signal: ac.signal })
        .then((r) => set({ items: r.items, loading: false, error: '', q: term }))
        .catch((e) => { if (e.name !== 'AbortError') set({ items: [], loading: false, error: e.message, q: term }); });
    }, 200);
    return () => { clearTimeout(t); ac.abort(); };
  }, [q]);
  return state;
}

const shopSearch = (q: string) => `${BOOT.urls.home}?${qs({ s: q.trim(), post_type: 'product' })}`;

function SearchBox({ initial = '', autoFocus = false, label, hero = false }: { initial?: string; autoFocus?: boolean; label: string; hero?: boolean }) {
  const [q, setQ] = useState(initial);
  const [active, setActive] = useState(-1);
  const [show, setShow] = useState(true);
  const { items, loading, error, q: done } = useResults(q);
  const id = useId();
  const input = useRef<HTMLInputElement>(null);
  const expanded = show && q.trim().length >= 2;
  const popShown = usePresence(expanded, 150);
  const count = items.length + (expanded ? 1 : 0); // +1: dòng "xem tất cả"

  useEffect(() => { setActive(-1); }, [items]);
  useEffect(() => {
    if (!autoFocus) return;
    const el = input.current;
    el?.focus();
    el?.setSelectionRange(el.value.length, el.value.length);
  }, [autoFocus]);

  const go = (i: number) => { location.href = i < items.length ? items[i].url : shopSearch(q); };
  const onKey = (e: React.KeyboardEvent) => {
    if (e.key === 'ArrowDown' && expanded) { e.preventDefault(); setActive((a) => (a + 1) % count); }
    else if (e.key === 'ArrowUp' && expanded) { e.preventDefault(); setActive((a) => (a <= 0 ? count - 1 : a - 1)); }
    else if (e.key === 'Enter' && active >= 0) { e.preventDefault(); go(active); }
    else if (e.key === 'Escape' && expanded && hero) { setShow(false); }
  };

  return (
    <>
      <label htmlFor={`${id}-q`}>{label}</label>
      <div className="gs-ls__field">
        <input
          ref={input} id={`${id}-q`} type="search" name="s" value={q} autoComplete="off" spellCheck={false}
          placeholder="Ví dụ: bon cau, lavabo..."
          role="combobox" aria-expanded={expanded} aria-controls={`${id}-list`} aria-autocomplete="list"
          aria-activedescendant={active >= 0 ? `${id}-o${active}` : undefined}
          onChange={(e) => { setQ(e.target.value); setShow(true); }} onKeyDown={onKey}
          onBlur={() => hero && setTimeout(() => setShow(false), 150)} onFocus={() => setShow(true)}
        />
        <input type="hidden" name="post_type" value="product" />
        <button type="submit" className="gs-btn">Tìm</button>
      </div>
      <div className="gs-ls__pop" hidden={!popShown} data-state={stateOf(expanded)}>
        <p className="gs-sr" aria-live="polite">{loading ? 'Đang tìm' : done ? `${items.length} gợi ý` : ''}</p>
        <ul id={`${id}-list`} role="listbox" aria-label="Gợi ý sản phẩm" className="gs-ls__list">
          {items.map((p, i) => (
            <li key={p.id} id={`${id}-o${i}`} role="option" aria-selected={active === i} className="gs-ls__opt" onMouseDown={(e) => e.preventDefault()} onClick={() => go(i)} onMouseEnter={() => setActive(i)}>
              {p.image ? <img src={p.image.src} alt="" width={48} height={48} loading="lazy" /> : <span className="gs-tile__noimg" />}
              <span className="gs:min-w-0 gs:flex-1">
                <span className="gs-ls__name">{p.name}</span>
                <span className="gs:flex gs:flex-wrap gs:gap-x-3 gs-small"><strong className="gs-num">{p.priceLabel}</strong><StockDot stock={p.stock} /></span>
              </span>
            </li>
          ))}
          {expanded && (
            <li id={`${id}-o${items.length}`} role="option" aria-selected={active === items.length} className="gs-ls__opt gs-ls__all" onMouseDown={(e) => e.preventDefault()} onClick={() => go(items.length)} onMouseEnter={() => setActive(items.length)}>
              {loading ? 'Đang tìm…' : error ? error : items.length ? `Xem tất cả kết quả cho “${q.trim()}”` : `Chưa thấy mẫu khớp “${q.trim()}”. Tìm trong toàn cửa hàng`}
            </li>
          )}
        </ul>
      </div>
    </>
  );
}

/** Form hero trang chủ: React render vào chính <form> (giữ action GET làm phương án không JS). */
export function mountInline(form: HTMLFormElement) {
  const input = form.querySelector('input[name="s"]') as HTMLInputElement | null;
  const focused = document.activeElement === input;
  form.classList.add('gs-ls', 'gs-ls--hero');
  render(form, <SearchBox initial={input?.value || ''} autoFocus={focused} label="Bạn đang tìm gì?" hero />);
}

const M = createStore({ open: false, seed: '' });

function Modal() {
  const { open, seed } = M.use();
  const box = useRef<HTMLDivElement>(null);
  const close = () => M.set({ open: false });
  useDialog(open, close, box);
  const shown = usePresence(open);
  if (!shown) return null;
  return (
    <div className="gs-modal gs-modal--search" data-state={stateOf(open)}>
      <div className="gs-drawer__scrim" onClick={close} aria-hidden="true" />
      <div ref={box} className="gs-modal__panel" role="dialog" aria-modal="true" aria-label="Tìm sản phẩm">
        <form className="gs-ls" role="search" method="get" action={BOOT.urls.home}>
          <SearchBox initial={seed} autoFocus label="Tìm sản phẩm" />
        </form>
        <button type="button" className="gs-x gs-modal__x" onClick={close} aria-label="Đóng tìm kiếm">×</button>
      </div>
    </div>
  );
}

export function openModal(seed = '') {
  bodyRoot('gs-search-modal', <Modal />);
  M.set({ open: true, seed });
}
