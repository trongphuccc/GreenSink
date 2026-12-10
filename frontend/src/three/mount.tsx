import { createRoot } from 'react-dom/client';
import StudioCanvas from './Studio';
import type { Store, StudioState } from '../lib/store';
import type { ModelRef } from '../lib/types';

/** Chunk 3D lazy: chỉ tải khi khách mở Studio / modal Xem 3D. */
export function mountStudio(el: HTMLElement, cfg: ModelRef, store: Store<StudioState>, onReady: () => void, onLost: () => void, label: string) {
  const root = createRoot(el);
  root.render(<StudioCanvas cfg={cfg} store={store} onReady={onReady} onLost={onLost} label={label} />);
  return () => root.unmount();
}
