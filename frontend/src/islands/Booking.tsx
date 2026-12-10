/** Đặt lịch (/dat-lich/): chọn loại → ngày → khung giờ (còn 0/1/2 chỗ, lý do khóa) → thông tin + đồng ý DLCN. Đợt 7: bố cục 2 cột cân đối trên 1440px + nút cuộn dải ngày. */
import { useEffect, useRef, useState } from 'react';
import { ApiError, BOOT, gs, post, qs } from './api';
import { render } from './ui';

type Type = 'showroom' | 'home_survey';
interface Day { date: string; lock: string | null; reason: string | null; left: number }
interface Cal { today: string; days: Day[]; districts: string[] }
interface Slot { time: string; end: string; left: number; capacity: number; lock: string | null; reason: string | null }
interface Props { policy: string; hotline: string; address?: string; hours?: string }

const TYPES: Record<Type, [string, string]> = {
  showroom: ['Xem mẫu tại showroom', '60 phút · 8 khung giờ mỗi ngày'],
  home_survey: ['Khảo sát tại nhà', '120 phút · nội thành TP.HCM'],
};
const WD = ['CN', 'T2', 'T3', 'T4', 'T5', 'T6', 'T7'];
const dayLabel = (d: string) => { const x = new Date(`${d}T00:00:00`); return [WD[x.getDay()], `${x.getDate()}/${x.getMonth() + 1}`]; };
const seats = (s: Slot) => (s.lock && s.lock !== 'full' ? s.reason || 'Không nhận lịch' : s.left === 0 ? 'Hết chỗ (0/2)' : `Còn ${s.left}/${s.capacity} chỗ`);

function Booking({ policy, hotline, address, hours }: Props) {
  const q = new URLSearchParams(location.search);
  const [type, setType] = useState<Type>(q.get('type') === 'home_survey' ? 'home_survey' : 'showroom');
  const [cal, setCal] = useState<Cal | null>(null);
  const [date, setDate] = useState(q.get('date') || '');
  const [slots, setSlots] = useState<Slot[] | null>(null);
  const [slot, setSlot] = useState('');
  const [f, setF] = useState({ name: '', phone: '', email: '', address: '', district: '', note: q.get('note') || '', consent: false, website: '' });
  const [errors, setErrors] = useState<Record<string, string>>({});
  const [msg, setMsg] = useState('');
  const [busy, setBusy] = useState(false);
  const [done, setDone] = useState<{ code: string; lookup: string } | null>(null);
  const formRef = useRef<HTMLFormElement>(null);
  const doneRef = useRef<HTMLDivElement>(null);
  const daysRef = useRef<HTMLDivElement>(null);
  const product = Number(q.get('product_id')) || 0;

  const loadCal = (t: Type) => gs<Cal>(`calendar?${qs({ type: t })}`).then((c) => {
    setCal(c);
    setDate((d) => (c.days.some((x) => x.date === d && !x.lock) ? d : c.days.find((x) => !x.lock)?.date || ''));
  }).catch((e) => setMsg(e.message));
  const loadSlots = (t: Type, d: string) => gs<{ slots: Slot[] }>(`slots?${qs({ type: t, date: d })}`).then((r) => setSlots(r.slots)).catch((e) => setMsg(e.message));

  useEffect(() => { void loadCal(type); setSlot(''); }, [type]);
  useEffect(() => { if (date) { setSlots(null); setSlot(''); void loadSlots(type, date); } }, [type, date]);
  useEffect(() => { if (done) doneRef.current?.focus(); }, [done]);

  const set = (k: keyof typeof f) => (e: React.ChangeEvent<HTMLInputElement | HTMLTextAreaElement | HTMLSelectElement>) =>
    setF({ ...f, [k]: e.target.type === 'checkbox' ? (e.target as HTMLInputElement).checked : e.target.value });

  const scrollDays = (dir: number) => daysRef.current?.scrollBy({ left: dir * 240, behavior: 'smooth' });

  const submit = async (e: React.FormEvent) => {
    e.preventDefault();
    setMsg(''); setErrors({});
    const local: Record<string, string> = {};
    if (!slot) local.slot = 'Chọn khung giờ còn chỗ.';
    if (f.name.trim().length < 2) local.name = 'Nhập họ tên.';
    if (!/^(0|\+?84)\d{9}$/.test(f.phone.replace(/[\s.\-()]/g, ''))) local.phone = 'Số điện thoại gồm 10 số, bắt đầu bằng 0.';
    if (type === 'home_survey' && f.address.trim().length < 6) local.address = 'Nhập địa chỉ khảo sát.';
    if (type === 'home_survey' && !f.district) local.district = 'Chọn quận.';
    if (!f.consent) local.consent = 'Cần đồng ý xử lý dữ liệu cá nhân để đặt lịch.';
    if (Object.keys(local).length) { setErrors(local); focusFirst(local); return; }
    setBusy(true);
    try {
      const r = await gs<{ ok: boolean; code: string; lookup: string }>('appointments', post({ type, date, slot, ...f, product_id: product || undefined }));
      setDone({ code: r.code, lookup: r.lookup });
    } catch (err) {
      const ex = err as ApiError;
      const fe = ex.data?.data?.errors || ex.data?.errors || {};
      setErrors(fe); setMsg(ex.message); focusFirst(fe);
      if (ex.status === 409) void loadSlots(type, date);
    } finally { setBusy(false); }
  };
  const focusFirst = (errs: Record<string, string>) => {
    const k = Object.keys(errs)[0];
    if (k) requestAnimationFrame(() => formRef.current?.querySelector<HTMLElement>(`[name="${k}"]`)?.focus());
  };
  const err = (k: string) => errors[k] ? <span id={`gs-b-${k}-e`} className="gs-field__err">{errors[k]}</span> : null;
  const aria = (k: string) => ({ 'aria-invalid': !!errors[k] || undefined, 'aria-describedby': errors[k] ? `gs-b-${k}-e` : undefined });

  const pickedSlot = slots?.find((s) => s.time === slot);
  const aside = (
    <aside className="gs-side-card" aria-label="Thông tin lịch hẹn và showroom">
      <h2>Tóm tắt lịch hẹn</h2>
      <dl className="gs-side-dl">
        <div><dt>Hình thức</dt><dd>{TYPES[type][0]}</dd></div>
        <div><dt>Ngày hẹn</dt><dd className="gs-num">{date ? dayLabel(date).join(' · ') : 'Chưa chọn'}</dd></div>
        <div><dt>Khung giờ</dt><dd className="gs-num">{pickedSlot ? `${pickedSlot.time}–${pickedSlot.end}` : 'Chưa chọn'}</dd></div>
      </dl>
      <div className="gs-side-sep" />
      <p className="gs-side-title">Showroom GreenSink</p>
      <p className="gs-small gs-muted">{address || 'Showroom GreenSink, TP. Hồ Chí Minh'}</p>
      <p className="gs-small gs-muted">{hours || 'Thứ Hai đến Thứ Bảy, 08:00 đến 17:00'}</p>
      <ul className="gs-trust">
        <li>Mỗi khung nhận tối đa 2 khách để tư vấn riêng</li>
        <li>Đặt trước tối đa 30 ngày, nghỉ Chủ nhật</li>
        <li>Hỗ trợ nhanh: <strong className="gs-num">{hotline}</strong></li>
      </ul>
    </aside>
  );

  if (done) {
    const d = cal?.days.find((x) => x.date === date);
    return (
      <div className="gs-book-layout">
        <div ref={doneRef} tabIndex={-1} className="gs-done" role="status">
          <p className="gs-eyebrow">Đã giữ chỗ</p>
          <h2>Mã lịch hẹn: <span className="gs-num">{done.code}</span></h2>
          <p>{TYPES[type][0]} · {d ? dayLabel(d.date).join(' ') : date} · {slot}. Nhân viên sẽ gọi số {f.phone} để xác nhận trong giờ làm việc.</p>
          <p className="gs-muted">Lưu lại mã này để tra cứu hoặc báo khi đến showroom.</p>
          <div className="gs:flex gs:flex-wrap gs:gap-2">
            <a className="gs-btn" href={done.lookup}>Tra cứu lịch hẹn</a>
            <a className="gs-btn gs-btn--ghost" href={BOOT.urls.shop}>Tiếp tục xem sản phẩm</a>
          </div>
        </div>
        {aside}
      </div>
    );
  }

  return (
    <div className="gs-book-layout">
      <form ref={formRef} className="gs-book" onSubmit={submit} noValidate>
        <fieldset className="gs-book__step">
          <legend><span className="gs-step">1</span> Loại lịch hẹn</legend>
          <div className="gs-book__types">
            {(Object.keys(TYPES) as Type[]).map((t) => (
              <label key={t} className="gs-radio-card">
                <input type="radio" name="type" value={t} checked={type === t} onChange={() => setType(t)} />
                <span><strong>{TYPES[t][0]}</strong><span className="gs-muted gs-small">{TYPES[t][1]}</span></span>
              </label>
            ))}
          </div>
        </fieldset>

        <fieldset className="gs-book__step">
          <div className="gs-book__dayhead">
            <legend><span className="gs-step">2</span> Ngày</legend>
            {cal && (
              <div className="gs-days-nav" aria-label="Cuộn danh sách ngày">
                <button type="button" className="gs-days-btn" onClick={() => scrollDays(-1)} aria-label="Xem ngày trước">‹</button>
                <button type="button" className="gs-days-btn" onClick={() => scrollDays(1)} aria-label="Xem ngày tiếp theo">›</button>
              </div>
            )}
          </div>
          {!cal ? <p className="gs-muted">Đang tải lịch…</p> : (
            <div className="gs-days-wrap">
              <div ref={daysRef} className="gs-days" role="radiogroup" aria-label="Chọn ngày">
                {cal.days.map((d) => {
                  const [wd, dm] = dayLabel(d.date);
                  return (
                    <button key={d.date} type="button" role="radio" aria-checked={date === d.date} disabled={!!d.lock} className="gs-day"
                      title={d.reason || `Còn ${d.left} chỗ`} onClick={() => setDate(d.date)}>
                      <span className="gs-small">{wd}</span><strong className="gs-num">{dm}</strong>
                      <span className="gs-day__left">{d.lock ? (d.lock === 'sunday' ? 'Nghỉ' : 'Kín') : `${d.left} chỗ`}</span>
                    </button>
                  );
                })}
              </div>
            </div>
          )}
          <p className="gs-muted gs-small">Nhận đặt trước tối đa 30 ngày. Kéo ngang hoặc bấm mũi tên để xem thêm ngày; Showroom nghỉ Chủ nhật.</p>
        </fieldset>

        <fieldset className="gs-book__step">
          <legend><span className="gs-step">3</span> Khung giờ</legend>
          {!date ? <p className="gs-muted">Chọn ngày trước.</p> : !slots ? <p className="gs-muted">Đang tải khung giờ…</p> : (
            <div className="gs-slotgrid" role="radiogroup" aria-label="Chọn khung giờ" aria-describedby={errors.slot ? 'gs-b-slot-e' : undefined}>
              {slots.map((s) => (
                <button key={s.time} type="button" role="radio" name="slot" aria-checked={slot === s.time} disabled={!!s.lock}
                  className={`gs-slot gs-slot--${s.lock ? 'off' : s.left === 1 ? 'one' : 'two'}`} onClick={() => setSlot(s.time)}>
                  <strong className="gs-num">{s.time}–{s.end}</strong>
                  <span className="gs-small">{seats(s)}</span>
                </button>
              ))}
            </div>
          )}
          {err('slot')}
        </fieldset>

        <fieldset className="gs-book__step">
          <legend><span className="gs-step">4</span> Thông tin liên hệ</legend>
          <div className="gs-fields">
            <label className="gs-field">Họ tên *<input name="name" autoComplete="name" value={f.name} onChange={set('name')} maxLength={120} required {...aria('name')} />{err('name')}</label>
            <label className="gs-field">Số điện thoại *<input name="phone" type="tel" inputMode="tel" autoComplete="tel" value={f.phone} onChange={set('phone')} required {...aria('phone')} />{err('phone')}</label>
            <label className="gs-field">Email (nhận xác nhận)<input name="email" type="email" autoComplete="email" value={f.email} onChange={set('email')} {...aria('email')} />{err('email')}</label>
            {type === 'home_survey' && (
              <>
                <label className="gs-field">Quận *
                  <select name="district" value={f.district} onChange={set('district')} required {...aria('district')}>
                    <option value="">Chọn quận</option>
                    {cal?.districts.map((d) => <option key={d}>{d}</option>)}
                  </select>{err('district')}
                </label>
                <label className="gs-field gs-field--wide">Địa chỉ khảo sát *<input name="address" autoComplete="street-address" value={f.address} onChange={set('address')} maxLength={255} required {...aria('address')} />{err('address')}</label>
              </>
            )}
            <label className="gs-field gs-field--wide">Ghi chú<textarea name="note" rows={3} maxLength={1000} value={f.note} onChange={set('note')} {...aria('note')} />{err('note')}</label>
            <label className="gs-hp" aria-hidden="true">Website<input name="website" tabIndex={-1} autoComplete="off" value={f.website} onChange={set('website')} /></label>
          </div>
          <label className="gs-check gs-consent">
            <input type="checkbox" name="consent" checked={f.consent} onChange={set('consent')} required {...aria('consent')} />
            <span>Tôi đồng ý để GreenSink xử lý dữ liệu cá nhân nhằm liên hệ xác nhận lịch hẹn theo <a href={policy} target="_blank" rel="noopener">Chính sách bảo vệ dữ liệu cá nhân</a>. *</span>
          </label>
          {err('consent')}
        </fieldset>

        {msg && <p className="gs-note gs-note--err" role="alert">{msg}</p>}
        <div className="gs:flex gs:flex-wrap gs:items-center gs:gap-4">
          <button type="submit" className="gs-btn" disabled={busy}>{busy ? 'Đang giữ chỗ…' : 'Xác nhận đặt lịch'}</button>
          <span className="gs-muted gs-small">Cần hỗ trợ? Gọi {hotline}.</span>
        </div>
      </form>
      {aside}
    </div>
  );
}

export function mount(el: HTMLElement, props: Props) {
  render(el, <Booking {...props} />);
}
