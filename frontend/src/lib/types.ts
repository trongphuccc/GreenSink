import type { FinishSlug } from '../three/materials';

export interface ModelRef {
  /** Mã nhóm gốc (trang chủ) hoặc mã `_gs_model` chi tiết của SP – xem VARIANTS trong three/models.ts. */
  model: string;
  part?: string;
  /** Đợt 6: URL mô hình thật assets/models/*.glb (PHP Home::glb); thiếu → không hiện 3D. */
  glb?: string;
  finish: FinishSlug;
  finishes?: FinishSlug[];
  /** [Dài, Rộng, Cao] mm từ WooCommerce; null nếu SP thiếu kích thước. */
  dims: [number, number, number] | null;
  name?: string;
}

declare global {
  interface Window {
    GS_BOOT?: {
      page: string;
      home?: { chapters: ModelRef[] };
      i18n?: Record<string, string>;
      rest: string;
      store: string;
      nonce: string;
      publicNonce: string;
      storeNonce: string;
      urls: Record<'home' | 'cart' | 'checkout' | 'shop' | 'booking' | 'lookup' | 'policy', string>;
    };
    jQuery?: any;
  }
}
