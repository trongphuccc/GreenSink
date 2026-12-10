import * as THREE from 'three';
import { Environment } from '@react-three/drei/core/Environment.js';
import { Lightformer } from '@react-three/drei/core/Lightformer.js';
import { useThree } from '@react-three/fiber';
import { useEffect } from 'react';

/**
 * Ánh sáng studio chỉ bằng Lightformer (0 CDN, không dùng preset HDR).
 * Đợt 7: vòm studio sáng trung tính (#DFE3E1) + các tấm softbox bản rộng quanh đường chân trời
 * xen dải negative-fill tối có kiểm soát (#1C201F) → bề mặt trụ đứng chrome (metalness = 1)
 * phản xạ sáng bóng tự nhiên với vệt chuyển sắc gương thay vì xám bệt; sứ trắng vẫn tách khối rõ.
 */
export function StudioLights() {
  return (
    <>
      <Environment resolution={256} frames={1}>
        <color attach="background" args={['#DFE3E1']} />
        {/* Softbox trần bản rộng */}
        <Lightformer form="rect" color="#FFFFFF" intensity={2.4} scale={[6, 4, 1]} position={[0, 4.2, 0.4]} rotation-x={Math.PI / 2} />
        {/* Hai tường sáng bản rộng ngang tầm mắt → tạo khối sáng đều trên trụ inox đứng */}
        <Lightformer form="rect" color="#FFFFFF" intensity={2.6} scale={[5.5, 4.5, 1]} position={[-4.2, 1.5, 1.8]} rotation-y={Math.PI / 2.4} />
        <Lightformer form="rect" color="#F7FAF9" intensity={2.2} scale={[5.5, 4.5, 1]} position={[4.2, 1.5, 1.8]} rotation-y={-Math.PI / 2.4} />
        {/* Tấm sáng phía trước & phía sau */}
        <Lightformer form="rect" color="#FFFFFF" intensity={1.8} scale={[5, 3, 1]} position={[0, 1.8, 5]} rotation-y={Math.PI} />
        <Lightformer form="rect" color="#F4F7F6" intensity={1.5} scale={[6, 4, 1]} position={[0, 2, -4.5]} />
        {/* 3 dải negative-fill mảnh (studio flag) + vệt sáng cao dọc tạo vệt chuyển sắc inox gương rõ trên trụ vòi đứng */}
        <Lightformer form="rect" color="#181C1B" intensity={0.18} scale={[0.95, 7, 1]} position={[-1.9, 1.6, 3.4]} rotation-y={Math.PI * 0.82} />
        <Lightformer form="rect" color="#181C1B" intensity={0.18} scale={[1.05, 7, 1]} position={[2.2, 1.6, 3.2]} rotation-y={-Math.PI * 0.78} />
        <Lightformer form="rect" color="#FFFFFF" intensity={4.0} scale={[1.2, 7.5, 1]} position={[3.3, 1.7, 3.8]} rotation-y={-Math.PI * 0.72} />
        <Lightformer form="rect" color="#222625" intensity={0.22} scale={[1.2, 7, 1]} position={[-3.2, 1.6, -2.6]} rotation-y={Math.PI / 4} />
        {/* Phản xạ sàn sáng dịu */}
        <Lightformer form="rect" color="#F2F4F3" intensity={0.95} scale={[12, 12, 1]} position={[0, -1.2, 0]} rotation-x={-Math.PI / 2} />
      </Environment>
      {/* Đèn chính tạo hình khối nhẹ; không shadow map realtime */}
      <directionalLight position={[2.4, 4.6, 3.4]} intensity={1.55} color="#FFFDF9" />
      {/* Rim light chếch sau tách cạnh sứ và chrome khỏi nền */}
      <directionalLight position={[-2.8, 3.0, -3.2]} intensity={0.95} color="#EAF4F0" />
      <hemisphereLight args={['#FFFFFF', '#D8DDD9', 0.65]} />
    </>
  );
}

let blobTex: THREE.CanvasTexture | null = null;
/** Texture bóng radial (sinh 1 lần bằng canvas, 0 KB tải). */
function blobTexture(): THREE.CanvasTexture {
  if (blobTex) return blobTex;
  const n = 128, c = document.createElement('canvas');
  c.width = c.height = n;
  const ctx = c.getContext('2d')!;
  const g = ctx.createRadialGradient(n / 2, n / 2, 0, n / 2, n / 2, n / 2);
  g.addColorStop(0, 'rgba(13,16,15,1)');
  g.addColorStop(0.45, 'rgba(13,16,15,0.72)');
  g.addColorStop(0.75, 'rgba(13,16,15,0.22)');
  g.addColorStop(1, 'rgba(13,16,15,0)');
  ctx.fillStyle = g;
  ctx.fillRect(0, 0, n, n);
  blobTex = new THREE.CanvasTexture(c);
  return blobTex;
}

const SHADOW_BASE = [0.44, 0.2];
const SHADOW_WALL = [0.16, 0.1];

/**
 * Bóng bám sàn 2 lớp radial (lõi + quầng mềm).
 * `wallMounted = true` (bồn cầu treo tường, sen cây gắn tường): bóng mờ nhẹ, tán rộng hơn và đặt thấp hơn đáy
 * để vật thể mang cảm giác treo lơ lửng thay vì đứng nặng trên sàn.
 */
export function makeGroundShadow(w: number, d: number, wallMounted = false): THREE.Group {
  const g = new THREE.Group();
  g.name = 'gs-ground-shadow';
  const ops = wallMounted ? SHADOW_WALL : SHADOW_BASE;
  const scales = wallMounted ? [1.25, 2.0] : [1.02, 1.7];
  scales.forEach((k, i) => {
    const mat = new THREE.MeshBasicMaterial({
      map: blobTexture(), transparent: true, opacity: ops[i], depthWrite: false, toneMapped: false, polygonOffset: true, polygonOffsetFactor: -2,
    });
    const m = new THREE.Mesh(new THREE.PlaneGeometry(1, 1), mat);
    m.rotation.x = -Math.PI / 2;
    m.scale.set(w * k, d * k, 1);
    m.renderOrder = -1;
    g.add(m);
  });
  g.position.y = wallMounted ? -0.055 : 0.0015;
  g.userData.ops = ops;
  return g;
}

export function setShadowOpacity(g: THREE.Group, k: number) {
  const ops = (g.userData.ops as number[]) ?? SHADOW_BASE;
  g.visible = k > 0.01;
  g.children.forEach((c, i) => (((c as THREE.Mesh).material as THREE.MeshBasicMaterial).opacity = ops[i] * k));
}

export function disposeShadow(g: THREE.Group) {
  g.children.forEach((c) => {
    const m = c as THREE.Mesh;
    m.geometry.dispose();
    (m.material as THREE.Material).dispose();
  });
}

/** Texture gạch ốp (ron mảnh rất nhẹ) sinh bằng canvas. */
export function tileTexture(base: string, grout: string, cols: number, rows: number, repeatX: number, repeatY: number): THREE.CanvasTexture {
  const w = 512, h = 512, c = document.createElement('canvas');
  c.width = w;
  c.height = h;
  const ctx = c.getContext('2d')!;
  ctx.fillStyle = base;
  ctx.fillRect(0, 0, w, h);
  ctx.strokeStyle = grout;
  ctx.lineWidth = 2;
  for (let i = 0; i <= cols; i++) { ctx.beginPath(); ctx.moveTo((i * w) / cols, 0); ctx.lineTo((i * w) / cols, h); ctx.stroke(); }
  for (let j = 0; j <= rows; j++) { ctx.beginPath(); ctx.moveTo(0, (j * h) / rows); ctx.lineTo(w, (j * h) / rows); ctx.stroke(); }
  const t = new THREE.CanvasTexture(c);
  t.colorSpace = THREE.SRGBColorSpace;
  t.wrapS = t.wrapT = THREE.RepeatWrapping;
  t.repeat.set(repeatX, repeatY);
  t.anisotropy = 4;
  return t;
}

/** Renderer: AgX, sRGB, local clipping, báo mất context. */
export function RendererSetup({ onLost }: { onLost?: () => void }) {
  const gl = useThree((s) => s.gl);
  useEffect(() => {
    gl.localClippingEnabled = true;
    gl.toneMapping = THREE.AgXToneMapping;
    gl.toneMappingExposure = 1.12;
    gl.outputColorSpace = THREE.SRGBColorSpace;
    const lost = (e: Event) => {
      e.preventDefault();
      onLost?.();
    };
    gl.domElement.addEventListener('webglcontextlost', lost);
    return () => gl.domElement.removeEventListener('webglcontextlost', lost);
  }, [gl, onLost]);
  return null;
}
