/** Tra cứu (/tra-cuu/): 2 tab Lịch hẹn (mã + SĐT) / Đơn hàng (mã đơn + SĐT). Không bao giờ hiển thị địa chỉ. Đợt 7: bố cục 2 cột cân đối trên 1440px. */
import { useRef, useState } from 'react';
import { BOOT, gs, post } from './api';
import { render } from './ui';

type Kind = 'appointment' | 'order';
interface Props { hotline?: string; hours?: string }
interface Res {
  kind: Kind; code: string; status: string; label: string; name: string; flow: string[]; labels: Record<string, string>;
  type?: string; date?: string; slot?: string; product?: string | null; steps?: { label: string; at: string }[];
  total?: string; payment?: string; items?: { name: string; qty: number }[];
}
const TABS: Record<Kind, [string, string, string]> = {
  appointment: ['Lịch hẹn', 'Mã lịch hẹn', 'GS-LH-261210-ABCD'],
  order: ['Đơn hàng', 'Mã đơn hàng', '1234'],
};
const BAD = ['cancelled', 'failed', 'refunded', 'no_show'];

function Progress({ r }: { r: Res }) {
  const bad = BAD.includes(r.status);
  const flow = bad && !r.flow.includes(r.status) ? [...r.flow.slice(0, 1), r.status] : r.flow;
  const at = flow.indexOf(r.status);
  return (
    <ol className="gs-progress" aria-label="Tiến trình">
      {flow.map((s, i) => (
        <li key={s} className={i < at ? 'is-done' : i === at ? (bad ? 'is-bad' : 'is-now') : ''} aria-current={i === at ? 'step' : undefined}>
          <span className="gs-progress__dot" aria-hidden="true" />{r.labels[s] || s}
        </li>
      ))}
    </ol>
  );
}

function Lookup({ hotline, hours }: Props) {
  const q = new URLSearchParams(location.search);
  const [kind, setKind] = useState<Kind>(q.get('tab') === 'order' ? 'order' : 'appointment');
  const [code, setCode] = useState(q.get('code') || '');
  const [phone, setPhone] = useState('');
  const [res, setRes] = useState<Res | null>(null);
  const [msg, setMsg] = useState('');
  const [busy, setBusy] = useState(false);
  const tabs = useRef<(HTMLButtonElement | null)[]>([]);
  const kinds = Object.keys(TABS) as Kind[];

  const switchTo = (k: Kind) => { setKind(k); setRes(null); setMsg(''); setCode(''); };
  const onTabKey = (e: React.KeyboardEvent, i: number) => {
    if (e.key !== 'ArrowRight' && e.key !== 'ArrowLeft') return;
    const n = (i + (e.key === 'ArrowRight' ? 1 : kinds.length - 1)) % kinds.length;
    switchTo(kinds[n]); tabs.current[n]?.focus();
  };
  const submit = async (e: React.FormEvent) => {
    e.preventDefault();
    if (!code.trim() || !phone.trim()) { setMsg('Nhập đủ mã và số điện thoại.'); return; }
    setBusy(true); setMsg(''); setRes(null);
    try { setRes(await gs<Res>('lookup', post({ kind, code: code.trim(), phone: phone.trim() }))); }
    catch (err) { setMsg((err as Error).message); }
    finally { setBusy(false); }
  };

  return (
    <div className="gs-lookup-layout">
      <div className="gs-lookup">
        <div role="tablist" aria-label="Loại tra cứu" className="gs-tabs">
          {kinds.map((k, i) => (
            <button key={k} ref={(el) => { tabs.current[i] = el; }} type="button" role="tab" id={`gs-tab-${k}`} aria-controls="gs-lookup-panel"
              aria-selected={kind === k} tabIndex={kind === k ? 0 : -1} onClick={() => switchTo(k)} onKeyDown={(e) => onTabKey(e, i)}>{TABS[k][0]}</button>
          ))}
        </div>
        <div id="gs-lookup-panel" role="tabpanel" aria-labelledby={`gs-tab-${kind}`}>
          <form className="gs-fields" onSubmit={submit}>
            <label className="gs-field">{TABS[kind][1]}<input name="code" value={code} onChange={(e) => setCode(e.target.value)} placeholder={TABS[kind][2]} autoComplete="off" required /></label>
            <label className="gs-field">Số điện thoại đã dùng khi đặt<input name="phone" type="tel" inputMode="tel" value={phone} onChange={(e) => setPhone(e.target.value)} autoComplete="tel" required /></label>
            <div className="gs-field gs-field--btn"><button type="submit" className="gs-btn" disabled={busy}>{busy ? 'Đang tra…' : 'Tra cứu'}</button></div>
          </form>
          <div aria-live="polite">
            {msg && <p className="gs-note gs-note--err">{msg}</p>}
            {res && (
              <article className="gs-result">
                <header className="gs:flex gs:flex-wrap gs:items-baseline gs:justify-between gs:gap-2">
                  <h2 className="gs-num">{res.code}</h2>
                  <span className={`gs-badge gs-badge--${BAD.includes(res.status) ? 'bad' : 'ok'}`}>{res.label}</span>
                </header>
                <Progress r={res} />
                <dl className="gs-dl">
                  <dt>Khách hàng</dt><dd>{res.name}</dd>
                  {res.kind === 'appointment' ? (
                    <>
                      <dt>Loại</dt><dd>{res.type}</dd>
                      <dt>Thời gian</dt><dd className="gs-num">{res.date} · {res.slot}</dd>
                      {res.product && <><dt>Sản phẩm quan tâm</dt><dd>{res.product}</dd></>}
                    </>
                  ) : (
                    <>
                      <dt>Ngày đặt</dt><dd className="gs-num">{res.date}</dd>
                      <dt>Thanh toán</dt><dd>{res.payment}</dd>
                      <dt>Sản phẩm</dt><dd>{res.items?.map((it) => `${it.name} × ${it.qty}`).join('; ')}</dd>
                      <dt>Tổng tiền</dt><dd className="gs-num"><strong>{res.total}</strong></dd>
                    </>
                  )}
                </dl>
                {res.steps && res.steps.length > 0 && (
                  <details><summary>Lịch sử cập nhật</summary>
                    <ul className="gs-small">{res.steps.map((s, i) => <li key={i}>{s.at} · {s.label}</li>)}</ul>
                  </details>
                )}
                <p className="gs-muted gs-small">Vì lý do bảo mật, địa chỉ không hiển thị ở đây. Cần đổi lịch hoặc địa chỉ, vui lòng gọi hotline.</p>
              </article>
            )}
          </div>
        </div>
      </div>

      <aside className="gs-side-card" aria-label="Hướng dẫn tra cứu">
        <h2>Hướng dẫn tra cứu</h2>
        <ul className="gs-trust">
          <li>Mã lịch hẹn có dạng <strong className="gs-num">GS-LH-YYMMDD-XXXX</strong>, cấp ngay sau khi giữ chỗ</li>
          <li>Mã đơn hàng là số đơn hiển thị ở màn hình xác nhận đặt hàng</li>
          <li>Cần nhập đúng số điện thoại đã đăng ký để bảo vệ dữ liệu cá nhân</li>
        </ul>
        <div className="gs-side-sep" />
        <p className="gs-small gs-muted">Cần hỗ trợ đổi lịch hoặc cập nhật giao hàng? Gọi <strong className="gs-num">{hotline || '1900 0000'}</strong> ({hours || 'Thứ Hai – Thứ Bảy, 08:00–17:00'}).</p>
        <a className="gs-btn gs-btn--ghost gs-btn--sm" href={BOOT.urls.booking}>Đặt lịch hẹn mới</a>
      </aside>
    </div>
  );
}

export function mount(el: HTMLElement, props: Props) {
  render(el, <Lookup {...props} />);
}
