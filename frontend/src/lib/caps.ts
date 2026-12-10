/** Khả năng thiết bị (boot.js đã gắn class lên <html> trước khi vẽ để không giật layout). */
const html = document.documentElement;
export const has3D = () => html.classList.contains('gs-3d');
export const reducedMotion = () => html.classList.contains('gs-rm');
export const finePointer = () => window.matchMedia('(pointer: fine)').matches;

export function webgl2(): boolean {
  try {
    const c = document.createElement('canvas');
    return !!c.getContext('webgl2');
  } catch {
    return false;
  }
}

/** Sau load + lúc rảnh. */
export function whenIdle(fn: () => void) {
  const go = () => ('requestIdleCallback' in window ? requestIdleCallback(fn, { timeout: 2500 }) : setTimeout(fn, 600));
  if (document.readyState === 'complete') go();
  else window.addEventListener('load', go, { once: true });
}

export function onVisible(el: Element, fn: () => void) {
  const io = new IntersectionObserver((entries) => {
    if (entries.some((e) => e.isIntersecting)) {
      io.disconnect();
      fn();
    }
  }, { rootMargin: '200px' });
  io.observe(el);
}

export const vnd = (n: number) => `${Math.round(n).toLocaleString('vi-VN')} ₫`;
