/** E-08 ChatWidget: POST /chat (chatbot cục bộ, 0 API key). Góc phải dưới; Esc đóng, trả focus về nút mở. */
import { useEffect, useRef, useState } from 'react';
import { ApiError, gs, post, type Card } from './api';
import { add } from './MiniCart';
import { bodyRoot, createStore, stateOf, StockDot, useDialog, usePresence } from './ui';

interface Link { label: string; url: string }
interface Reply { intent: string; type: string; text: string; products: Card[]; links: Link[]; actions: Link[]; chips: string[]; session: string }
interface Msg { from: 'bot' | 'me'; text: string; r?: Reply }

const STARTERS = ['Bồn cầu dưới 5 triệu còn hàng', 'Giờ mở cửa showroom', 'Chính sách đổi trả', 'Đặt lịch khảo sát tại nhà'];
const S = createStore({ open: false });

function session() {
  let s = sessionStorage.getItem('gs-chat') || '';
  if (!/^[a-f0-9]{32}$/.test(s)) {
    s = [...crypto.getRandomValues(new Uint8Array(16))].map((b) => b.toString(16).padStart(2, '0')).join('');
    sessionStorage.setItem('gs-chat', s);
  }
  return s;
}

function Chat() {
  const { open } = S.use();
  const [msgs, setMsgs] = useState<Msg[]>([{ from: 'bot', text: 'Chào bạn, mình là trợ lý GreenSink. Mình tìm sản phẩm theo giá và tồn kho, giải đáp chính sách, hoặc giúp bạn đặt và tra cứu lịch hẹn.', r: { chips: STARTERS } as Reply }]);
  const [text, setText] = useState('');
  const [busy, setBusy] = useState(false);
  const [adding, setAdding] = useState(0);
  const box = useRef<HTMLDivElement>(null);
  const list = useRef<HTMLOListElement>(null);
  const launcher = document.querySelector<HTMLButtonElement>('[data-chat-open]');
  const close = () => S.set({ open: false });
  useDialog(open, close, box, false);
  const shown = usePresence(open);

  useEffect(() => {
    launcher?.setAttribute('aria-expanded', String(open));
    document.documentElement.classList.toggle('gs-chat-open', open);
  }, [open, launcher]);
  useEffect(() => { list.current?.lastElementChild?.scrollIntoView({ block: 'nearest' }); }, [msgs, busy]);

  const send = async (raw: string) => {
    const m = raw.trim().slice(0, 300);
    if (!m || busy) return;
    setText('');
    setMsgs((x) => [...x, { from: 'me', text: m }]);
    setBusy(true);
    try {
      const r = await gs<Reply>('chat', post({ message: m, session: session() }));
      setMsgs((x) => [...x, { from: 'bot', text: r.text, r }]);
    } catch (e) {
      setMsgs((x) => [...x, { from: 'bot', text: e instanceof ApiError ? e.message : 'Mình đang gặp sự cố kết nối, bạn thử lại sau nhé.' }]);
    } finally { setBusy(false); }
  };
  const addCard = async (c: Card) => { setAdding(c.id); await add([{ id: c.id, quantity: 1 }], `Đã thêm ${c.name} vào giỏ.`); setAdding(0); };

  return (
    <div ref={box} id="gs-chat" className="gs-chat" role="dialog" aria-label="Trợ lý GreenSink" hidden={!shown} data-state={stateOf(open)}>
      <header className="gs-chat__head">
        <div><strong>Trợ lý GreenSink</strong><span className="gs-small">Trả lời tự động · không thu thập dữ liệu nhạy cảm</span></div>
        <button type="button" className="gs-x" onClick={close} aria-label="Đóng trợ lý">×</button>
      </header>
      <ol ref={list} className="gs-chat__log" aria-live="polite">
        {msgs.map((m, i) => (
          <li key={i} className={`gs-msg gs-msg--${m.from}`}>
            {m.text && <p>{m.text}</p>}
            {m.r?.products?.length ? (
              <ul className="gs-chat__cards">
                {m.r.products.map((c) => (
                  <li key={c.id} className="gs-chat__card">
                    {c.image ? <img src={c.image.src} alt="" width={56} height={56} loading="lazy" /> : <span className="gs-tile__noimg" />}
                    <div className="gs:min-w-0 gs:flex-1">
                      <a href={c.url} className="gs-chat__name">{c.name}</a>
                      <span className="gs:flex gs:flex-wrap gs:gap-x-2 gs-small"><strong className="gs-num">{c.priceLabel}</strong><StockDot stock={c.stock} /></span>
                      <span className="gs:flex gs:gap-2 gs:mt-1">
                        <a className="gs-mini" href={c.url}>Xem</a>
                        {c.canAdd
                          ? <button type="button" className="gs-mini gs-mini--fill" disabled={adding === c.id} onClick={() => addCard(c)}>{adding === c.id ? 'Đang thêm…' : 'Thêm vào giỏ'}</button>
                          : c.stock.status !== 'out' && <a className="gs-mini gs-mini--fill" href={c.url}>Chọn màu</a>}
                      </span>
                    </div>
                  </li>
                ))}
              </ul>
            ) : null}
            {[...(m.r?.links || []), ...(m.r?.actions || [])].length > 0 && (
              <p className="gs:flex gs:flex-wrap gs:gap-2">{[...(m.r?.links || []), ...(m.r?.actions || [])].map((l) => <a key={l.url + l.label} className="gs-mini" href={l.url}>{l.label}</a>)}</p>
            )}
            {i === msgs.length - 1 && m.r?.chips?.length ? (
              <p className="gs-chat__chips">{m.r.chips.map((c) => <button key={c} type="button" className="gs-pill" onClick={() => send(c)}>{c}</button>)}</p>
            ) : null}
          </li>
        ))}
        {busy && <li className="gs-msg gs-msg--bot gs-msg--typing"><span className="gs-sr">Đang trả lời</span><i /><i /><i /></li>}
      </ol>
      <form className="gs-chat__form" onSubmit={(e) => { e.preventDefault(); void send(text); }}>
        <label htmlFor="gs-chat-in" className="gs-sr">Nhập câu hỏi</label>
        <input id="gs-chat-in" data-autofocus value={text} onChange={(e) => setText(e.target.value)} maxLength={300} placeholder="Ví dụ: lavabo TOTO dưới 4 triệu" autoComplete="off" />
        <button type="submit" className="gs-btn gs-btn--sm" disabled={busy || !text.trim()}>Gửi</button>
      </form>
    </div>
  );
}

export function toggle() {
  bodyRoot('gs-chat-root', <Chat />);
  S.set({ open: !S.get().open });
}
