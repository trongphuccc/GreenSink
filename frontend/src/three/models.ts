import * as THREE from 'three';
import { lathe, loft, extrudeUp, ring, tube, torus, place, addParts, roundedRect, ellipse, mm, type Part, type Slot } from './geo';
import { makeGlaze, makeMaterials, slotMaterial, lineMaterial, type FinishSlug, type Glaze, type MaterialSet } from './materials';

/**
 * 4 mô hình procedural (docs/03 §2). Gốc tọa độ = tâm điểm chạm sàn (hoặc tâm mặt bắt tường), mặt trước hướng +Z.
 * Kích thước danh nghĩa khớp SP tiêu biểu trong Seeder (mm).
 */
import { VARIANTS, AXES, type Axis } from './codes';
export { VARIANTS, AXES };

export interface Hinge { lid: THREE.Group; seat: THREE.Group }

export interface BuiltModel {
  group: THREE.Group;
  /** Hộp đo (local) của vật thể chính – dùng cho khung kích thước mm. */
  measure: THREE.Box3;
  /** Trục ứng với [Dài, Rộng, Cao] của WooCommerce. */
  axes: [Axis, Axis, Axis];
  glaze: Glaze;
  mats: MaterialSet;
  /** Các cụm có thể "lắp ráp" (Ch.4): vị trí gốc + hướng tách rời. */
  pieces: { obj: THREE.Object3D; home: THREE.Vector3; from: THREE.Vector3 }[];
  /** Chỉ bồn cầu: nắp + bệ ngồi, mỗi cụm là pivot tại trục bản lề (rotation.x âm = mở). */
  hinge?: Hinge;
  setFinish(f: FinishSlug): void;
  /** t: 0 = bản vẽ kỹ thuật, 1 = tráng men hoàn toàn. */
  setGlaze(t: number, band?: boolean): void;
  dispose(): void;
}

const sub = (...parts: Part[]) => {
  const g = new THREE.Group();
  addParts(g, ...parts);
  return g;
};
const AX90: [number, number, number] = [Math.PI / 2, 0, 0];

/* ---------------- Bồn cầu ---------------- */
function bonCau(part?: string): { g: THREE.Group; box?: THREE.Box3; hinge: Hinge } {
  const g = new THREE.Group();
  const smart = part === 'smart', wall = part === 'wall', two = part === 'two-piece';
  const depth = wall ? 540 : smart ? 700 : 690;
  const half = depth / 2;
  const rearD = wall ? 0 : smart ? 250 : 200; // két / thân sau
  const rz = (depth - rearD - (wall ? 30 : 0)) / 2; // bán trục dọc của miệng bồn
  const sz = rz / 230;
  const bowlZ = half - rz;
  const sx = 0.8;
  const base = wall ? 60 : 0;

  // Thân + lòng bồn: một Lathe kín (thành ngoài loe nhẹ → gờ miệng cuộn → lòng bồn), scale thành oval.
  const body: [number, number][] = wall
    ? [[0, 0], [150, 0], [176, 30], [200, 120], [214, 210], [226, 268], [230, 284], [228, 292], [220, 296], [206, 292], [180, 268], [130, 225], [70, 190], [0, 182]]
    : [[0, 0], [158, 0], [166, 6], [170, 60], [178, 160], [194, 260], [214, 340], [227, 380], [230, 394], [226, 403], [212, 404], [198, 397], [172, 368], [128, 318], [78, 268], [40, 236], [0, 226]];
  const rimY = wall ? 296 : 404;
  addParts(g, place(lathe(body, 'ceramic'), [0, base, bowlZ], [0, 0, 0], [sx, 1, sz]));

  const one = !smart && !wall && !two; // một khối (GS-BC101): thân + két liền mạch, nắp dày bo theo miệng bồn
  // Thân sau đỡ két, cùng bề rộng chân để mặt bên liền một khối.
  if (one) {
    // Một khối: thân sau là một khối loft liền, mặt bên loe đúng theo biên dạng thân bồn (nửa rộng = 0,8 × r(y)) → nhìn ngang
    // là một khối, không khe/mối nối. Dưới đáy lòng bồn (y ≤ 220) mặt trước kéo tới tâm bồn; phía trên lùi theo vách sau
    // của hốc lòng bồn (cách ≥ 14 mm) để không lấp lòng bồn khi mở nắp.
    addParts(g, loft([
      [0, 126, 100, -half, 100], [60, 136, 100, -half, 100], [160, 142, 100, -half, 100], [220, 150, 100, -half, 100],
      [250, 154, 10, -half, 100], [300, 163, -40, -half, 100], [340, 171, -70, -half, 100], [390, 181, -125, -half, 100],
    ], 'ceramic'));
  } else if (!wall) {
    // 2 tầng: tầng dưới sâu (liền chân), tầng trên lùi về sau để không xuyên vào hốc lòng bồn.
    addParts(g, place(extrudeUp(roundedRect(272, rearD + 110, 100), 300, 20, 'ceramic', 0), [0, 0, -half + (rearD + 110) / 2 + 10]));
    addParts(g, place(extrudeUp(roundedRect(272, rearD + 30, 60), rimY - 310, 20, 'ceramic', 280), [0, 0, -half + (rearD + 30) / 2 + 10]));
  } else {
    addParts(g, place(extrudeUp(roundedRect(300, 120, 60), rimY - 60, 16, 'ceramic', 0), [0, base, -half + 60]));
  }

  // Vành xả cuộn dưới mép trong + họng xả tối ở đáy lòng bồn (nhìn thấy khi mở nắp/bệ).
  addParts(g, place(torus(196, 8, 'ceramic'), [0, base + rimY - 14, bowlZ], AX90, [sx, sz, 1]));
  const drain = place(extrudeUp(ellipse(46, 38), 2, 0, 'ceramic', 0), [0, base + (wall ? 184 : 228), bowlZ - rz * 0.18]);
  drain.mesh.userData.slot = 'nozzle';
  addParts(g, drain);

  // Bệ ngồi (vành rỗng) + nắp: 2 cụm riêng, pivot đặt đúng trục bản lề sau (xoay quanh X để mở).
  const rx = 230 * sx - 4, rzl = rz - 4;
  const lidH = smart ? 32 : one ? 30 : 24;
  const hingeY = base + rimY + 14 + lidH + 2, hingeZ = bowlZ - rzl + 30;
  const hinged = (...parts: Part[]) => {
    const pivot = new THREE.Group();
    pivot.position.set(0, mm(hingeY), mm(hingeZ));
    const inner = sub(...parts);
    inner.position.set(0, -mm(hingeY), -mm(hingeZ));
    pivot.add(inner);
    g.add(pivot);
    return pivot;
  };
  const seat = hinged(place(torus(200, 26, 'ceramic'), [0, base + rimY + 6, bowlZ], AX90, [rx / 226, rzl / 226, 0.32]));
  const lid = hinged(one
    ? place(extrudeUp(ellipse(rx, rzl), lidH, 14, 'ceramic', rimY + 14), [0, base, bowlZ])
    : place(extrudeUp(ellipse(rx - 3, rzl - 4), lidH, smart ? 12 : 10, 'ceramic', rimY + 14), [0, base, bowlZ - 3]));
  for (const x of [-62, 62]) {
    addParts(g, place(lathe([[0, 0], [11, 0], [12, 3], [12, 26], [10, 30], [0, 30]], 'metal', { meridians: 6 }), [x + 15, hingeY, hingeZ], [0, 0, Math.PI / 2]));
  }

  if (smart) {
    // thân sau thấp không két + núm điều khiển
    addParts(g, place(extrudeUp(roundedRect(340, rearD, 90), 520 - rimY + 20, 24, 'ceramic', rimY - 20), [0, 0, -half + rearD / 2]));
    addParts(g, place(lathe([[0, 0], [22, 0], [22, 12], [18, 16], [0, 17]], 'metal', { meridians: 8 }), [175, 470, -half + rearD / 2], [0, 0, -Math.PI / 2]));
  } else if (one) {
    // Một khối: két thấp gọn, chân két chôn vào đỉnh thân sau (từ 372: phần bo đáy nằm khuất, mặt bên thẳng hàng ~360 mm), góc bo lớn.
    const tz = -half + rearD / 2;
    addParts(g, place(extrudeUp(roundedRect(360, rearD, 72), 690 - 372, 18, 'ceramic', 372), [0, 0, tz]));
    addParts(g, place(extrudeUp(roundedRect(364, rearD + 6, 74), 22, 10, 'ceramic', 690), [0, 0, tz + 2]));
    addParts(g, place(lathe([[0, 0], [19, 0], [19, 5], [16, 8], [0, 9]], 'metal', { meridians: 8 }), [0, 712, tz]));
  } else if (!wall) {
    // Hai khối: két rời đặt trên gioăng hẹp 374–398 → rãnh 14 mm chạy quanh chân két; nắp két + nút xả Ø38.
    const tankY = 398;
    addParts(g, place(extrudeUp(roundedRect(240, rearD - 70, 30), 24, 2, 'ceramic', 374), [0, 0, -half + rearD / 2]));
    addParts(g, place(extrudeUp(roundedRect(356, rearD, 40), 735 - tankY, 14, 'ceramic', tankY), [0, 0, -half + rearD / 2]));
    addParts(g, place(extrudeUp(roundedRect(366, rearD + 8, 44), 25, 8, 'ceramic', 735), [0, 0, -half + rearD / 2 + 2]));
    addParts(g, place(lathe([[0, 0], [19, 0], [19, 5], [16, 8], [0, 9]], 'metal', { meridians: 8 }), [0, 751, -half + rearD / 2]));
  } else {
    // tấm ốp két âm tường
    addParts(g, place(extrudeUp(roundedRect(360, 24, 8), 300, 4, 'ceramic', 0), [0, 40, -half - 12]));
  }
  return { g, hinge: { lid, seat } };
}

/* ---------------- Lavabo ---------------- */
const BOWL: [number, number][] = [[0, 0], [95, 0], [105, 4], [150, 30], [185, 70], [204, 115], [210, 134], [208, 140], [203, 141], [199, 136], [195, 116], [178, 80], [148, 46], [100, 24], [40, 15], [0, 13]];

function faucet(): THREE.Group {
  const f = new THREE.Group();
  addParts(f,
    lathe([[0, 0], [27, 0], [27, 5], [22, 10], [20, 150], [20, 255], [21, 292], [17, 300], [0, 302]], 'metal', { meridians: 8 }),
    tube([[0, 270, 0], [0, 300, 20], [0, 312, 70], [0, 300, 125], [0, 268, 160]], 11, 'metal'),
    place(lathe([[0, 0], [9, 0], [9, 60], [7, 70], [0, 71]], 'metal', { meridians: 6 }), [0, 285, -10], [-Math.PI * 0.7, 0, 0]),
  );
  return f;
}

/** Chậu chữ nhật bo góc: thành rỗng (ring) + đáy + nắp xả. deck = gờ sau liền chậu để đặt vòi (chậu treo tường). */
function squareBasin(w: number, d: number, h: number, deck = 0): THREE.Group {
  const b = new THREE.Group();
  const r = Math.min(70, d / 4), t = 12;
  addParts(b,
    ring(roundedRect(w, d, r), roundedRect(w - 2 * t, d - 2 * t - deck, r - t), h, 4, 'ceramic', 0, deck / 2),
    place(extrudeUp(roundedRect(w - 2 * t, d - 2 * t - deck, r - t), 14, 2, 'ceramic', 0), [0, 0, deck / 2]),
    place(lathe([[0, 0], [20, 0], [20, 2], [18, 3], [0, 3]], 'metal', { meridians: 6 }), [0, 14, deck / 2 + 40]),
  );
  return b;
}

/** Vòi thân vuông vát cạnh: thân + mỏ dẹt hướng +Z + cần gạt. */
function squareFaucet(h = 230, reach = 120): THREE.Group {
  const f = new THREE.Group();
  addParts(f,
    extrudeUp(roundedRect(56, 56, 8), 6, 2, 'metal', 0),
    extrudeUp(roundedRect(36, 36, 6), h, 3, 'metal', 0),
    place(extrudeUp(roundedRect(32, reach, 6), 16, 3, 'metal', h - 16), [0, 0, reach / 2 - 10]),
    place(extrudeUp(roundedRect(14, 56, 4), 10, 2, 'metal', h), [0, 0, -24]),
  );
  return f;
}

function lavabo(part?: string): { g: THREE.Group; box: THREE.Box3 } {
  const g = new THREE.Group();
  const B = (x0: number, y0: number, z0: number, x1: number, y1: number, z1: number) => new THREE.Box3(new THREE.Vector3(mm(x0), mm(y0), mm(z0)), new THREE.Vector3(mm(x1), mm(y1), mm(z1)));
  if (part === 'square' || part === 'semi') {
    // Đặt bàn (GS-LV110, 500 × 380 × 140): chậu chữ nhật bo góc nằm trọn trên mặt đá; bán âm: mặt đá nông, nửa trước chậu nhô ra.
    const semi = part === 'semi';
    addParts(g, place(extrudeUp(roundedRect(900, semi ? 300 : 500, 14), 30, 2, 'stone', 0), [0, 0, semi ? -100 : 0]));
    const basin = semi ? squareBasin(500, 400, 140) : squareBasin(500, 380, 140);
    basin.position.set(0, mm(30), mm(semi ? 90 : 30));
    const f = squareFaucet();
    f.position.set(0, mm(30), mm(semi ? -205 : -215));
    g.add(basin, f);
    return { g, box: semi ? B(-250, 30, -110, 250, 170, 290) : B(-250, 30, -160, 250, 170, 220) };
  }
  if (part === 'undermount') {
    // Âm bàn: chậu treo dưới mặt đá khoét lỗ, chỉ thấy mép đá phẳng + lòng chậu.
    addParts(g, ring(roundedRect(900, 500, 14), roundedRect(440, 330, 40), 30, 2, 'stone', 170, -20));
    const basin = squareBasin(480, 370, 150);
    basin.position.set(0, mm(20), mm(20));
    const f = squareFaucet(200, 110);
    f.position.set(0, mm(200), mm(-205));
    g.add(basin, f);
    return { g, box: B(-280, 0, -210, 280, 200, 210) };
  }
  if (part === 'wall') {
    // Treo tường: chậu có gờ sau đặt vòi, tấm ốp tường phía sau.
    const basin = squareBasin(500, 420, 160, 90);
    basin.position.y = mm(20);
    const f = squareFaucet(170, 100);
    f.position.set(0, mm(180), mm(-165));
    addParts(g, place(extrudeUp(roundedRect(560, 16, 4), 320, 2, 'mist', 0), [0, 0, -218]));
    g.add(basin, f);
    return { g, box: B(-250, 20, -210, 250, 200, 210) };
  }
  if (part === 'pedestal') {
    addParts(g, lathe([[0, 0], [120, 0], [125, 8], [95, 60], [78, 300], [85, 560], [120, 640], [0, 650]], 'ceramic'));
    addParts(g, place(lathe(BOWL, 'ceramic'), [0, 650, 0], [0, 0, 0], [1.31, 1.28, 1.07]));
    addParts(g, place(lathe([[0, 0], [20, 0], [20, 2], [18, 3], [0, 3]], 'metal', { meridians: 6 }), [0, 667, 0]));
    return { g, box: new THREE.Box3(new THREE.Vector3(-0.275, 0, -0.225), new THREE.Vector3(0.275, 0.83, 0.225)) };
  }
  const cabinet = part === 'cabinet';
  const topY = cabinet ? 710 : 30;
  if (cabinet) {
    addParts(g, place(extrudeUp(roundedRect(800, 460, 12), 690, 6, 'ceramic', 0), [0, 0, 0]));
    addParts(g, place(extrudeUp(roundedRect(800, 480, 10), 20, 4, 'ceramic', 690), [0, 0, 0]));
    for (const y of [180, 470]) addParts(g, place(extrudeUp(roundedRect(320, 14, 6), 14, 3, 'metal', 0), [0, y, 238]));
  } else {
    addParts(g, extrudeUp(roundedRect(900, 500, 14), 30, 2, 'stone', 0));
  }
  addParts(g, place(lathe(BOWL, 'ceramic'), [0, topY, 20]));
  addParts(g, place(lathe([[0, 0], [20, 0], [20, 2], [18, 3], [0, 3]], 'metal', { meridians: 6 }), [0, topY + 13, 20]));
  const f = faucet();
  f.position.set(0, mm(topY), mm(-215));
  g.add(f);
  const box = cabinet
    ? new THREE.Box3(new THREE.Vector3(-0.4, 0, -0.24), new THREE.Vector3(0.4, 0.85, 0.24))
    : new THREE.Box3(new THREE.Vector3(-0.21, mm(topY), -0.19), new THREE.Vector3(0.21, mm(topY + 140), 0.23));
  return { g, box };
}

/* ---------------- Sen vòi ---------------- */
function handshower(): THREE.Group {
  return sub(lathe([[0, 0], [13, 0], [14, 10], [16, 150], [22, 185], [38, 203], [41, 212], [40, 220], [30, 224], [0, 225]], 'metal'));
}

function mixerBar(): THREE.Group {
  const m = new THREE.Group();
  addParts(m,
    place(lathe([[0, 0], [28, 0], [30, 4], [30, 156], [28, 160], [0, 160]], 'metal', { meridians: 8 }), [80, 0, 0], [0, 0, Math.PI / 2]),
    place(lathe([[0, 0], [25, 0], [27, 4], [27, 26], [24, 30], [0, 30]], 'metal', { meridians: 8 }), [110, 0, 0], [0, 0, Math.PI / 2]),
    place(lathe([[0, 0], [25, 0], [27, 4], [27, 26], [24, 30], [0, 30]], 'metal', { meridians: 8 }), [-80, 0, 0], [0, 0, Math.PI / 2]),
  );
  return m;
}

function senVoi(part?: string): { g: THREE.Group; box?: THREE.Box3 } {
  const g = new THREE.Group();
  if (part === 'faucet') {
    // Chỉ vòi lavabo, đứng trên đế tròn nhỏ (không chậu).
    addParts(g, lathe([[0, 0], [70, 0], [72, 3], [70, 8], [0, 9]], 'stone'));
    const f = faucet();
    f.position.y = mm(9);
    g.add(f);
    return { g };
  }
  if (part === 'handshower' || part === 'bath') {
    // Sen tay đặt trên giá treo tường + dây mềm buông xuống; 'bath' thêm thân củ sen nóng lạnh phía dưới.
    const bath = part === 'bath';
    const hy = bath ? 520 : 200;
    addParts(g, place(rosette(), [0, hy, -40], AX90));
    const h = handshower();
    h.position.set(0, mm(hy - 170), mm(36));
    h.rotation.x = -0.12;
    g.add(h);
    if (bath) {
      const mix = mixerBar();
      mix.position.set(0, mm(90), mm(-8));
      g.add(mix);
    }
    // dây buông chữ U từ đuôi sen tay về đầu cấp nước (củ sen, hoặc cút ra nước gắn tường bên cạnh)
    if (!bath) addParts(g, place(lathe([[0, 0], [18, 0], [18, 4], [10, 8], [9, 30], [0, 30]], 'metal', { meridians: 8 }), [110, 70, -40], AX90));
    addParts(g, tube(bath
      ? [[0, hy - 166, 34], [0, 120, 60], [-40, 30, 90], [-30, 60, 40], [0, 88, 24]]
      : [[0, hy - 166, 34], [4, 10, 50], [55, 6, 52], [104, 40, 20], [110, 70, -8]], 6, 'metal'));
    return { g };
  }
  if (part === 'mixer') {
    // Củ sen âm tường: mặt nạ vuông bo góc + núm tròn (đúng ảnh thật).
    addParts(g,
      place(extrudeUp(roundedRect(160, 160, 14), 10, 3, 'metal', 0), [0, 80, 0], AX90),
      place(lathe([[0, 0], [24, 0], [25, 6], [25, 56], [22, 62], [0, 63]], 'metal', { meridians: 8 }), [0, 80, 10], AX90),
    );
    return { g };
  }
  const mix = mixerBar();
  mix.position.set(0, mm(110), mm(32));
  g.add(mix);
  addParts(g,
    tube([[0, 135, 32], [0, 140, 10], [0, 400, 0], [0, 800, 0], [0, 1010, 0], [0, 1062, 30], [0, 1086, 100], [0, 1088, 175]], 11, 'metal', false, 'catmullrom'),
    place(lathe([[0, 0], [12, 0], [12, 14], [0, 14]], 'metal', { meridians: 6 }), [0, 1062, 175]),
    place(lathe([[0, 0], [120, 0], [125, 3], [125, 6], [118, 10], [30, 12], [0, 12]], 'metal'), [0, 1050, 175]),
    place(torus(16, 5, 'metal'), [0, 650, 0], [Math.PI / 2, 0, 0]),
    tube([[0, 650, 14], [0, 650, 34]], 5, 'metal'),
    tube([[0, 95, 40], [25, 40, 70], [45, 30, 95], [35, 220, 85], [10, 430, 58], [0, 470, 46]], 7, 'metal'),
  );
  const hs = handshower();
  hs.position.set(0, mm(470), mm(46));
  hs.rotation.x = -0.22;
  g.add(hs);
  // 120 lỗ phun (InstancedMesh, phân bố hướng dương)
  const nozzleGeo = new THREE.CylinderGeometry(mm(1.8), mm(1.8), mm(2.5), 12);
  const nozzles = new THREE.InstancedMesh(nozzleGeo, undefined, 120);
  nozzles.userData.slot = 'nozzle';
  const m4 = new THREE.Matrix4();
  for (let i = 0; i < 120; i++) {
    const r = mm(102) * Math.sqrt((i + 0.5) / 120);
    const a = i * 2.39996;
    m4.makeTranslation(r * Math.cos(a), mm(1049), mm(175) + r * Math.sin(a));
    nozzles.setMatrixAt(i, m4);
  }
  g.add(nozzles);
  return { g };
}

/* ---------------- Phụ kiện ---------------- */
const rosette = (): Part => lathe([[0, 0], [26, 0], [26, 6], [14, 12], [10, 18], [9, 70], [0, 70]], 'metal', { meridians: 8 });

function towelBar(): THREE.Group {
  const t = new THREE.Group();
  for (const x of [-250, 250]) addParts(t, place(rosette(), [x, 0, 0], AX90));
  addParts(t, tube([[-262, 0, 70], [0, 0, 70], [262, 0, 70]], 8, 'metal', false, 'catmullrom'));
  return t;
}
function paperHolder(): THREE.Group {
  const p = new THREE.Group();
  addParts(p,
    place(lathe([[0, 0], [28, 0], [28, 6], [16, 14], [0, 15]], 'metal', { meridians: 8 }), [0, 0, 0], AX90),
    tube([[0, 0, 10], [0, 0, 60], [20, 0, 80], [70, 0, 82], [120, 0, 80]], 6, 'metal'),
    place(lathe([[0, 0], [55, 0], [56, 3], [56, 92], [55, 95], [0, 95]], 'paper', { meridians: 0 }), [118, 0, 80], [0, 0, Math.PI / 2]),
    // nắp che phẳng phía trên cuộn giấy + tấm đỡ bắt tường
    // nắp che inox xước (vật liệu mờ sáng: chrome gương phẳng nằm ngang chỉ phản chiếu trần tối → thành mảng đen)
    place(extrudeUp(roundedRect(130, 140, 8), 4, 1, 'mist', 62), [70, 0, 78]),
    place(extrudeUp(roundedRect(130, 6, 2), 66, 1, 'metal', 0), [70, 0, 8]),
  );
  return p;
}
function hook(): THREE.Group {
  // Móc trụ tròn: chân bắt tường + thân trụ + đĩa đầu (đế trang trí cũng dùng cho bộ 5 món ở trang chủ).
  return sub(place(lathe([[0, 0], [22, 0], [22, 4], [13, 8], [12, 46], [26, 50], [28, 56], [26, 60], [0, 61]], 'metal', { meridians: 8 }), [0, 0, 0], AX90));
}
function soapDish(): THREE.Group {
  const s = new THREE.Group();
  addParts(s,
    place(lathe([[0, 0], [24, 0], [24, 5], [12, 10], [0, 11]], 'metal', { meridians: 8 }), [0, 0, 0], AX90),
    tube([[0, 0, 8], [0, -10, 30], [0, -16, 75]], 5, 'metal'),
    place(torus(57, 3, 'metal'), [0, -14, 75], [Math.PI / 2, 0, 0]),
    place(lathe([[0, 0], [30, 0], [45, 8], [55, 22], [53, 25], [50, 20], [28, 10], [0, 8]], 'ceramic'), [0, -36, 75]),
  );
  return s;
}

function phuKien(part?: string, pieces?: BuiltModel['pieces']): { g: THREE.Group; box?: THREE.Box3 } {
  const g = new THREE.Group();
  const lone = (o: THREE.Object3D, y: number) => { o.position.y = mm(y); g.add(o); return { g }; };
  switch (part) {
    case 'towel-bar': return lone(towelBar(), 26);
    case 'paper': return lone(paperHolder(), 56);
    case 'hook': return lone(hook(), 22);
    case 'soap': return lone(soapDish(), 62);
    case 'mirror': {
      addParts(g,
        place(extrudeUp(roundedRect(600, 800, 40), 30, 6, 'metal', 0), [0, 400, 0], [Math.PI / 2, 0, 0]),
        place(extrudeUp(roundedRect(584, 784, 32), 6, 1, 'mirror', 0), [0, 400, 26], [Math.PI / 2, 0, 0]), // viền mảnh 8 mm
      );
      return { g };
    }
  }
  addParts(g, place(extrudeUp(roundedRect(600, 600, 10), 20, 3, 'mist', 0), [0, 300, -20], [Math.PI / 2, 0, 0]));
  const items: [THREE.Group, [number, number, number], [number, number, number]][] = [
    [towelBar(), [0, 470, 0], [0, 160, 420]],
    [paperHolder(), [-200, 250, 0], [-280, 0, 380]],
    [hook(), [190, 330, 0], [260, 120, 360]],
    [soapDish(), [170, 170, 0], [220, -140, 400]],
  ];
  for (const [o, home, from] of items) {
    o.position.set(mm(home[0]), mm(home[1]), mm(home[2]));
    g.add(o);
    pieces?.push({ obj: o, home: o.position.clone(), from: new THREE.Vector3(mm(from[0]), mm(from[1]), mm(from[2])) });
  }
  return { g };
}


/** id: mã nhóm gốc hoặc mã `_gs_model` chi tiết (xem VARIANTS); part tường minh (poster cũ) được ưu tiên. */
export function buildModel(code: string, part: string | undefined, finish: FinishSlug): BuiltModel {
  const [id, variant] = VARIANTS[code] ?? ['bon-cau'];
  part ??= variant;
  const pieces: BuiltModel['pieces'] = [];
  const built = id === 'bon-cau' ? bonCau(part) : id === 'lavabo' ? lavabo(part) : id === 'sen-voi' ? senVoi(part) : phuKien(part, pieces);
  const group = built.g;
  const glaze = makeGlaze();
  const mats = makeMaterials(glaze);
  const lineMat = lineMaterial(glaze);

  group.traverse((o) => {
    if ((o as THREE.LineSegments).isLineSegments) (o as THREE.LineSegments).material = lineMat;
  });

  const box = built.box ?? new THREE.Box3().setFromObject(group, true);
  // bỏ qua nét kỹ thuật khi đo (trùng lưới)
  let bottom = 0, top = 1;

  const model: BuiltModel = {
    group,
    measure: box,
    axes: AXES[`${id}:${part}`] ?? AXES[id],
    glaze,
    mats,
    pieces,
    hinge: (built as { hinge?: Hinge }).hinge,
    setFinish(f) {
      group.traverse((o) => {
        const m = o as THREE.Mesh;
        if (!m.isMesh) return;
        const slot = m.userData.slot as string;
        if (slot === 'nozzle') m.material = mats.M3;
        else if (slot === 'mist') m.material = mats.mist;
        else if (slot) m.material = slotMaterial(slot as Slot, f, mats);
      });
    },
    setGlaze(t, band = true) {
      group.updateWorldMatrix(true, true);
      const wb = new THREE.Box3().setFromObject(group);
      bottom = wb.min.y - 0.002;
      top = wb.max.y + 0.002;
      const y = t >= 1 ? 99 : t <= 0 ? -99 : bottom + (top - bottom) * t;
      glaze.cut.value = y;
      glaze.band.value = band && t > 0 && t < 1 ? 1 : 0;
      glaze.plane.constant = y;
      glaze.planeLines.constant = -y;
    },
    dispose() {
      group.traverse((o) => {
        const m = o as THREE.Mesh;
        if (m.geometry) m.geometry.dispose();
      });
      Object.values(mats).forEach((m) => m.dispose());
      lineMat.dispose();
    },
  };
  model.setFinish(finish);
  model.setGlaze(1);
  return model;
}

