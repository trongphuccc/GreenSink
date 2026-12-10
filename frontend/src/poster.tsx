import { createRoot } from 'react-dom/client';
import { Canvas } from '@react-three/fiber';
import { StudioScene } from './three/Studio';
import { RendererSetup } from './three/stage';
import { createStore, type StudioState } from './lib/store';
import type { ModelRef } from './lib/types';
import type { FinishSlug } from './three/materials';

/** Dùng bởi scripts/render-posters.mjs: ?model=..&finish=..; xong thì gán window.__poster. (Đợt 5: trang chủ dùng ảnh thật, bỏ poster cảnh 3D.) */
const q = new URLSearchParams(location.search);
const done = () => setTimeout(() => {
  const c = document.querySelector('canvas')!;
  (window as any).__poster = c.toDataURL('image/webp', Number(q.get('q') || 0.82));
}, 400);

const cfg: ModelRef = { model: q.get('model') || 'bon-cau', part: q.get('part') || undefined, finish: (q.get('finish') || 'trang-chrome') as FinishSlug, dims: null };
const store = createStore<StudioState>({ finish: cfg.finish, preset: 'q34', presetTick: 0, dims: false, rotate: 0, lid: Number(q.get('lid') || 0) as StudioState['lid'] });
const el = <StudioScene cfg={cfg} store={store} onReady={done} glaze={Number(q.get('glaze') || 1)} bg={q.get('bg') || undefined} />;

createRoot(document.getElementById('root')!).render(
  <Canvas frameloop="demand" dpr={1} camera={{ fov: 30, near: 0.02, far: 60 }} gl={{ antialias: true, preserveDrawingBuffer: true }}>
    <RendererSetup />
    {el}
  </Canvas>,
);
