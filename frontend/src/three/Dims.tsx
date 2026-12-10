import * as THREE from 'three';
import { Html } from '@react-three/drei/web/Html.js';
import { useEffect, useLayoutEffect, useMemo } from 'react';

type Axis = 'x' | 'y' | 'z';
const fmt = (n: number) => `${Math.round(n).toLocaleString('vi-VN')} mm`;
/** Lề đường đo tính từ hộp toàn thể (dùng chung với Studio để lùi camera vừa khung khi bật kích thước). */
export const dimsOff = (outer: THREE.Box3) => { const s = outer.getSize(new THREE.Vector3()); return Math.max(0.09, Math.max(s.x, s.y, s.z) * 0.14); };

/**
 * Khung kích thước mm: 3 đoạn có vạch đầu mút, nhãn lấy từ WooCommerce. Độ dài đoạn = hộp đo `box` (thân SP);
 * vị trí đặt = NGOÀI hộp toàn thể `outer` (cả vòi, tay sen, nắp) + khoảng lề `off` → đường đo không bao giờ cắt xuyên vật thể:
 * rộng (x) chạy sát sàn phía trước outer.max.z; sâu (z) và cao (y) đứng ngoài outer.max.x.
 * progress 0..1 vẽ dần đoạn chính (Ch.2 Lavabo).
 */
export function Dims({ box, outer = box, dims, axes, progress = 1, color = '#1F4E46' }: {
  box: THREE.Box3; outer?: THREE.Box3; dims: [number, number, number]; axes: [Axis, Axis, Axis]; progress?: number; color?: string;
}) {
  const { min, max } = box;
  const o = outer;
  const segs = useMemo(() => {
    const value = (a: Axis) => dims[axes.indexOf(a)];
    const off = dimsOff(o);
    const fx = o.max.z + off, sx = o.max.x + off;
    const tick = 0.018;
    return [
      { a: 'x' as Axis, from: new THREE.Vector3(min.x, min.y, fx), to: new THREE.Vector3(max.x, min.y, fx), t: new THREE.Vector3(0, 0, tick) },
      { a: 'z' as Axis, from: new THREE.Vector3(sx, min.y, min.z), to: new THREE.Vector3(sx, min.y, max.z), t: new THREE.Vector3(tick, 0, 0) },
      { a: 'y' as Axis, from: new THREE.Vector3(sx, min.y, min.z), to: new THREE.Vector3(sx, max.y, min.z), t: new THREE.Vector3(tick, 0, 0) },
    ].map((s) => {
      const pts = [s.from, s.to, s.from.clone().sub(s.t), s.from.clone().add(s.t), s.to.clone().sub(s.t), s.to.clone().add(s.t)];
      return { ...s, geo: new THREE.BufferGeometry().setFromPoints(pts), label: fmt(value(s.a)), mid: s.from.clone().lerp(s.to, 0.5) };
    });
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [min.x, min.y, min.z, max.x, max.y, max.z, o.min.x, o.min.y, o.min.z, o.max.x, o.max.y, o.max.z, dims, axes]);

  const mat = useMemo(() => new THREE.LineBasicMaterial({ color, transparent: true, depthTest: true }), [color]);
  useEffect(() => () => { segs.forEach((s) => s.geo.dispose()); }, [segs]);
  useEffect(() => () => mat.dispose(), [mat]);

  const p = Math.max(0, Math.min(1, progress));
  useLayoutEffect(() => {
    for (const s of segs) {
      const pos = s.geo.getAttribute('position') as THREE.BufferAttribute;
      const end = s.from.clone().lerp(s.to, p);
      pos.setXYZ(1, end.x, end.y, end.z);
      pos.needsUpdate = true;
      s.geo.setDrawRange(0, p >= 1 ? 6 : 4);
    }
  }, [p, segs]);

  return (
    <group>
      {segs.map((s) => (
        <group key={s.a}>
          <lineSegments geometry={s.geo} material={mat} renderOrder={10} />
          {p > 0.6 && (
            <Html position={s.mid} center zIndexRange={[5, 0]} style={{ pointerEvents: 'none' }}>
              <span className="gs-dim-label" style={{ opacity: Math.min(1, (p - 0.6) / 0.3) }}>{s.label}</span>
            </Html>
          )}
        </group>
      ))}
    </group>
  );
}
