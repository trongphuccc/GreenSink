import * as THREE from 'three';
import type { Slot } from './geo';

export type FinishSlug = 'trang-chrome' | 'xam-da' | 'den-nham' | 'chrome';
type MatKey = 'M1' | 'M2' | 'M3' | 'M4' | 'paper' | 'mirror' | 'mist';

/** Preset hoàn thiện ↔ thuộc tính biến thể Woo pa_hoan-thien: [slot ceramic, slot metal]. */
export const FINISHES: Record<FinishSlug, { label: string; ceramic: MatKey; metal: MatKey; swatch: string }> = {
  'trang-chrome': { label: 'Trắng chrome', ceramic: 'M1', metal: 'M4', swatch: '#FAF9F6' },
  'xam-da': { label: 'Xám đá', ceramic: 'M2', metal: 'M4', swatch: '#8E8F8A' },
  'den-nham': { label: 'Đen nhám', ceramic: 'M3', metal: 'M3', swatch: '#1A1C1B' },
  chrome: { label: 'Chrome', ceramic: 'M1', metal: 'M4', swatch: '#E6E7E8' },
};

let noiseTex: THREE.CanvasTexture | null = null;
/** Normal map nhiễu 256 px sinh bằng canvas (không tải file). */
function stoneNormal(): THREE.CanvasTexture {
  if (noiseTex) return noiseTex;
  const n = 256, c = document.createElement('canvas');
  c.width = c.height = n;
  const ctx = c.getContext('2d')!;
  const h = new Float32Array(n * n);
  let seed = 7;
  const rnd = () => ((seed = (seed * 16807) % 2147483647) / 2147483647);
  for (let i = 0; i < h.length; i++) h[i] = rnd();
  for (let pass = 0; pass < 2; pass++) {
    const t = h.slice();
    for (let y = 0; y < n; y++) for (let x = 0; x < n; x++) {
      let s = 0;
      for (let dy = -1; dy <= 1; dy++) for (let dx = -1; dx <= 1; dx++) s += t[((y + dy + n) % n) * n + ((x + dx + n) % n)];
      h[y * n + x] = s / 9;
    }
  }
  const img = ctx.createImageData(n, n);
  for (let y = 0; y < n; y++) for (let x = 0; x < n; x++) {
    const dx = (h[y * n + ((x + 1) % n)] - h[y * n + ((x - 1 + n) % n)]) * 6;
    const dy = (h[((y + 1) % n) * n + x] - h[((y - 1 + n) % n) * n + x]) * 6;
    const i = (y * n + x) * 4;
    img.data[i] = 128 + dx * 127;
    img.data[i + 1] = 128 + dy * 127;
    img.data[i + 2] = 255;
    img.data[i + 3] = 255;
  }
  ctx.putImageData(img, 0, 0);
  noiseTex = new THREE.CanvasTexture(c);
  noiseTex.wrapS = noiseTex.wrapT = THREE.RepeatWrapping;
  return noiseTex;
}

/** Uniform dùng chung cho 1 vật thể: độ cao mép men (world Y) và bật/tắt viền moss. */
export interface Glaze {
  cut: { value: number };
  band: { value: number };
  plane: THREE.Plane; // giữ phần dưới mép cắt cho vật liệu thật
  planeLines: THREE.Plane; // giữ phần trên cho nét kỹ thuật
}

export function makeGlaze(): Glaze {
  return {
    cut: { value: 99 },
    band: { value: 0 },
    plane: new THREE.Plane(new THREE.Vector3(0, -1, 0), 99),
    planeLines: new THREE.Plane(new THREE.Vector3(0, 1, 0), -99),
  };
}

function withGlaze<T extends THREE.Material>(m: T, g: Glaze): T {
  m.clippingPlanes = [g.plane];
  m.onBeforeCompile = (shader) => {
    shader.uniforms.uCut = g.cut;
    shader.uniforms.uBand = g.band;
    shader.vertexShader = shader.vertexShader
      .replace('#include <common>', '#include <common>\nvarying float vGsY;\nvarying float vGsNy;')
      .replace('#include <beginnormal_vertex>', '#include <beginnormal_vertex>\nvGsNy = normalize(mat3(modelMatrix) * objectNormal).y;')
      .replace('#include <worldpos_vertex>', '#include <worldpos_vertex>\nvGsY = (modelMatrix * vec4(transformed, 1.0)).y;');
    shader.fragmentShader = shader.fragmentShader
      .replace('#include <common>', '#include <common>\nvarying float vGsY;\nvarying float vGsNy;\nuniform float uCut;\nuniform float uBand;')
      .replace(
        '#include <dithering_fragment>',
        '#include <dithering_fragment>\nfloat gsEdge = uBand * (1.0 - smoothstep(0.0012, 0.0032, uCut - vGsY)) * (1.0 - smoothstep(0.55, 0.9, abs(vGsNy)));\ngl_FragColor.rgb = mix(gl_FragColor.rgb, vec3(0.122, 0.306, 0.275), min(1.0, gsEdge * 1.15));',
      );
  };
  m.customProgramCacheKey = () => 'gs-glaze';
  return m;
}

export type MaterialSet = Record<MatKey, THREE.MeshPhysicalMaterial>;

export function makeMaterials(g: Glaze): MaterialSet {
  const P = (p: THREE.MeshPhysicalMaterialParameters) => withGlaze(new THREE.MeshPhysicalMaterial(p), g);
  const set: MaterialSet = {
    M1: P({ color: '#FAF9F6', roughness: 0.12, metalness: 0, clearcoat: 1, clearcoatRoughness: 0.03, ior: 1.5, envMapIntensity: 1.15 }),
    M2: P({ color: '#8E8F8A', roughness: 0.85, metalness: 0, clearcoat: 0, normalMap: stoneNormal(), normalScale: new THREE.Vector2(0.35, 0.35) }),
    M3: P({ color: '#1A1C1B', roughness: 0.6, metalness: 0.15, clearcoat: 0.1 }),
    M4: P({ color: '#EEEFF0', roughness: 0.035, metalness: 1, envMapIntensity: 1.7 }),
    paper: P({ color: '#FBFAF7', roughness: 0.9 }),
    mirror: P({ color: '#C9CFCD', roughness: 0.02, metalness: 1, envMapIntensity: 1.4 }),
    mist: P({ color: '#ECEAE4', roughness: 0.7 }),
  };
  return set;
}

export function slotMaterial(slot: Slot, finish: FinishSlug, mats: MaterialSet): THREE.Material {
  const f = FINISHES[finish] ?? FINISHES['trang-chrome'];
  switch (slot) {
    case 'ceramic': return mats[f.ceramic];
    case 'metal': return mats[f.metal];
    case 'stone': return mats.M2;
    case 'paper': return mats.paper;
    case 'mirror': return mats.mirror;
    case 'mist': return mats.mist;
  }
}

export function lineMaterial(g: Glaze): THREE.LineBasicMaterial {
  const m = new THREE.LineBasicMaterial({ color: 0x0d100f, transparent: true, opacity: 0.4, depthWrite: false });
  m.clippingPlanes = [g.planeLines];
  return m;
}
