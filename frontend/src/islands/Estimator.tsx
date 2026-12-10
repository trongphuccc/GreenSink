/** E-05 Dự toán trọn bộ: 1 món mỗi nhóm + màu hoàn thiện; tổng do máy chủ tính theo giá Woo (POST /estimate). */
import { useEffect, useMemo, useState } from 'react';
import { BOOT, gs, post, qs, type Card } from './api';
import { add } from './MiniCart';
import { render, StockDot } from './ui';

const GROUPS: [string, string][] = [['bon-cau', 'Bồn cầu'], ['lavabo', 'Lavabo'], ['sen-voi', 'Sen vòi'], ['phu-kien', 'Phụ kiện']];
interface Line { category: { slug: string; name: string }; product_id: number; variation_id: number; name: string; sku: string; finish: string | null; price: number; priceLabel: string; in_stock: boolean; url: string }
interface Estimate { lines: Line[]; total: number; totalLabel: string; allInStock: boolean; note: string }
type Pick = { id: number; finish: string } | null;

function Estimator() {
  const [lists, setLists] = useState<Record<string, Card[]>>({});
  const [pick, setPick] = useState<Record<string, Pick>>({});
  const [est, setEst] = useState<Estimate | null>(null);
  const [error, setError] = useState('');
  const [busy, setBusy] = useState(false);

  useEffect(() => {
    Promise.all(GROUPS.map(([slug]) => gs<{ items: Card[] }>(`products/filter?${qs({ product_cat: slug, per_page: 48, orderby: 'price' })}`)))
      .then((res) => {
        const l: Record<string, Card[]> = {};
        const p: Record<string, Pick> = {};
        GROUPS.forEach(([slug], i) => {
          l[slug] = res[i].items;
          const first = res[i].items.find((c) => c.stock.status !== 'out') || res[i].items[0];
          p[slug] = first ? { id: first.id, finish: first.finishes.find((f) => f.in_stock)?.slug || first.finishes[0]?.slug || '' } : null;
        });
        setLists(l); setPick(p);
      })
      .catch((e) => setError(e.message));
  }, []);

  const items = useMemo(() => GROUPS.map(([s]) => pick[s]).filter(Boolean).map((p) => ({ product_id: p!.id, finish: p!.finish })), [pick]);

  useEffect(() => {
    if (!items.length) { setEst(null); return; }
    const ac = new AbortController();
    const t = setTimeout(() => {
      gs<Estimate>('estimate', post({ items }, ac.signal)).then((r) => { setEst(r); setError(''); }).catch((e) => { if (e.name !== 'AbortError') setError(e.message); });
    }, 150);
    return () => { clearTimeout(t); ac.abort(); };
  }, [items]);

  const addAll = async () => {
    if (!est) return;
    setBusy(true);
    await add(est.lines.map((l) => ({ id: l.variation_id || l.product_id, quantity: 1 })), `Đã thêm ${est.lines.length} món của bộ dự toán vào giỏ.`);
    setBusy(false);
  };
  const bookingUrl = est ? `${BOOT.urls.booking}?${qs({ type: 'home_survey', note: est.note })}` : BOOT.urls.booking;

  if (!Object.keys(lists).length) return <p className="gs-muted" aria-live="polite">{error || 'Đang tải danh sách sản phẩm…'}</p>;

  return (
    <div className="gs-est">
      <div className="gs-est__groups">
        {GROUPS.map(([slug, label]) => {
          const cur = pick[slug];
          const card = lists[slug]?.find((c) => c.id === cur?.id);
          return (
            <fieldset key={slug} className="gs-est__group">
              <legend>{label}</legend>
              <label className="gs-sr" htmlFor={`gs-est-${slug}`}>Chọn {label.toLowerCase()}</label>
              <select id={`gs-est-${slug}`} value={cur?.id ?? 0}
                onChange={(e) => {
                  const c = lists[slug].find((x) => x.id === Number(e.target.value));
                  setPick({ ...pick, [slug]: c ? { id: c.id, finish: c.finishes.find((f) => f.in_stock)?.slug || c.finishes[0]?.slug || '' } : null });
                }}>
                <option value={0}>Không chọn {label.toLowerCase()}</option>
                {lists[slug]?.map((c) => <option key={c.id} value={c.id} disabled={c.stock.status === 'out'}>{c.name} · {c.priceLabel}{c.stock.status === 'out' ? ' · hết hàng' : ''}</option>)}
              </select>
              {card && (
                <div className="gs-est__card">
                  {card.image && <img src={card.image.src} alt="" width={96} height={96} loading="lazy" />}
                  <div className="gs:min-w-0">
                    <a href={card.url}>{card.name}</a>
                    <StockDot stock={card.stock} />
                    {card.finishes.length > 1 && (
                      <div className="gs-swatches" role="radiogroup" aria-label={`Màu hoàn thiện ${card.name}`}>
                        {card.finishes.map((f) => (
                          <button key={f.slug} type="button" role="radio" aria-checked={cur?.finish === f.slug} disabled={!f.in_stock}
                            className="gs-swatch" style={{ ['--c' as string]: f.swatch }} title={`${f.name}${f.in_stock ? '' : ' (hết hàng)'}`}
                            onClick={() => setPick({ ...pick, [slug]: { id: card.id, finish: f.slug } })}>
                            <span className="gs-sr">{f.name}</span>
                          </button>
                        ))}
                      </div>
                    )}
                  </div>
                </div>
              )}
            </fieldset>
          );
        })}
      </div>

      <aside className="gs-est__sum" aria-labelledby="gs-est-sum">
        <h2 id="gs-est-sum">Tạm tính</h2>
        {error && <p className="gs-note gs-note--err" role="alert">{error}</p>}
        {est && (
          <>
            <ul className="gs-ledger">
              {est.lines.map((l) => (
                <li key={l.product_id}>
                  <span><span className="gs-muted gs-small">{l.category.name}</span><br />{l.name}{l.finish ? ` · ${l.finish}` : ''}{!l.in_stock && <em className="gs-warn"> (hết hàng)</em>}</span>
                  <span className="gs-num">{l.priceLabel}</span>
                </li>
              ))}
            </ul>
            <p className="gs-ledger__total" aria-live="polite"><span>Tổng</span><strong className="gs-num">{est.totalLabel}</strong></p>
            <div className="gs-est__actions">
              <button type="button" className="gs-btn gs-btn--lg" disabled={busy || !est.lines.length || !est.allInStock} onClick={addAll}>{busy ? 'Đang thêm…' : 'Thêm cả bộ vào giỏ'}</button>
              {!est.allInStock && <p className="gs-small gs-warn">Có món đang hết hàng, đổi món khác để thêm cả bộ.</p>}
              <a className="gs-btn gs-btn--lg gs-btn--ghost" href={bookingUrl}>Đặt lịch khảo sát với bộ này</a>
            </div>
            <ul className="gs-trust gs-trust--dark">
              <li>Tổng do máy chủ tính lại theo giá niêm yết hiện hành</li>
              <li>Chưa gồm phí lắp đặt ngoài nội thành</li>
              <li>Bộ đã chọn được gửi kèm lịch khảo sát</li>
            </ul>
          </>
        )}
      </aside>
    </div>
  );
}

export function mount(el: HTMLElement) {
  render(el, <Estimator />);
}
