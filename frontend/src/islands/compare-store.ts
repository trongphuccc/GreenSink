/** Danh sách so sánh (tối đa 3) trong localStorage; phát sự kiện gs:compare để mọi nơi đồng bộ. Nằm ở bundle chính (rất nhỏ). */
const KEY = 'gs-compare';
export const COMPARE_MAX = 3;

export function compareIds(): number[] {
  try {
    const v = JSON.parse(localStorage.getItem(KEY) || '[]');
    return Array.isArray(v) ? v.filter((n) => Number.isInteger(n) && n > 0).slice(0, COMPARE_MAX) : [];
  } catch {
    return [];
  }
}

function save(ids: number[]) {
  try { localStorage.setItem(KEY, JSON.stringify(ids)); } catch { /* chế độ riêng tư: chỉ giữ trong phiên */ }
  window.dispatchEvent(new CustomEvent('gs:compare', { detail: ids }));
}

export function toggleCompare(id: number): 'added' | 'removed' | 'full' {
  const ids = compareIds();
  if (ids.includes(id)) { save(ids.filter((x) => x !== id)); return 'removed'; }
  if (ids.length >= COMPARE_MAX) { window.dispatchEvent(new CustomEvent('gs:compare-full')); return 'full'; }
  save([...ids, id]);
  return 'added';
}

export const removeCompare = (id: number) => save(compareIds().filter((x) => x !== id));
export const clearCompare = () => save([]);
