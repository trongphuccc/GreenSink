/** E-04 So sánh tối đa 3 sản phẩm: thanh nổi đáy màn hình + bảng so sánh (GET /compare?ids=). */
import { useEffect, useRef, useState } from 'react';
import { gs, type Card } from './api';
import { clearCompare, compareIds, removeCompare, COMPARE_MAX } from './compare-store';
import { add } from './MiniCart';
import { bodyRoot, mm, stateOf, StockDot, useCompareIds, useDialog, usePresence } from './ui';

function CompareUI() {
  const key = useCompareIds();
  const [items, setItems] = useState<Card[]>([]);
  const [open, setOpen] = useState(false);
  const [full, setFull] = useState(false);
  const box = useRef<HTMLDivElement>(null);
  useDialog(open, () => setOpen(false), box);
  const modalShown = usePresence(open);
  // Giữ danh sách cuối cùng để thanh So sánh trượt ra mượt khi người dùng bấm Xóa.
  const last = useRef<Card[]>([]);
  if (items.length) last.current = items;
  const barShown = usePresence(items.length > 0);

  useEffect(() => {
    const ids = compareIds();
    document.documentElement.classList.toggle('gs-has-compare', ids.length > 0);
    if (!ids.length) { setItems([]); setOpen(false); return; }
    const ac = new AbortController();
    gs<{ items: Card[] }>(`compare?ids=${ids.join(',')}`, { signal: ac.signal }).then((r) => setItems(r.items)).catch(() => {});
    return () => ac.abort();
  }, [key]);

  useEffect(() => {
    let t = 0;
    const f = () => { setFull(true); clearTimeout(t); t = window.setTimeout(() => setFull(false), 3200); };
    window.addEventListener('gs:compare-full', f);
    return () => window.removeEventListener('gs:compare-full', f);
  }, []);

  if (!barShown) return null;
  const list = items.length ? items : last.current;
  const rows: [string, (c: Card) => React.ReactNode][] = [
    ['Giá', (c) => <strong className="gs-num">{c.priceLabel}</strong>],
    ['Thương hiệu', (c) => c.brand || '—'],
    ['Kích thước (D × R × C)', (c) => <span className="gs-num">{mm(c.dims)}</span>],
    ['Chất liệu', (c) => c.material || '—'],
    ['Hoàn thiện', (c) => c.finishes.map((f) => f.name).join(', ') || '—'],
    ['Tồn kho', (c) => <StockDot stock={c.stock} />],
  ];

  return (
    <>
      <div className="gs-cmpbar" role="region" aria-label="Sản phẩm đang so sánh" data-state={stateOf(items.length > 0)}>
        <ul>
          {list.map((c) => (
            <li key={c.id}>
              {c.image ? <img src={c.image.src} alt="" width={40} height={40} /> : <span className="gs-tile__noimg" />}
              <span className="gs-cmpbar__name">{c.name}</span>
              <button type="button" className="gs-x gs-x--sm" onClick={() => removeCompare(c.id)} aria-label={`Bỏ ${c.name} khỏi so sánh`}>×</button>
            </li>
          ))}
        </ul>
        <p className="gs-cmpbar__msg" aria-live="polite">{full ? `Chỉ so sánh tối đa ${COMPARE_MAX} sản phẩm. Bỏ bớt 1 món để thêm.` : <span key={list.length} className="gs-tick gs-num">{list.length}/{COMPARE_MAX}</span>}</p>
        <button type="button" className="gs-btn gs-btn--sm" disabled={items.length < 2} onClick={() => setOpen(true)}>So sánh ngay</button>
        <button type="button" className="gs-linkbtn" onClick={clearCompare}>Xóa</button>
      </div>
      {modalShown && (
        <div className="gs-modal" data-state={stateOf(open)}>
          <div className="gs-drawer__scrim" onClick={() => setOpen(false)} aria-hidden="true" />
          <div ref={box} className="gs-modal__panel gs-modal__panel--wide" role="dialog" aria-modal="true" aria-labelledby="gs-cmp-title">
            <header className="gs-drawer__head">
              <h2 id="gs-cmp-title">So sánh {list.length} sản phẩm</h2>
              <button type="button" className="gs-x" onClick={() => setOpen(false)} aria-label="Đóng bảng so sánh">×</button>
            </header>
            <div className="gs-cmp__scroll">
              <table className="gs-cmp">
                <thead>
                  <tr>
                    <td />
                    {list.map((c) => (
                      <th key={c.id} scope="col">
                        {c.image && <img src={c.image.src} alt="" width={140} height={140} loading="lazy" />}
                        <a href={c.url}>{c.name}</a>
                      </th>
                    ))}
                  </tr>
                </thead>
                <tbody>
                  {rows.map(([label, cell]) => (
                    <tr key={label}><th scope="row">{label}</th>{list.map((c) => <td key={c.id}>{cell(c)}</td>)}</tr>
                  ))}
                  <tr>
                    <th scope="row"><span className="gs-sr">Thao tác</span></th>
                    {list.map((c) => (
                      <td key={c.id}>
                        {c.canAdd
                          ? <button type="button" className="gs-btn gs-btn--sm" onClick={() => { setOpen(false); void add([{ id: c.id, quantity: 1 }], `Đã thêm ${c.name} vào giỏ.`); }}>Thêm vào giỏ</button>
                          : <a className="gs-btn gs-btn--sm gs-btn--ghost" href={c.url}>Chọn màu</a>}
                      </td>
                    ))}
                  </tr>
                </tbody>
              </table>
            </div>
          </div>
        </div>
      )}
    </>
  );
}

export function ensure() {
  bodyRoot('gs-compare', <CompareUI />);
}
