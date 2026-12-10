import * as THREE from 'three';
import { GLTFLoader } from 'three/examples/jsm/loaders/GLTFLoader.js';
import { VARIANTS, AXES } from './codes';
import type { Hinge, BuiltModel } from './models';
import type { FinishSlug } from './materials';

export type StudioModel = Pick<BuiltModel, 'group' | 'measure' | 'axes' | 'hinge' | 'setFinish' | 'setGlaze' | 'dispose'> & {
  /** Hộp bao toàn thể (kể cả dây sen/vòi, lúc đóng nắp) – Dims đặt đường đo ngoài hộp này để không cắt xuyên vật thể. */
  all?: THREE.Box3;
  /** Thiết bị treo tường (bồn cầu treo tường, sen cây) → bóng sàn nhẹ & tán mềm hơn. */
  wallMounted?: boolean;
};

/** Lavabo: bỏ phụ kiện thoát nước nếu có; Sen cây: bỏ dây sen mềm thõng dưới củ sen khỏi hộp đo chiều cao thân cây sen. */
const NOT_MEASURED_LAVABO = /mixer|tap(?![a-z])|waste|bottle[\s_]trap/i;
const NOT_MEASURED_SHOWER = /shower[\s_]hose/i;
const WALL_MOUNTED = new Set(['bon-cau-treo-tuong', 'sen-cay']);

const METAL = /chrome|tap body|metal/i;
const CERAMIC = /ceramic|vitreous|china|thermoset|seat and lid/i;
const SPRAY = /aerator|spray[\s_]face/i;

/** Tông hoàn thiện: giữ nguyên lưới + texture gốc, hiệu chỉnh sắc độ & độ nhám tự nhiên. */
const TINT: Partial<Record<FinishSlug, {
  ceramic?: [string, number];
  metal?: [string, number, number];
  spray?: [string, number];
}>> = {
  chrome: { spray: ['#D8DCDB', 0.38] },
  'trang-chrome': { spray: ['#D8DCDB', 0.38] },
  'xam-da': { ceramic: ['#9A9B96', 0.45], spray: ['#BFC3C2', 0.42] },
  'den-nham': { ceramic: ['#232524', 0.62], metal: ['#2A2C2B', 0.55, 0.55], spray: ['#202221', 0.65] },
};

/**
 * Tải mô hình thật .glb (assets/models/, 0 CDN) rồi chuẩn hoá: mặt trước giữ nguyên +Z (đúng góc Chính diện & trục mm),
 * trục giữa X/Z = 0, đáy y = 0, thu phóng đồng nhất để hộp đo vừa khít kích thước Woo [Dài, Rộng, Cao].
 * Bồn cầu có node "Lid…" / "Seat ring…" → dựng bản lề quay quanh trục thật (0 = đóng, rotation.x âm = mở).
 */
export async function loadGlb(url: string, code: string, dims: [number, number, number] | null, finish: FinishSlug): Promise<StudioModel> {
  const gltf = await new GLTFLoader().loadAsync(url);
  const root = gltf.scene;
  const [id, part] = VARIANTS[code] ?? ['bon-cau'];
  const axes = AXES[`${id}:${part}`] ?? AXES[id];

  // Bản lề: nắp mô hình hoá ở tư thế dựng → gập về đóng; bệ ngồi đang hạ.
  let hinge: Hinge | undefined;
  const find = (rx: RegExp) => {
    const a: THREE.Object3D[] = [];
    root.traverse((o) => o !== root && rx.test(o.name) && !rx.test(o.parent?.name ?? '') && a.push(o));
    return a;
  };
  const lids = find(/^Lid[\s_(]/i), seats = find(/^Seat[\s_]ring/i);
  if (lids.length && seats.length) {
    root.updateMatrixWorld(true);
    const pts: THREE.Vector3[] = [];
    lids.forEach((l) => l.traverse((m) => {
      if (!(m as THREE.Mesh).isMesh) return;
      const p = (m as THREE.Mesh).geometry.attributes.position;
      for (let i = 0; i < p.count; i++) pts.push(new THREE.Vector3().fromBufferAttribute(p, i).applyMatrix4(m.matrixWorld));
    }));
    const minY = Math.min(...pts.map((v) => v.y)), maxY = Math.max(...pts.map((v) => v.y));
    const low = pts.filter((v) => v.y < minY + 0.012), high = pts.filter((v) => v.y > maxY - 0.012);
    const avg = (a: THREE.Vector3[]) => a.reduce((s, v) => s.add(v), new THREE.Vector3()).divideScalar(a.length);
    const pivot = avg(low), tip = avg(high).sub(pivot);
    const close = Math.atan2(tip.y, tip.z); // góc gập nắp dựng → nằm ngang về phía trước (+Z)
    const mk = (objs: THREE.Object3D[], rest: number) => {
      const g = new THREE.Group(), inner = new THREE.Group();
      g.position.copy(pivot);
      g.add(inner);
      root.add(g);
      root.updateMatrixWorld(true);
      objs.forEach((o) => inner.attach(o));
      inner.rotation.x = rest;
      return g;
    };
    hinge = { lid: mk(lids, close), seat: mk(seats, 0) };
  }

  // Hộp đo (lúc đóng nắp) và hộp toàn thể – giữ thẳng trục +Z (không xoay ROT_Y để Chính diện & trục mm luôn chuẩn).
  root.updateMatrixWorld(true);
  const measure = new THREE.Box3(), all = new THREE.Box3();
  const skipMeasure = (name: string) =>
    (id === 'lavabo' && NOT_MEASURED_LAVABO.test(name)) || (code === 'sen-cay' && NOT_MEASURED_SHOWER.test(name));
  root.traverse((o) => {
    if (!(o as THREE.Mesh).isMesh) return;
    const b = new THREE.Box3().setFromObject(o);
    all.union(b);
    if (!skipMeasure(o.name)) measure.union(b);
  });
  if (measure.isEmpty()) measure.copy(all);
  const size = measure.getSize(new THREE.Vector3());
  let s = 1;
  if (dims) {
    const want = { x: 0, y: 0, z: 0 };
    axes.forEach((a, i) => (want[a] = dims[i] / 1000));
    s = Math.min(want.x / size.x, want.y / size.y, want.z / size.z);
  }
  const c = measure.getCenter(new THREE.Vector3());
  const baseY = code === 'sen-cay' ? all.min.y : all.min.y;
  const group = new THREE.Group();
  root.position.set(-c.x * s, -baseY * s, -c.z * s);
  root.scale.setScalar(s);
  group.add(root);
  measure.min.set((measure.min.x - c.x) * s, (measure.min.y - baseY) * s, (measure.min.z - c.z) * s);
  measure.max.set((measure.max.x - c.x) * s, (measure.max.y - baseY) * s, (measure.max.z - c.z) * s);
  all.set(
    new THREE.Vector3((all.min.x - c.x) * s, 0, (all.min.z - c.z) * s),
    new THREE.Vector3((all.max.x - c.x) * s, (all.max.y - baseY) * s, (all.max.z - c.z) * s),
  );

  // Vật liệu gốc (nhân bản để đổi tông không ảnh hưởng cache) + phân loại slot vật liệu.
  const mats: THREE.MeshStandardMaterial[] = [];
  root.traverse((o) => {
    const m = o as THREE.Mesh;
    if (!m.isMesh) return;
    const mat = (m.material as THREE.MeshStandardMaterial).clone();
    const kind: 'metal' | 'ceramic' | 'spray' | '' =
      SPRAY.test(mat.name) ? 'spray' : METAL.test(mat.name) ? 'metal' : CERAMIC.test(mat.name) ? 'ceramic' : '';
    // Chrome gương sáng rõ hơn dưới vòm studio mới
    if (kind === 'metal') {
      mat.metalness = 1;
      mat.roughness = Math.min(mat.roughness, 0.08);
      mat.envMapIntensity = 1.25;
    } else if (kind === 'ceramic') {
      mat.envMapIntensity = 0.85;
    }
    mat.userData.base = {
      color: mat.color.clone(),
      roughness: mat.roughness,
      metalness: mat.metalness,
      envMapIntensity: mat.envMapIntensity,
      map: mat.map,
    };
    mat.userData.kind = kind;
    m.material = mat;
    mats.push(mat);
  });

  const model: StudioModel = {
    group,
    measure,
    all,
    axes,
    hinge,
    wallMounted: WALL_MOUNTED.has(code),
    setFinish(f) {
      const t = TINT[f] ?? {};
      mats.forEach((mat) => {
        const b = mat.userData.base;
        const k = mat.userData.kind as 'metal' | 'ceramic' | 'spray' | '';
        mat.color.copy(b.color);
        mat.roughness = b.roughness;
        mat.metalness = b.metalness;
        mat.envMapIntensity = b.envMapIntensity;
        mat.map = b.map;
        if (k === 'ceramic' && t.ceramic) {
          mat.color.set(t.ceramic[0]);
          mat.roughness = t.ceramic[1];
        }
        if (k === 'metal' && t.metal) {
          mat.color.set(t.metal[0]);
          mat.roughness = t.metal[1];
          mat.metalness = t.metal[2];
          mat.envMapIntensity = 0.9;
        }
        if (k === 'spray' && t.spray && code === 'sen-cay') {
          // Mặt bát sen của sen-cay: sáng màu inox/trắng bạc khi ở Chrome (thay vì đen kịt)
          mat.map = null;
          mat.color.set(t.spray[0]);
          mat.roughness = t.spray[1];
          mat.metalness = 0.1;
          mat.needsUpdate = true;
        }
      });
    },
    setGlaze() {},
    dispose() {
      root.traverse((o) => {
        const m = o as THREE.Mesh;
        if (!m.isMesh) return;
        m.geometry.dispose();
        const mat = m.material as THREE.MeshStandardMaterial;
        const origMap = mat.userData.base?.map as THREE.Texture | null | undefined;
        [mat.map, origMap, mat.normalMap, mat.roughnessMap, mat.metalnessMap, mat.aoMap].forEach((tx) => tx?.dispose());
        mat.dispose();
      });
    },
  };
  model.setFinish(finish);
  return model;
}
