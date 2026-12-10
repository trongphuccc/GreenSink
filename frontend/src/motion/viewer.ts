import { createStore, type StudioState } from '../lib/store';
import { webgl2 } from '../lib/caps';
import type { ModelRef } from '../lib/types';

/** Modal "Xem 3D 360°": <dialog> gốc lo focus trap + Esc; canvas tải khi mở, gỡ khi đóng. Đợt 7: bo góc 20px + nút điều khiển nhanh. */
let dialog: HTMLDialogElement | null = null;

export function openViewer(cfg: ModelRef, title: string) {
  if (!dialog) {
    dialog = document.createElement('dialog');
    dialog.className = 'gs-scope gs-viewer';
    dialog.innerHTML = `
      <div class="gs-viewer__bar">
        <p class="gs-viewer__title"></p>
        <button type="button" class="gs-x" data-close aria-label="Đóng xem 3D">×</button>
      </div>
      <div class="gs-viewer__canvas" tabindex="0"></div>
      <div class="gs-viewer__tools"></div>
      <p class="gs-viewer__hint">Mô hình 3D đại diện theo chủng loại · Kích thước mô phỏng đúng thông số kỹ thuật (mm). Kéo để xoay 360°, chụm hai ngón để phóng to.</p>`;
    document.body.appendChild(dialog);
    dialog.querySelector('[data-close]')!.addEventListener('click', () => dialog!.close());
    // Bấm vào nền tối bên ngoài khung dialog để đóng nhanh.
    dialog.addEventListener('click', (e) => { if (e.target === dialog) dialog!.close(); });
  }
  const d = dialog;
  d.classList.remove('is-dark');
  d.querySelector('.gs-viewer__title')!.textContent = title;
  const host = d.querySelector<HTMLElement>('.gs-viewer__canvas')!;
  const tools = d.querySelector<HTMLElement>('.gs-viewer__tools')!;
  const isToilet = cfg.model.startsWith('bon-cau');
  tools.innerHTML = `
    <div class="gs-seg" role="group" aria-label="Góc nhìn nhanh">
      <button type="button" data-v-preset="front" aria-pressed="false">Chính diện</button>
      <button type="button" data-v-preset="q34" aria-pressed="true">3/4</button>
    </div>
    ${isToilet ? `
    <div class="gs-seg" role="group" aria-label="Nắp bồn cầu">
      <button type="button" data-v-lid="0" aria-pressed="true">Đóng nắp</button>
      <button type="button" data-v-lid="1" aria-pressed="false">Mở nắp</button>
      <button type="button" data-v-lid="2" aria-pressed="false">Mở bệ</button>
    </div>` : ''}
    <button type="button" class="gs-chip" data-v-bg aria-pressed="false">
      <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 3a9 9 0 0 0 0 18Z" fill="currentColor"/></svg>
      Nền tối
    </button>`;
  d.showModal();

  if (!webgl2()) {
    tools.innerHTML = '';
    host.innerHTML = '<p class="gs-viewer__hint">Thiết bị này chưa hỗ trợ WebGL 2, vui lòng xem ảnh sản phẩm.</p>';
    return;
  }

  const store = createStore<StudioState>({ finish: cfg.finish, preset: 'q34', presetTick: 0, dims: false, rotate: 0, lid: 0, dark: false });
  const presets = [...tools.querySelectorAll<HTMLButtonElement>('[data-v-preset]')];
  presets.forEach((b) =>
    b.addEventListener('click', () => {
      store.set({ preset: b.dataset.vPreset as StudioState['preset'], presetTick: store.get().presetTick + 1 });
      presets.forEach((x) => x.setAttribute('aria-pressed', String(x === b)));
    }),
  );
  const lids = [...tools.querySelectorAll<HTMLButtonElement>('[data-v-lid]')];
  lids.forEach((b) =>
    b.addEventListener('click', () => {
      store.set({ lid: Number(b.dataset.vLid) as StudioState['lid'] });
      lids.forEach((x) => x.setAttribute('aria-pressed', String(x === b)));
    }),
  );
  const bgBtn = tools.querySelector<HTMLButtonElement>('[data-v-bg]');
  bgBtn?.addEventListener('click', () => {
    const on = !store.get().dark;
    store.set({ dark: on });
    bgBtn.setAttribute('aria-pressed', String(on));
    d.classList.toggle('is-dark', on);
  });

  let unmount: (() => void) | null = null;
  import('../three/mount').then(({ mountStudio }) => {
    if (!d.open) return;
    unmount = mountStudio(
      host, cfg, store,
      () => { host.classList.add('is-ready'); if (cfg.dims) setTimeout(() => store.set({ dims: true }), 0); },
      () => d.close(),
      `Mô hình 3D ${title}`,
    );
  });
  d.addEventListener('close', () => {
    host.classList.remove('is-ready');
    d.classList.remove('is-dark');
    if (!unmount) return host.replaceChildren();
    const done = unmount;
    unmount = null;
    store.set({ dims: false });
    setTimeout(done, 60);
  }, { once: true });
}
