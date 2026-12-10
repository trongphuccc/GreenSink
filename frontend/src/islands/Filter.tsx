/** E-03 AJAX Filter: GET /products/filter – đồng bộ URL (Back đúng), chip bộ lọc, giữ nguyên lưới PHP lúc mới tải để đạt LCP ≤ 2,5 s & CLS = 0. */
import { useCallback, useEffect, useRef, useState } from 'react';
import { gs, qs, type Card } from './api';
import { add } from './MiniCart';
import { ProductTile, render, useCompareIds } from './ui';

interface Args {
  product_cat: string; 'thuong-hieu': string[]; min_price: number | null; max_price: number | null;
  'con-hang': boolean; orderby: string; paged: number; per_page: number;
}
interface Facets {
  categories: { slug: string; name: string }[]; brands: { slug: string; name: string }[];
  price: { min: number; max: number }; quick: [number, number | null, string][];
}
interface Initial { total: number; page: number; pages: number }
interface Props { args: Args; facets: Facets; base: string; catPage: string; initial?: Initial }
interface Result { items: Card[]; total: number; page: number; pages: number }

const ORDERS: [string, string][] = [['menu_order', 'Mặc định'], ['price', 'Giá thấp đến cao'], ['price-desc', 'Giá cao đến thấp'], ['date', 'Mới nhất'], ['name', 'Tên A–Z']];
const tr = (n: number) => `${(n / 1e6).toLocaleString('vi-VN', { maximumFractionDigits: 1 })} triệu`;

/** URL có sẵn tham số lọc động (min/max_price chưa do Woo query xử lý) thì cần fetch ngay; URL sạch giữ nguyên lưới PHP. */
function hasActiveQuery(a: Args, catPage: string): boolean {
  return Boolean(
    (a.product_cat && a.product_cat !== catPage) ||
    a['thuong-hieu'].length > 0 ||
    a.min_price !== null ||
    a.max_price !== null ||
    a['con-hang'] ||
    (a.orderby && a.orderby !== 'menu_order') ||
    a.paged > 1,
  );
}

/** Đọc trạng thái từ URL hiện tại (khi bấm Back/Forward). */
function fromUrl(p: Props): Args {
  const u = new URLSearchParams(location.search);
  const num = (k: string) => (u.get(k) ? Math.max(0, parseInt(u.get(k)!, 10) || 0) : null);
  const brands = u.getAll('thuong-hieu[]').concat(u.getAll('thuong-hieu')).flatMap((b) => b.split(',')).filter(Boolean);
  const onCat = p.catPage && location.pathname.includes(`/${p.catPage}/`);
  return {
    product_cat: u.get('product_cat') || (onCat ? p.catPage : ''), 'thuong-hieu': [...new Set(brands)],
    min_price: num('min_price'), max_price: num('max_price'), 'con-hang': u.get('con-hang') === '1',
    orderby: u.get('orderby') || 'menu_order', paged: Math.max(1, num('paged') || 1), per_page: p.args.per_page,
  };
}

function toUrl(a: Args, p: Props) {
  const keepPath = p.catPage && a.product_cat === p.catPage;
  const path = keepPath ? location.pathname.replace(/page\/\d+\/?$/, '') : new URL(p.base).pathname;
  const q = qs({
    product_cat: keepPath ? '' : a.product_cat, 'thuong-hieu': a['thuong-hieu'], min_price: a.min_price, max_price: a.max_price,
    'con-hang': a['con-hang'], orderby: a.orderby === 'menu_order' ? '' : a.orderby, paged: a.paged > 1 ? a.paged : '',
  });
  return path + (q ? `?${q}` : '');
}

function Filter(p: Props) {
  const [a, setA] = useState<Args>(p.args);
  // Đợt 7: chỉ kích hoạt AJAX render lưới React khi người dùng lọc/sắp xếp/chuyển trang hoặc URL có query lọc sẵn.
  const [active, setActive] = useState<boolean>(() => hasActiveQuery(p.args, p.catPage));
  const [res, setRes] = useState<Result | null>(null);
  const [loading, setLoading] = useState<boolean>(() => hasActiveQuery(p.args, p.catPage));
  const [error, setError] = useState('');
  const [adding, setAdding] = useState(0);
  const [open, setOpen] = useState(false);
  const [price, setPrice] = useState({ min: p.args.min_price ?? '', max: p.args.max_price ?? '' });
  const compared = useCompareIds();
  const top = useRef<HTMLDivElement>(null);
  const hidPhp = useRef(false);

  const markPhpLoading = useCallback(() => {
    if (hidPhp.current) return;
    document.querySelectorAll<HTMLElement>('.site-main ul.products.gs-flt__grid').forEach((el) => {
      if (!top.current?.contains(el)) el.classList.add('is-loading');
    });
  }, []);

  const hidePhpGrid = useCallback(() => {
    if (hidPhp.current) return;
    hidPhp.current = true;
    document.querySelectorAll<HTMLElement>('.site-main ul.products, .woocommerce-pagination, .woocommerce-result-count, .storefront-sorting, .site-main > .woocommerce-info, .woocommerce-no-products-found')
      .forEach((el) => {
        if (top.current?.contains(el)) return;
        el.hidden = true;
        // Gỡ lớp gs-flt__grid & is-loading khỏi lưới PHP đã ẩn để selector `.gs-flt__grid > li` chỉ đếm lưới React đang hiển thị.
        el.classList.remove('gs-flt__grid', 'is-loading');
      });
  }, []);

  useEffect(() => {
    if (!active) return;
    const ac = new AbortController();
    setLoading(true);
    gs<Result>(`products/filter?${qs({ ...a })}`, { signal: ac.signal })
      .then((r) => {
        hidePhpGrid();
        setRes(r);
        setError('');
        setLoading(false);
      })
      .catch((e) => { if (e.name !== 'AbortError') { setError(e.message); setLoading(false); } });
    return () => ac.abort();
  }, [a, active, hidePhpGrid]);

  useEffect(() => {
    const pop = () => {
      const n = fromUrl(p);
      markPhpLoading();
      setLoading(true);
      setActive(true);
      setA(n);
      setPrice({ min: n.min_price ?? '', max: n.max_price ?? '' });
    };
    window.addEventListener('popstate', pop);
    return () => window.removeEventListener('popstate', pop);
  }, [p, markPhpLoading]);

  const update = useCallback((patch: Partial<Args>, scroll = false) => {
    markPhpLoading();
    setLoading(true);
    setActive(true);
    setA((cur) => {
      const next = { ...cur, paged: 1, ...patch };
      history.pushState(null, '', toUrl(next, p));
      return next;
    });
    if (scroll) top.current?.scrollIntoView({ behavior: 'smooth', block: 'start' });
  }, [p, markPhpLoading]);

  const commitPrice = () => {
    const n = (v: string | number) => (v === '' ? null : Math.max(0, Number(v) || 0));
    update({ min_price: n(price.min), max_price: n(price.max) });
  };
  const toggleBrand = (slug: string) =>
    update({ 'thuong-hieu': a['thuong-hieu'].includes(slug) ? a['thuong-hieu'].filter((b) => b !== slug) : [...a['thuong-hieu'], slug] });

  const onAdd = async (c: Card) => {
    setAdding(c.id);
    await add([{ id: c.id, quantity: 1 }], `Đã thêm ${c.name} vào giỏ.`);
    setAdding(0);
  };

  const name = (list: { slug: string; name: string }[], s: string) => list.find((x) => x.slug === s)?.name || s;
  const chips: [string, () => void][] = [];
  if (a.product_cat) chips.push([name(p.facets.categories, a.product_cat), () => update({ product_cat: '' })]);
  a['thuong-hieu'].forEach((b) => chips.push([name(p.facets.brands, b), () => toggleBrand(b)]));
  if (a.min_price !== null || a.max_price !== null) {
    chips.push([`${a.min_price ? 'Từ ' + tr(a.min_price) : 'Dưới'} ${a.max_price ? (a.min_price ? 'đến ' : '') + tr(a.max_price) : 'trở lên'}`, () => { setPrice({ min: '', max: '' }); update({ min_price: null, max_price: null }); }]);
  }
  if (a['con-hang']) chips.push(['Còn hàng', () => update({ 'con-hang': false })]);

  const shownTotal = res ? res.total : p.initial?.total;

  return (
    <div ref={top} className="gs-flt">
      <div className="gs-flt__bar">
        <button type="button" className="gs-btn gs-btn--ghost gs-btn--sm gs-flt__toggle" aria-expanded={open} aria-controls="gs-flt-panel" onClick={() => setOpen(!open)}>
          Bộ lọc{chips.length ? ` (${chips.length})` : ''}
        </button>
        <div className="gs-flt__cats" role="group" aria-label="Nhóm sản phẩm">
          {[{ slug: '', name: 'Tất cả' }, ...p.facets.categories].map((c) => (
            <button key={c.slug} type="button" className="gs-pill" aria-pressed={a.product_cat === c.slug} onClick={() => update({ product_cat: c.slug })}>{c.name}</button>
          ))}
        </div>
        <label className="gs-flt__sort">
          <span className="gs-sr">Sắp xếp</span>
          <select value={a.orderby} onChange={(e) => update({ orderby: e.target.value })}>
            {ORDERS.map(([k, v]) => <option key={k} value={k}>{v}</option>)}
          </select>
        </label>
      </div>

      <div id="gs-flt-panel" className={`gs-flt__panel${open ? ' is-open' : ''}`}>
        <fieldset>
          <legend>Thương hiệu</legend>
          <div className="gs:flex gs:flex-wrap gs:gap-2">
            {p.facets.brands.map((b) => (
              <button key={b.slug} type="button" className="gs-pill" aria-pressed={a['thuong-hieu'].includes(b.slug)} onClick={() => toggleBrand(b.slug)}>{b.name}</button>
            ))}
          </div>
        </fieldset>
        <fieldset>
          <legend>Khoảng giá</legend>
          <div className="gs:flex gs:flex-wrap gs:gap-2">
            {p.facets.quick.map(([lo, hi, label]) => (
              <button key={label} type="button" className="gs-pill" aria-pressed={(a.min_price ?? 0) === lo && a.max_price === hi}
                onClick={() => { setPrice({ min: lo || '', max: hi ?? '' }); update({ min_price: lo || null, max_price: hi }); }}>{label}</button>
            ))}
          </div>
          <form className="gs-flt__range" onSubmit={(e) => { e.preventDefault(); commitPrice(); }}>
            <label><span>Từ</span><input type="number" inputMode="numeric" min={0} step={100000} value={price.min} onChange={(e) => setPrice({ ...price, min: e.target.value })} onBlur={commitPrice} /></label>
            <label><span>đến</span><input type="number" inputMode="numeric" min={0} step={100000} value={price.max} onChange={(e) => setPrice({ ...price, max: e.target.value })} onBlur={commitPrice} /></label>
            <span className="gs-muted gs-small gs-flt__cur">₫</span>
            <button type="submit" className="gs-sr">Áp dụng khoảng giá</button>
          </form>
        </fieldset>
        <fieldset>
          <legend>Tình trạng</legend>
          <label className="gs-check"><input type="checkbox" checked={a['con-hang']} onChange={(e) => update({ 'con-hang': e.target.checked })} /> Chỉ hiện hàng còn</label>
        </fieldset>
      </div>

      <div className="gs-flt__status">
        <p aria-live="polite" className="gs-muted">{loading ? 'Đang lọc…' : shownTotal !== undefined ? `${shownTotal} sản phẩm` : ''}</p>
        {chips.length > 0 && (
          <ul className="gs-chips" aria-label="Bộ lọc đang áp dụng">
            {chips.map(([label, off]) => (
              <li key={label}><button type="button" className="gs-chip" onClick={off} aria-label={`Bỏ lọc ${label}`}>{label} <span aria-hidden="true">×</span></button></li>
            ))}
            <li><button type="button" className="gs-linkbtn" onClick={() => { setPrice({ min: '', max: '' }); update({ product_cat: p.catPage && location.pathname.includes(`/${p.catPage}/`) ? p.catPage : '', 'thuong-hieu': [], min_price: null, max_price: null, 'con-hang': false }); }}>Xóa tất cả</button></li>
          </ul>
        )}
      </div>

      {error && <p className="gs-note gs-note--err" role="alert">{error}</p>}
      {active && res && !res.items.length && !loading && <p className="gs-note">Chưa có mẫu khớp bộ lọc. Bạn thử bỏ bớt điều kiện hoặc gọi showroom để đặt hàng riêng.</p>}
      {active && res && res.items.length > 0 && (
        <ul className={`products columns-4 gs-flt__grid${loading ? ' is-loading' : ''}`} aria-busy={loading}>
          {res.items.map((c) => <ProductTile key={c.id} p={c} onAdd={onAdd} busy={adding === c.id} compared={compared.split(',').includes(String(c.id))} />)}
        </ul>
      )}
      {active && res && res.pages > 1 && (
        <nav className="gs-pager" aria-label="Phân trang sản phẩm">
          {Array.from({ length: res.pages }, (_, i) => i + 1).map((n) => (
            <button key={n} type="button" className="gs-pill" aria-current={n === res.page ? 'page' : undefined} onClick={() => update({ paged: n }, true)}>{n}</button>
          ))}
        </nav>
      )}
    </div>
  );
}

export function mount(el: HTMLElement, props: Props) {
  render(el, <Filter {...props} />);
}
