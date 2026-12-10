import gsap from 'gsap';
import { ScrollTrigger } from 'gsap/ScrollTrigger';
import Lenis from 'lenis';
import { finePointer, reducedMotion, vnd } from '../lib/caps';
import { PEAK_ARRIVALS } from '../lib/peak';
import { openViewer } from './viewer';

gsap.registerPlugin(ScrollTrigger);

/**
 * Trang chủ Đợt 5 – Sân khấu 3D bằng ảnh thật (CSS 3D), KHÔNG tải Three.js khi vào trang.
 * Desktop (≥ 768px, không reduced-motion): Lenis + ScrollTrigger scrub dựng chuyển cảnh showroom cho từng chương,
 * Hero nghiêng ±6° theo chuột, Peak ghim và cộng dồn sổ dự toán. Mobile / reduced-motion: bố cục tĩnh, đủ nội dung.
 * Chỉ animate transform/opacity. Độ sâu tĩnh của từng lớp là CSS `translate: 0 0 var(--z)`; GSAP gộp `translate` vào
 * transform khi tween lần đầu, nên mọi tween `z` ở đây đều tính TƯƠNG ĐỐI theo --z (hàm zAt) để giữ đúng thứ tự chiều sâu.
 */
const zAt = (el: Element) => parseFloat(getComputedStyle(el).getPropertyValue('--z')) || 0;

export function initHome(root: HTMLElement) {
  const chapters = window.GS_BOOT?.home?.chapters ?? [];

  // "Xem 3D 360°": modal xoay mô hình thật, mọi thiết bị.
  root.querySelectorAll<HTMLButtonElement>('[data-view3d]').forEach((b) =>
    b.addEventListener('click', () => {
      const cfg = chapters[Number(b.dataset.view3d)];
      if (cfg) openViewer(cfg, b.dataset.title || '');
    }),
  );

  // Peak: di chuột / focus vào dòng sổ dự toán ↔ thẻ ảnh thật tương ứng nổi lên theo chiều sâu (mọi chế độ).
  const peak = root.querySelector<HTMLElement>('.gs-peak');
  const ledger = root.querySelector<HTMLElement>('.gs-ledger');
  const pins = [...root.querySelectorAll<HTMLElement>('.gs-pin')];
  const rows = [...root.querySelectorAll<HTMLElement>('.gs-ledger li[data-pin]')];
  const totalEl = ledger?.querySelector<HTMLElement>('[data-total]');
  let hover: string | null = null;
  let auto: string | null = null;
  const focus = () => {
    const k = hover ?? auto;
    pins.forEach((p) => p.classList.toggle('is-focus', p.dataset.pin === k));
    rows.forEach((r) => r.classList.toggle('is-focus', r.dataset.pin === k));
  };
  [...pins, ...rows].forEach((el) => {
    const on = () => { hover = el.dataset.pin ?? null; focus(); };
    const off = () => { hover = null; focus(); };
    el.addEventListener('pointerenter', on);
    el.addEventListener('pointerleave', off);
    el.addEventListener('focusin', on);
    el.addEventListener('focusout', off);
  });

  if (reducedMotion() || !window.matchMedia('(min-width: 768px)').matches) return;

  // Lenis chỉ cho chuột/trackpad; cảm ứng dùng cuộn gốc.
  let lenis: Lenis | null = null;
  if (finePointer()) {
    lenis = new Lenis({ lerp: 0.1, wheelMultiplier: 0.9 });
    lenis.on('scroll', ScrollTrigger.update);
    gsap.ticker.add((t) => lenis!.raf(t * 1000));
    gsap.ticker.lagSmoothing(0);
  }

  // Hero: cả sân khấu nghiêng ±6° theo chuột; các lớp ở translateZ khác nhau tự lệch pha → chiều sâu thật.
  const hero = root.querySelector<HTMLElement>('.gs-scene--hero');
  const heroSec = hero?.closest<HTMLElement>('section');
  if (hero && heroSec) {
    const rig = hero.querySelector<HTMLElement>('.gs-scene__rig')!;
    const tags = hero.querySelectorAll<HTMLElement>('.gs-tag');
    if (finePointer()) {
      const rx = gsap.quickTo(rig, 'rotationX', { duration: 0.9, ease: 'power3.out' });
      const ry = gsap.quickTo(rig, 'rotationY', { duration: 0.9, ease: 'power3.out' });
      const clamp = gsap.utils.clamp(-1, 1);
      heroSec.addEventListener('pointermove', (e) => {
        if (e.pointerType !== 'mouse') return;
        const r = hero.getBoundingClientRect();
        rx(-clamp(((e.clientY - r.top) / r.height) * 2 - 1) * 6);
        ry(clamp(((e.clientX - r.left) / r.width) * 2 - 1) * 6);
      }, { passive: true });
      heroSec.addEventListener('pointerleave', () => { rx(0); ry(0); });
    }
    // Thẻ thông số tách khỏi mặt phẳng lúc vào trang (ảnh Hero – phần tử LCP – không bị ẩn).
    gsap.from(tags, { z: -120, opacity: 0, duration: 1, stagger: 0.12, ease: 'power3.out', delay: 0.15 });
    // Cuộn rời Hero: các lớp tách xa nhau theo chiều sâu.
    gsap.timeline({ defaults: { ease: 'none' }, scrollTrigger: { trigger: heroSec, start: 'top top', end: 'bottom top', scrub: 0.6 } })
      .to(hero.querySelector('.gs-scene__obj'), { yPercent: -6, z: '+=40' }, 0)
      .to(tags, { y: -48, stagger: 0.04 }, 0) // chỉ y: z đang thuộc tween giới thiệu ở trên
      .to(hero.querySelector('.gs-scene__wall'), { z: '-=120', y: 30 }, 0);
  }

  // 4 chương: ảnh thật vào khung như bước vào showroom (rotateY/translateZ/scale), parallax giữa ảnh chính,
  // ảnh phụ, thẻ thông số và bóng sàn; rời khung thì xoay nhẹ chiều ngược lại.
  root.querySelectorAll<HTMLElement>('[data-scene]').forEach((scene) => {
    const dir = Number(scene.dataset.dir) || 1;
    const rig = scene.querySelector<HTMLElement>('.gs-scene__rig')!;
    const q = (s: string) => scene.querySelectorAll<HTMLElement>(s);
    gsap.timeline({ defaults: { ease: 'none' }, scrollTrigger: { trigger: scene, start: 'top bottom', end: 'bottom top', scrub: 0.6 } })
      .fromTo(rig, { rotationY: dir * 24, rotationX: 9, z: -240, scale: 0.94 }, { rotationY: 0, rotationX: 0, z: 0, scale: 1, duration: 0.45, ease: 'power2.out' }, 0)
      .to(rig, { rotationY: -dir * 8, rotationX: -4, z: -80, duration: 0.4, ease: 'power1.in' }, 0.6)
      // opacity đặt trên lớp lá (không trên rig): opacity < 1 ở phần tử preserve-3d sẽ làm phẳng cả cảnh.
      .fromTo(q('.gs-scene__wall, .gs-scene__layer'), { opacity: 0 }, { opacity: 1, duration: 0.3, stagger: 0.04 }, 0)
      .fromTo(q('.gs-scene__main'), { y: 56 }, { y: -48, duration: 1 }, 0)
      .fromTo(q('.gs-scene__sub'), { z: (_: number, t: Element) => zAt(t) - 110, x: -dir * 28 }, { z: (_: number, t: Element) => zAt(t) + 60, x: dir * 18, duration: 1 }, 0)
      .fromTo(q('.gs-tag'), { z: (_: number, t: Element) => zAt(t) - 140, y: 28, opacity: 0 }, { z: (_: number, t: Element) => zAt(t) + 30, y: -22, opacity: 1, duration: 0.45, stagger: 0.08 }, 0.08)
      .fromTo(q('.gs-scene__floor'), { scaleX: 0.55, opacity: 0.15 }, { scaleX: 1, opacity: 1, duration: 0.45 }, 0);
  });

  // Peak "Trọn bộ": khung showroom ngả về thẳng khi tới; sau đó ghim (CSS sticky) và 4 thẻ ảnh thật bay vào lần lượt.
  if (peak && rows.length) {
    const room = peak.querySelector<HTMLElement>('.gs-room__rig');
    if (room) {
      gsap.fromTo(room, { rotationX: 14, z: -140 }, { rotationX: 0, z: 0, ease: 'none', scrollTrigger: { trigger: peak, start: 'top bottom', end: 'top top', scrub: 0.6 } });
    }
    peak.classList.add('is-live');
    let shown = -1;
    const set = (p: number) => {
      const n = PEAK_ARRIVALS.filter(([, end]) => p >= end).length;
      if (n === shown) return;
      shown = n;
      let sum = 0;
      const on = new Set<string>();
      rows.forEach((r, i) => {
        const hit = i < n;
        r.classList.toggle('is-on', hit);
        if (hit) { sum += Number(r.dataset.price); on.add(r.dataset.pin!); }
      });
      pins.forEach((pin) => pin.classList.toggle('is-on', on.has(pin.dataset.pin!)));
      if (totalEl) totalEl.textContent = vnd(sum);
      ledger?.classList.toggle('is-complete', n === rows.length);
      // Món vừa tới nổi bật theo chiều sâu; đủ bộ thì trả về trạng thái tĩnh.
      auto = n && n < rows.length ? rows[n - 1].dataset.pin ?? null : null;
      focus();
    };
    set(0);
    ScrollTrigger.create({ trigger: peak, start: 'top top', end: 'bottom bottom', onUpdate: (st) => set(st.progress), onRefresh: (st) => set(st.progress) });
  }

  // Chữ trong mỗi chương: hiện dần khi vào khung (Hero giữ nguyên để không nháy chữ LCP).
  root.querySelectorAll<HTMLElement>('.gs-ch, .gs-peak').forEach((s) => {
    const items = s.querySelectorAll('.gs-reveal');
    if (items.length) gsap.from(items, { opacity: 0, y: 24, duration: 0.7, stagger: 0.08, ease: 'power3.out', scrollTrigger: { trigger: s, start: 'top 72%', once: true } });
  });

  // Nav chỉ mục vật thể: nhảy tới chương.
  document.querySelectorAll<HTMLAnchorElement>('a[href^="#"][data-jump]').forEach((a) =>
    a.addEventListener('click', (e) => {
      const t = document.querySelector<HTMLElement>(a.getAttribute('href')!);
      if (!t) return;
      e.preventDefault();
      if (lenis) lenis.scrollTo(t, { offset: -64 });
      else t.scrollIntoView({ behavior: 'smooth' });
    }),
  );
}
