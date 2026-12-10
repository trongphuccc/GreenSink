import { createStore, type StudioState } from './lib/store';
import { has3D, onVisible, webgl2, whenIdle } from './lib/caps';
import type { ModelRef } from './lib/types';

/**
 * Product Studio 360° + Lightbox phóng to ảnh nhẹ (thuần <dialog>, 0 thư viện ngoài):
 * điều khiển là HTML thật do PHP in ra; swatch ↔ form biến thể Woo đồng bộ hai chiều; canvas 3D tải lazy.
 */
export function initProduct(fig: HTMLElement) {
  const cfg = JSON.parse(fig.dataset.cfg || '{}') as ModelRef & { title: string };
  const form = document.querySelector<HTMLFormElement>('form.variations_form');
  const select = form?.querySelector<HTMLSelectElement>('select[name="attribute_pa_hoan-thien"]') ?? null;
  const store = createStore<StudioState>({
    finish: select?.value || cfg.finish,
    preset: 'q34',
    presetTick: 0,
    dims: false,
    rotate: 0,
    lid: 0,
  });

  const swatches = [...document.querySelectorAll<HTMLButtonElement>('[data-finish]')];
  const finLabel = fig.querySelector<HTMLElement>('[data-finish-label]');
  const markSwatch = (slug: string) => {
    swatches.forEach((b) => {
      const hit = b.dataset.finish === slug;
      b.setAttribute('aria-pressed', String(hit));
      if (hit && finLabel && b.dataset.finishName) finLabel.textContent = b.dataset.finishName;
    });
  };
  markSwatch(store.get().finish);

  // Swatch → <select> Woo (jQuery change để Woo tính lại giá/tồn kho thật).
  swatches.forEach((b) =>
    b.addEventListener('click', () => {
      const slug = b.dataset.finish!;
      store.set({ finish: slug });
      markSwatch(slug);
      if (select && select.value !== slug) {
        if (window.jQuery) window.jQuery(select).val(slug).trigger('change');
        else { select.value = slug; select.dispatchEvent(new Event('change', { bubbles: true })); }
      }
    }),
  );
  // Form Woo → vật liệu 3D + nhãn hoàn thiện.
  if (form && window.jQuery) {
    window.jQuery(form).on('found_variation', (_e: unknown, v: { attributes: Record<string, string> }) => {
      const slug = v.attributes['attribute_pa_hoan-thien'];
      if (slug) { store.set({ finish: slug }); markSwatch(slug); }
    });
    window.jQuery(form).on('change', 'select[name="attribute_pa_hoan-thien"]', (e: { target: HTMLSelectElement }) => {
      if (e.target.value) { store.set({ finish: e.target.value }); markSwatch(e.target.value); }
    });
  }

  // Lightbox phóng to ảnh thật thuần <dialog> (hữu ích cho toàn bộ 26 SP, đặc biệt 17 SP chỉ xem ảnh).
  const zoomBtn = fig.querySelector<HTMLButtonElement>('[data-zoom]');
  const poster = fig.querySelector<HTMLImageElement>('.gs-studio__poster');
  if (zoomBtn) {
    let lb: HTMLDialogElement | null = null;
    const openLightbox = () => {
      if (fig.classList.contains('mode-3d')) return;
      if (!lb) {
        lb = document.createElement('dialog');
        lb.className = 'gs-scope gs-lightbox';
        lb.innerHTML = `
          <div class="gs-lightbox__bar">
            <p class="gs-lightbox__title"></p>
            <button type="button" class="gs-x" data-lb-close aria-label="Đóng phóng to ảnh">×</button>
          </div>
          <div class="gs-lightbox__body"><img alt="" decoding="async"></div>`;
        document.body.appendChild(lb);
        lb.querySelector('[data-lb-close]')!.addEventListener('click', () => lb!.close());
        lb.addEventListener('click', (e) => { if (e.target === lb) lb!.close(); });
      }
      lb.querySelector('.gs-lightbox__title')!.textContent = cfg.title || '';
      const im = lb.querySelector<HTMLImageElement>('img')!;
      im.src = zoomBtn.dataset.zoom || poster?.currentSrc || '';
      im.alt = cfg.title || '';
      lb.showModal();
    };
    zoomBtn.addEventListener('click', openLightbox);
    poster?.addEventListener('click', openLightbox);
  }

  // Góc camera nhanh + khung kích thước.
  const presets = [...fig.querySelectorAll<HTMLButtonElement>('[data-preset]')];
  presets.forEach((b) =>
    b.addEventListener('click', () => {
      store.set({ preset: b.dataset.preset as StudioState['preset'], presetTick: store.get().presetTick + 1 });
      presets.forEach((x) => x.setAttribute('aria-pressed', String(x === b)));
    }),
  );
  const dimsBtn = fig.querySelector<HTMLButtonElement>('[data-dims]');
  dimsBtn?.addEventListener('click', () => {
    const on = !store.get().dims;
    store.set({ dims: on });
    dimsBtn.setAttribute('aria-pressed', String(on));
    fig.classList.toggle('show-dims', on);
  });

  // Nắp bồn cầu: Đóng nắp → Mở nắp → Mở bệ (nút HTML thật → bàn phím Tab/Enter/Space).
  const lids = [...fig.querySelectorAll<HTMLButtonElement>('[data-lid]')];
  lids.forEach((b) =>
    b.addEventListener('click', () => {
      store.set({ lid: Number(b.dataset.lid) as StudioState['lid'] });
      lids.forEach((x) => x.setAttribute('aria-pressed', String(x === b)));
    }),
  );

  // Nền sáng ↔ tối cho sân khấu 3D (toggle aria-pressed).
  const bgBtn = fig.querySelector<HTMLButtonElement>('[data-bg]');
  bgBtn?.addEventListener('click', () => {
    const on = !store.get().dark;
    store.set({ dark: on });
    bgBtn.setAttribute('aria-pressed', String(on));
    fig.classList.toggle('is-dark', on);
  });

  const host = fig.querySelector<HTMLElement>('.gs-studio__canvas');
  host?.addEventListener('keydown', (e) => {
    if (e.key === 'ArrowLeft' || e.key === 'ArrowRight') {
      e.preventDefault();
      store.set({ rotate: store.get().rotate + (e.key === 'ArrowLeft' ? -1 : 1) });
    }
  });

  let started = false;
  const load = () => import('./three/mount');
  const start = async () => {
    if (started || !host) return;
    started = true;
    if (!webgl2()) { fig.classList.add('no-webgl'); return; }
    fig.classList.add('is-loading');
    const { mountStudio } = await load();
    let unmount: (() => void) | null = null;
    unmount = mountStudio(host, cfg, store, () => {
      fig.classList.remove('is-loading');
      fig.classList.add('is-3d-ready');
    }, () => {
      fig.classList.remove('is-3d-ready', 'is-loading');
      fig.classList.add('no-webgl');
      unmount?.();
    }, `Mô hình 3D xoay 360° của ${cfg.title}`);
  };

  // Tab Ảnh sản phẩm (mặc định, ảnh = phần tử LCP) ↔ Mô hình 3D 360° (bấm mới tải canvas).
  const tabs = [...fig.querySelectorAll<HTMLButtonElement>('[data-mode]')];
  const setMode = (mode: string, focus = false) => {
    fig.classList.toggle('mode-3d', mode === '3d');
    tabs.forEach((t) => {
      const on = t.dataset.mode === mode;
      t.setAttribute('aria-selected', String(on));
      t.tabIndex = on ? 0 : -1;
      if (on && focus) t.focus();
    });
    if (mode === '3d') start();
  };
  tabs.forEach((t, i) => {
    t.addEventListener('click', () => setMode(t.dataset.mode!));
    t.addEventListener('keydown', (e) => {
      if (e.key !== 'ArrowLeft' && e.key !== 'ArrowRight') return;
      e.preventDefault();
      setMode(tabs[(i + 1) % tabs.length].dataset.mode!, true);
    });
  });
  fig.querySelectorAll('[data-preset], [data-dims], [data-lid], [data-bg]').forEach((b) => b.addEventListener('click', () => setMode('3d')));
  if (has3D() && host) whenIdle(() => onVisible(fig, () => void load()));
}
