/**
 * Shim cho 'three-stdlib' (alias trong vite.config.ts): drei chỉ cần OrbitControls + shader blur của ContactShadows.
 * Các loader HDR/EXR/GroundProjectedEnv chỉ dùng khi Environment tải file/preset – GreenSink cấm (0 CDN, chỉ Lightformer),
 * nên thay bằng lớp rỗng để không kéo ~80 KB gz vào chunk 3D.
 */
export { OrbitControls } from 'three/examples/jsm/controls/OrbitControls.js';
export { HorizontalBlurShader } from 'three/examples/jsm/shaders/HorizontalBlurShader.js';
export { VerticalBlurShader } from 'three/examples/jsm/shaders/VerticalBlurShader.js';

class Unsupported {
  constructor() {
    throw new Error('GreenSink: tải môi trường HDR/EXR bị tắt (chỉ dùng Lightformer).');
  }
}
export const RGBELoader = Unsupported;
export const EXRLoader = Unsupported;
export const GroundProjectedEnv = Unsupported;
export { toCreasedNormals } from 'three/examples/jsm/utils/BufferGeometryUtils.js';
