import * as THREE from 'three';
import { Canvas, useThree } from '@react-three/fiber';
import { OrbitControls } from '@react-three/drei/core/OrbitControls.js';
import { useEffect, useMemo, useRef, useState } from 'react';
import gsap from 'gsap';
import { loadGlb, type StudioModel } from './glb';
import { StudioLights, RendererSetup, makeGroundShadow, disposeShadow } from './stage';
import { Dims, dimsOff } from './Dims';
import type { Store, StudioState } from '../lib/store';
import type { ModelRef } from '../lib/types';
import type { FinishSlug } from './materials';
import { reducedMotion } from '../lib/caps';

const DEG = Math.PI / 180;
/** Đợt 7: giảm góc mở nắp/bệ xuống 82° / 80° → nắp dựng gọn trước mặt két sứ, tuyệt đối không đâm xuyên két nước. */
const LID = 82 * DEG, SEAT = 80 * DEG;
/** Nền sân khấu: sáng sạch (#F5F6F5) ↔ rêu đen (#111E1B). */
export const STUDIO_BG = { light: '#F5F6F5', dark: '#111E1B' };
const PRESETS: Record<StudioState['preset'], [number, number]> = {
  front: [0, 80 * DEG],
  q34: [35 * DEG, 68 * DEG],
  top: [0, 12 * DEG],
};
/** Góc 3/4 mặc định cho sen-cay nhìn từ chếch trái (-42°) để bát sen vươn sang phải khớp ảnh thật GS-SV100, vẫn giữ Chính diện & trục mm chuẩn. */
const presetAngles = (code: string, preset: StudioState['preset']): [number, number] =>
  code === 'sen-cay' && preset === 'q34' ? [-42 * DEG, 74 * DEG] : PRESETS[preset];

type SceneProps = { cfg: ModelRef; store: Store<StudioState>; onReady: () => void; glaze?: number; bg?: string };

/** Mô hình thật .glb (cfg.glb) tải bất đồng bộ; fallback mô hình thủ tục chỉ dùng cho công cụ poster nội bộ. */
export function StudioScene(props: SceneProps) {
  const { cfg, store } = props;
  const [model, setModel] = useState<StudioModel | null>(null);
  useEffect(() => {
    let live = true;
    const finish = (store.get().finish || cfg.finish) as FinishSlug;
    (cfg.glb ? loadGlb(cfg.glb, cfg.model, cfg.dims, finish) : import('./models').then((m) => m.buildModel(cfg.model, cfg.part, finish)))
      .then((m) => (live ? setModel(m) : m.dispose()));
    return () => { live = false; };
  }, [cfg, store]);
  return model ? <Scene {...props} model={model} /> : null;
}

function Scene({ cfg, store, onReady, glaze = 1, bg, model }: SceneProps & { model: StudioModel }) {
  const bgOf = (s: StudioState) => bg ?? (s.dark ? STUDIO_BG.dark : STUDIO_BG.light);
  const [bgc, setBgc] = useState(() => bgOf(store.get()));
  const { camera, invalidate } = useThree();
  const controls = useRef<any>(null);
  const activeTarget = useRef(new THREE.Vector3());
  const camTween = useRef<gsap.core.Tween | null>(null);
  const angleGoal = useRef<[number, number] | null>(null);
  const [dims, setDims] = useState(store.get().dims);

  // Bóng bám sàn theo mặt bằng vật thể; thiết bị treo tường (GS-BC205, GS-SV100) dùng bóng mềm, mờ nhẹ.
  const shadow = useMemo(() => {
    const b = new THREE.Box3().setFromObject(model.group);
    return makeGroundShadow(Math.max(0.12, b.max.x - b.min.x), Math.max(0.12, b.max.z - b.min.z), !!model.wallMounted);
  }, [model]);
  useEffect(() => () => disposeShadow(shadow), [shadow]);

  const scale = useMemo(() => {
    if (!cfg.dims || cfg.glb) return 1;
    const hIdx = model.axes.indexOf('y');
    const size = model.measure.getSize(new THREE.Vector3());
    const ratio = cfg.dims[hIdx] / 1000 / size.y;
    return Math.abs(ratio - 1) < 0.08 ? 1 : Math.min(1.6, Math.max(0.5, ratio));
  }, [cfg, model]);

  // Đợt 7: tính tách biệt khung lúc ĐÓNG nắp (vật thể đứng đúng tâm, không tụt đáy trên GS-BC205) và lúc MỞ nắp.
  const frame = useMemo(() => {
    const cam = camera as THREE.PerspectiveCamera;
    const fov = cam.fov * DEG;
    const half = Math.min(fov, 2 * Math.atan(Math.tan(fov / 2) * (cam.aspect || 1))) / 2;

    const fit = (box: THREE.Box3) => {
      const scaled = box.clone();
      scaled.min.multiplyScalar(scale);
      scaled.max.multiplyScalar(scale);
      const sphere = scaled.getBoundingSphere(new THREE.Sphere());
      const d0 = (sphere.radius / Math.sin(fov / 2)) * 1.12;
      let dDims = d0;
      if (cfg.dims && model.all) {
        const reach = model.all.clone(), off = dimsOff(model.all) + 0.06;
        reach.max.x += off;
        reach.max.z += off;
        const pts = [0, 1, 2, 3, 4, 5, 6, 7].map(
          (i) => new THREE.Vector3(i & 1 ? reach.max.x : reach.min.x, i & 2 ? reach.max.y : reach.min.y, i & 4 ? reach.max.z : reach.min.z),
        );
        const r = Math.max(sphere.radius, ...pts.map((v) => v.multiplyScalar(scale).distanceTo(sphere.center)));
        dDims = Math.max(d0, (r / Math.sin(half)) * 1.04);
      }
      return { center: sphere.center, d0, dDims };
    };

    const closedBox = new THREE.Box3().setFromObject(model.group);
    const closed = fit(closedBox);
    let open = closed;
    if (model.hinge) {
      const { lid, seat } = model.hinge, l0 = lid.rotation.x, s0 = seat.rotation.x;
      lid.rotation.x = -LID;
      seat.rotation.x = -SEAT;
      const openBox = closedBox.clone().union(new THREE.Box3().setFromObject(model.group));
      lid.rotation.x = l0;
      seat.rotation.x = s0;
      open = fit(openBox);
    }
    return {
      center: closed.center,
      d0: closed.d0,
      dDims: closed.dDims,
      openCenter: open.center,
      dOpen: open.d0,
      dOpenDims: open.dDims,
    };
  }, [model, scale, camera, cfg]);

  const targetFor = (lidOpen: boolean) => (lidOpen ? frame.openCenter : frame.center);
  const distFor = (lidOpen: boolean, showDims: boolean) =>
    lidOpen ? (showDims ? frame.dOpenDims : frame.dOpen) : (showDims ? frame.dDims : frame.d0);

  const place = (theta: number, phi: number, d: number, tgt: THREE.Vector3 = activeTarget.current) => {
    activeTarget.current.copy(tgt);
    camera.position.set(
      tgt.x + d * Math.sin(phi) * Math.sin(theta),
      tgt.y + d * Math.cos(phi),
      tgt.z + d * Math.sin(phi) * Math.cos(theta),
    );
    controls.current?.target.copy(tgt);
    controls.current?.update();
    invalidate();
  };

  useEffect(() => {
    const s = store.get();
    const lidOpen = !!(model.hinge && s.lid > 0);
    if (model.hinge) {
      model.hinge.lid.rotation.x = s.lid > 0 ? -LID : 0;
      model.hinge.seat.rotation.x = s.lid > 1 ? -SEAT : 0;
    }
    const [t, p] = presetAngles(cfg.model, s.preset);
    place(t, p, distFor(lidOpen, s.dims), targetFor(lidOpen));
    model.setGlaze(glaze);
    requestAnimationFrame(() => requestAnimationFrame(onReady));
    return () => {
      camTween.current?.kill();
      model.dispose();
    };
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [model]);

  useEffect(() => {
    let lastTick = store.get().presetTick, lastRot = store.get().rotate, lastLid = store.get().lid, lastDims = store.get().dims;
    return store.sub((s) => {
      const dur = reducedMotion() ? 0 : 0.5;
      const lidChanged = s.lid !== lastLid;
      const dimsChanged = s.dims !== lastDims;

      if (lidChanged && model.hinge) {
        lastLid = s.lid;
        const tween = { duration: dur, ease: 'power2.inOut', onUpdate: invalidate, onComplete: invalidate };
        gsap.to(model.hinge.lid.rotation, { x: s.lid > 0 ? -LID : 0, ...tween });
        gsap.to(model.hinge.seat.rotation, { x: s.lid > 1 ? -SEAT : 0, ...tween });
      }
      model.setFinish(s.finish as FinishSlug);
      setDims(s.dims);
      setBgc(bgOf(s));

      if (dimsChanged) lastDims = s.dims;

      // Tự lùi / căn lại tâm camera mượt khi bật Kích thước mm hoặc Mở nắp; giữ nguyên đích góc preset nếu vừa bấm đổi góc.
      const presetChanged = s.presetTick !== lastTick;
      if (presetChanged) {
        lastTick = s.presetTick;
        angleGoal.current = presetAngles(cfg.model, s.preset);
      }

      if (lidChanged || dimsChanged || presetChanged) {
        const lidOpen = !!(model.hinge && s.lid > 0);
        const curTgt = controls.current?.target ? (controls.current.target as THREE.Vector3).clone() : activeTarget.current.clone();
        const sp = new THREE.Spherical().setFromVector3(camera.position.clone().sub(curTgt));
        const toTgt = (lidChanged || dimsChanged) ? targetFor(lidOpen) : curTgt.clone();
        const wantD = distFor(lidOpen, s.dims);
        const expanding = (dimsChanged && s.dims) || (lidChanged && lidOpen);
        const toD = (lidChanged || dimsChanged) ? (expanding ? Math.max(sp.radius, wantD) : Math.min(sp.radius, wantD)) : sp.radius;
        const [tt, tp] = angleGoal.current ?? [sp.theta, sp.phi];
        camTween.current?.kill();
        const o = { t: sp.theta, p: sp.phi, d: sp.radius, x: curTgt.x, y: curTgt.y, z: curTgt.z };
        camTween.current = gsap.to(o, {
          t: tt, p: tp, d: toD, x: toTgt.x, y: toTgt.y, z: toTgt.z,
          duration: reducedMotion() ? 0 : (presetChanged ? 0.6 : 0.5), ease: 'power2.inOut',
          onUpdate: () => place(o.t, o.p, o.d, new THREE.Vector3(o.x, o.y, o.z)),
          onComplete: () => { angleGoal.current = null; },
        });
      }

      if (s.rotate !== lastRot) {
        const step = (s.rotate - lastRot) * 15 * DEG;
        lastRot = s.rotate;
        angleGoal.current = null;
        const curTgt = controls.current?.target ? (controls.current.target as THREE.Vector3).clone() : activeTarget.current.clone();
        const sp = new THREE.Spherical().setFromVector3(camera.position.clone().sub(curTgt));
        camTween.current?.kill();
        const o = { t: sp.theta };
        camTween.current = gsap.to(o, {
          t: sp.theta + step, duration: reducedMotion() ? 0 : 0.25, ease: 'power2.out',
          onUpdate: () => place(o.t, sp.phi, sp.radius, curTgt),
        });
      }
      invalidate();
    });
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [model, store, frame]);

  const maxD = Math.max(frame.d0 / 0.8, frame.dDims, frame.dOpen / 0.8, frame.dOpenDims);

  return (
    <>
      <color attach="background" args={[bgc]} />
      <StudioLights />
      <group scale={scale}>
        <primitive object={model.group} />
        <primitive object={shadow} />
        {dims && cfg.dims && <Dims box={model.measure} outer={model.all} dims={cfg.dims} axes={model.axes} />}
      </group>
      <OrbitControls
        ref={controls}
        makeDefault
        enableDamping
        dampingFactor={0.08}
        enablePan={false}
        onStart={() => { angleGoal.current = null; camTween.current?.kill(); }}
        minPolarAngle={10 * DEG}
        maxPolarAngle={85 * DEG}
        minDistance={frame.d0 / 1.6}
        maxDistance={maxD}
      />
    </>
  );
}

export default function StudioCanvas({ cfg, store, onReady, onLost, label }: { cfg: ModelRef; store: Store<StudioState>; onReady: () => void; onLost: () => void; label: string }) {
  const dpr = Math.min(window.devicePixelRatio || 1, /^((?!chrome|android).)*safari/i.test(navigator.userAgent) ? 1.5 : 2);
  return (
    <Canvas frameloop="demand" dpr={dpr} camera={{ fov: 30, near: 0.02, far: 40 }} gl={{ antialias: true }} aria-label={label} role="img">
      <RendererSetup onLost={onLost} />
      <StudioScene cfg={cfg} store={store} onReady={onReady} />
    </Canvas>
  );
}
