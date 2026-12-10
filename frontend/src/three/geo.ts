import * as THREE from 'three';
import { mergeVertices } from 'three/examples/jsm/utils/BufferGeometryUtils.js';

/** 1 đơn vị = 1 m; tham số hình học nhập bằng mm cho dễ đối chiếu bản vẽ. */
export const mm = (v: number) => v / 1000;

export type Slot = 'ceramic' | 'metal' | 'stone' | 'paper' | 'mirror' | 'mist';

/** Lưới + nét kỹ thuật của nó (dùng chung transform). */
export interface Part {
  mesh: THREE.Mesh;
  lines: THREE.LineSegments;
}

const LINE_MAT = new THREE.LineBasicMaterial({ color: 0x0d100f, transparent: true, opacity: 0.4 });

function toLines(points: THREE.Vector3[]): THREE.BufferGeometry {
  return new THREE.BufferGeometry().setFromPoints(points);
}

function finishPart(geo: THREE.BufferGeometry, slot: Slot, extraLines: THREE.Vector3[]): Part {
  const mesh = new THREE.Mesh(geo);
  mesh.userData.slot = slot;
  mesh.castShadow = true;
  const edges = new THREE.EdgesGeometry(geo, 28);
  const pos = edges.getAttribute('position');
  const pts: THREE.Vector3[] = [];
  for (let i = 0; i < pos.count; i++) pts.push(new THREE.Vector3().fromBufferAttribute(pos, i));
  edges.dispose();
  const lines = new THREE.LineSegments(toLines(pts.concat(extraLines)), LINE_MAT);
  lines.userData.drawing = true;
  return { mesh, lines };
}

/**
 * Lathe từ profile (r, y) tính bằng mm: SplineCurve lấy mẫu 48 điểm, 64 phân đoạn quanh trục.
 * Nét kỹ thuật: 12 kinh tuyến + vòng vĩ tuyến mỗi 6 điểm profile.
 */
export function lathe(profile: [number, number][], slot: Slot, opts: { segments?: number; samples?: number; meridians?: number } = {}): Part {
  const { segments = 64, samples = 48, meridians = 12 } = opts;
  const curve = new THREE.SplineCurve(profile.map(([r, y]) => new THREE.Vector2(mm(r), mm(y))));
  const pts = curve.getSpacedPoints(samples - 1).map((p) => new THREE.Vector2(Math.max(0, p.x), p.y));
  const geo = new THREE.LatheGeometry(pts, segments);
  // LatheGeometry đã tính pháp tuyến giải tích (kể cả đường nối) nên mặt cong mượt; giữ uv cho normal map đá.

  const lines: THREE.Vector3[] = [];
  for (let m = 0; m < meridians; m++) {
    const a = (m / meridians) * Math.PI * 2;
    for (let i = 0; i < pts.length - 1; i++) {
      lines.push(new THREE.Vector3(pts[i].x * Math.sin(a), pts[i].y, pts[i].x * Math.cos(a)));
      lines.push(new THREE.Vector3(pts[i + 1].x * Math.sin(a), pts[i + 1].y, pts[i + 1].x * Math.cos(a)));
    }
  }
  for (let i = 0; i < pts.length; i += 6) {
    const { x: r, y } = pts[i];
    if (r < 0.002) continue;
    for (let s = 0; s < 48; s++) {
      const a0 = (s / 48) * Math.PI * 2, a1 = ((s + 1) / 48) * Math.PI * 2;
      lines.push(new THREE.Vector3(r * Math.sin(a0), y, r * Math.cos(a0)), new THREE.Vector3(r * Math.sin(a1), y, r * Math.cos(a1)));
    }
  }
  return finishPart(geo, slot, lines);
}

/**
 * Loft: nối các mặt cắt chữ nhật bo góc theo chiều cao thành một khối liền (mặt bên pháp tuyến mượt, không mối nối tầng).
 * ring = [y, nửa rộng X, z trước, z sau, bán kính góc] (mm); nắp trên/dưới phẳng. Mỗi mặt cắt lấy mẫu cùng số điểm.
 */
export function loft(rings: [number, number, number, number, number][], slot: Slot, samples = 96): Part {
  const outline = ([y, hw, zf, zb, r]: (typeof rings)[number]) => {
    const pts = roundedRect(hw * 2, zf - zb, r).getSpacedPoints(samples);
    pts.pop(); // điểm cuối trùng điểm đầu
    const cz = (zf + zb) / 2;
    return pts.map((p) => new THREE.Vector3(mm(p.x), mm(y), mm(cz - p.y))); // shape y → −z
  };
  const loops = rings.map(outline);
  const pos: number[] = [];
  const idx: number[] = [];
  for (const l of loops) for (const v of l) pos.push(v.x, v.y, v.z);
  const n = samples;
  for (let k = 0; k < loops.length - 1; k++) {
    for (let i = 0; i < n; i++) {
      const a = k * n + i, b = k * n + ((i + 1) % n), c = a + n, d = b + n;
      idx.push(a, b, c, b, d, c); // mặt cắt CCW nhìn từ trên → pháp tuyến hướng ra ngoài
    }
  }
  // nắp: đỉnh riêng (cạnh sắc), quạt từ tâm (mặt cắt lồi)
  const cap = (l: THREE.Vector3[], up: boolean) => {
    const base = pos.length / 3;
    const c = l.reduce((s, v) => s.add(v), new THREE.Vector3()).divideScalar(l.length);
    pos.push(c.x, c.y, c.z);
    for (const v of l) pos.push(v.x, v.y, v.z);
    for (let i = 0; i < n; i++) {
      const a = base + 1 + i, b = base + 1 + ((i + 1) % n);
      idx.push(...(up ? [base, a, b] : [base, b, a]));
    }
  };
  cap(loops[loops.length - 1], true);
  cap(loops[0], false);
  const geo = new THREE.BufferGeometry();
  geo.setAttribute('position', new THREE.Float32BufferAttribute(pos, 3));
  geo.setIndex(idx);
  geo.computeVertexNormals();
  planarUV(geo);
  return finishPart(geo, slot, []);
}

export function roundedRect(w: number, d: number, r: number): THREE.Shape {
  const s = new THREE.Shape();
  const x = -w / 2, y = -d / 2;
  r = Math.min(r, w / 2, d / 2);
  s.moveTo(x + r, y);
  s.lineTo(x + w - r, y);
  s.quadraticCurveTo(x + w, y, x + w, y + r);
  s.lineTo(x + w, y + d - r);
  s.quadraticCurveTo(x + w, y + d, x + w - r, y + d);
  s.lineTo(x + r, y + d);
  s.quadraticCurveTo(x, y + d, x, y + d - r);
  s.lineTo(x, y + r);
  s.quadraticCurveTo(x, y, x + r, y);
  return s;
}

export function ellipse(rx: number, rz: number): THREE.Shape {
  const s = new THREE.Shape();
  s.absellipse(0, 0, rx, rz, 0, Math.PI * 2, false, 0);
  return s;
}

function planarUV(geo: THREE.BufferGeometry, scale = 4) {
  const p = geo.getAttribute('position');
  const uv = new Float32Array(p.count * 2);
  for (let i = 0; i < p.count; i++) {
    uv[i * 2] = (p.getX(i) + p.getZ(i)) * scale;
    uv[i * 2 + 1] = (p.getY(i) + p.getZ(i) * 0.5) * scale;
  }
  geo.setAttribute('uv', new THREE.BufferAttribute(uv, 2));
}

/**
 * Extrude bo vát (curveSegments 32, bevelSegments 8). shape (mm) nằm trên mặt bằng XZ,
 * đùn theo +Y từ y0 lên cao h. Bevel nằm trọn trong kích thước khai báo.
 */
export function extrudeUp(shapeMm: THREE.Shape, hMm: number, bevelMm: number, slot: Slot, y0Mm = 0): Part {
  const pts = offsetPolygon(toM(shapeMm), -mm(bevelMm));
  return extrudeShape(new THREE.Shape(pts), [pts], hMm, bevelMm, slot, y0Mm);
}

/**
 * Khung rỗng: shape ngoài trừ lỗ trong (thành chậu vuông, mặt đá khoét lỗ âm bàn), đùn theo +Y.
 * innerDzMm dời lỗ theo +Z (vd. chừa gờ sau để đặt vòi). Bevel nằm trọn trong kích thước khai báo.
 */
export function ring(outerMm: THREE.Shape, innerMm: THREE.Shape, hMm: number, bevelMm: number, slot: Slot, y0Mm = 0, innerDzMm = 0): Part {
  const b = mm(bevelMm);
  const outer = offsetPolygon(toM(outerMm), -b);
  const inner = offsetPolygon(toM(innerMm).map((p) => new THREE.Vector2(p.x, p.y - mm(innerDzMm))), b);
  const shape = new THREE.Shape(outer);
  shape.holes.push(new THREE.Path(inner));
  return extrudeShape(shape, [outer, inner], hMm, bevelMm, slot, y0Mm);
}

const toM = (s: THREE.Shape) => s.getPoints(32).map((p) => new THREE.Vector2(mm(p.x), mm(p.y)));

function extrudeShape(shape: THREE.Shape, loops: THREE.Vector2[][], hMm: number, bevelMm: number, slot: Slot, y0Mm: number): Part {
  const b = mm(bevelMm);
  const geo0 = new THREE.ExtrudeGeometry(shape, {
    depth: Math.max(0.0005, mm(hMm) - 2 * b), curveSegments: 32, bevelEnabled: b > 0,
    bevelThickness: b, bevelSize: b, bevelSegments: 8,
  });
  // shape (x, y) → thế giới (x, -z); đùn Z → +Y
  geo0.rotateX(-Math.PI / 2);
  geo0.translate(0, mm(y0Mm) + b, 0);
  geo0.deleteAttribute('normal');
  geo0.deleteAttribute('uv');
  const geo = mergeVertices(geo0, 1e-5);
  geo0.dispose();
  geo.computeVertexNormals();
  planarUV(geo);

  const lines: THREE.Vector3[] = [];
  const y0 = mm(y0Mm), y1 = y0 + mm(hMm);
  for (const pts of loops) {
    for (const y of [y0, y1]) {
      for (let i = 0; i < pts.length; i++) {
        const a = pts[i], c = pts[(i + 1) % pts.length];
        lines.push(new THREE.Vector3(a.x, y, -a.y), new THREE.Vector3(c.x, y, -c.y));
      }
    }
    const step = Math.max(1, Math.floor(pts.length / 8));
    for (let i = 0; i < pts.length; i += step) lines.push(new THREE.Vector3(pts[i].x, y0, -pts[i].y), new THREE.Vector3(pts[i].x, y1, -pts[i].y));
  }
  return finishPart(geo, slot, lines);
}

/** Dời đa giác theo pháp tuyến (âm = co vào) – đủ dùng cho hình lồi/bo tròn. */
function offsetPolygon(pts: THREE.Vector2[], d: number): THREE.Vector2[] {
  if (d === 0) return pts;
  const n = pts.length;
  let area = 0;
  for (let i = 0; i < n; i++) area += pts[i].x * pts[(i + 1) % n].y - pts[(i + 1) % n].x * pts[i].y;
  const sign = area > 0 ? 1 : -1;
  return pts.map((p, i) => {
    const prev = pts[(i - 1 + n) % n], next = pts[(i + 1) % n];
    const t = next.clone().sub(prev).normalize();
    const normal = new THREE.Vector2(t.y, -t.x).multiplyScalar(sign);
    return p.clone().addScaledVector(normal, -d);
  });
}

/** Tube (128 × 24) qua các điểm mm. */
export function tube(pointsMm: [number, number, number][], radiusMm: number, slot: Slot, closed = false, curveType: 'catmullrom' | 'centripetal' = 'centripetal'): Part {
  const curve = new THREE.CatmullRomCurve3(pointsMm.map(([x, y, z]) => new THREE.Vector3(mm(x), mm(y), mm(z))), closed, curveType);
  const geo = new THREE.TubeGeometry(curve, 128, mm(radiusMm), 24, closed);
  const lines: THREE.Vector3[] = [];
  const spaced = curve.getSpacedPoints(64);
  for (let i = 0; i < spaced.length - 1; i++) lines.push(spaced[i], spaced[i + 1]);
  return finishPart(geo, slot, lines);
}

export function torus(rMm: number, tubeMm: number, slot: Slot): Part {
  const geo = new THREE.TorusGeometry(mm(rMm), mm(tubeMm), 24, 96);
  return finishPart(geo, slot, []);
}

/** Đặt transform cho cả lưới và nét. */
export function place(part: Part, pos: [number, number, number] = [0, 0, 0], rot: [number, number, number] = [0, 0, 0], scale: [number, number, number] = [1, 1, 1]): Part {
  for (const o of [part.mesh, part.lines]) {
    o.position.set(mm(pos[0]), mm(pos[1]), mm(pos[2]));
    o.rotation.set(rot[0], rot[1], rot[2]);
    o.scale.set(scale[0], scale[1], scale[2]);
  }
  return part;
}

export function addParts(group: THREE.Group, ...parts: Part[]) {
  for (const p of parts) group.add(p.mesh, p.lines);
}
