/** Store thuần: UI ghi vào, cảnh 3D đọc trong useFrame – không re-render React theo từng khung hình. */
export interface Store<T extends object> {
  get(): T;
  set(patch: Partial<T>): void;
  sub(fn: (s: T) => void): () => void;
}

export function createStore<T extends object>(init: T): Store<T> {
  let state = init;
  const subs = new Set<(s: T) => void>();
  return {
    get: () => state,
    set(patch) {
      state = { ...state, ...patch };
      subs.forEach((fn) => fn(state));
    },
    sub(fn) {
      subs.add(fn);
      return () => subs.delete(fn);
    },
  };
}

export interface StudioState { finish: string; preset: 'front' | 'q34' | 'top'; presetTick: number; dims: boolean; rotate: number; /** 0 đóng nắp · 1 mở nắp · 2 mở cả bệ ngồi (chỉ bồn cầu). */ lid: 0 | 1 | 2; /** Nền sân khấu tối (#111E1B) thay vì sáng sạch (#F5F6F5). */ dark?: boolean }
