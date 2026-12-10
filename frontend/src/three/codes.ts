/** Bảng mã nhẹ dùng chung cho 6 mô hình .glb thật (Đợt 7) và công cụ poster nội bộ – tách riêng để chunk .glb không kéo theo models.ts. */
export type ModelId = 'bon-cau' | 'lavabo' | 'sen-voi' | 'phu-kien';
export type Axis = 'x' | 'y' | 'z';

/**
 * 6 tệp .glb sạch (9 SKU bật 3D):
 * bon-cau.glb (bon-cau, bon-cau-hai-khoi) · bon-cau-treo-tuong.glb · lavabo.glb (lavabo-tron)
 * sen-cay.glb · voi-lavabo-cao.glb · voi-bep.glb
 * Giữ thêm 4 mã nhóm gốc để công cụ poster nội bộ (models.ts) vẫn biên dịch sạch.
 */
export const VARIANTS: Record<string, [ModelId, string?]> = {
  'bon-cau': ['bon-cau'],
  'bon-cau-hai-khoi': ['bon-cau', 'two-piece'],
  'bon-cau-treo-tuong': ['bon-cau', 'wall'],
  lavabo: ['lavabo'],
  'lavabo-tron': ['lavabo'],
  'sen-voi': ['sen-voi'],
  'sen-cay': ['sen-voi'],
  'voi-lavabo-cao': ['sen-voi', 'faucet'],
  'voi-bep': ['sen-voi', 'faucet'],
  'phu-kien': ['phu-kien'],
};

/** Trục ứng với [Dài, Rộng, Cao] của WooCommerce theo nhóm / nhóm:biến thể. */
export const AXES: Record<string, [Axis, Axis, Axis]> = {
  'bon-cau': ['z', 'x', 'y'],
  lavabo: ['x', 'z', 'y'],
  'sen-voi': ['z', 'x', 'y'],
  'sen-voi:faucet': ['z', 'x', 'y'],
  'phu-kien': ['x', 'z', 'y'],
};
