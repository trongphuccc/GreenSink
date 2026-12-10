/** Gọi REST greensink/v1 và Store API của Woo với nonce theo phiên (in sẵn trong GS_BOOT). */
export const BOOT = window.GS_BOOT!;

export interface Stock { status: 'in' | 'low' | 'out'; qty: number | null; label: string }
export interface Finish { slug: string; name: string; swatch: string; price: number; in_stock: boolean; variation_id: number }
export interface Card {
  id: number; name: string; sku: string; url: string; type: string;
  image: { src: string; w: number; h: number; srcset: string } | null;
  price: number; priceMax: number; priceLabel: string; stock: Stock; brand: string;
  category: { slug: string; name: string } | null; material: string;
  dims: [number, number, number] | null; weight: number; finishes: Finish[]; canAdd: boolean;
  model?: string; has3d?: boolean;
}

export class ApiError extends Error {
  constructor(message: string, public status: number, public data?: any) { super(message); }
}

async function request(url: string, init: RequestInit, extra: Record<string, string>) {
  const headers: Record<string, string> = { Accept: 'application/json', 'X-WP-Nonce': BOOT.nonce, ...extra };
  if (typeof init.body === 'string') headers['Content-Type'] = 'application/json';
  let res: Response;
  try {
    res = await fetch(url, { credentials: 'same-origin', ...init, headers });
  } catch (e) {
    if ((e as Error).name === 'AbortError') throw e;
    throw new ApiError('Không kết nối được máy chủ, vui lòng thử lại.', 0);
  }
  const data = await res.json().catch(() => null);
  if (!res.ok) throw new ApiError(data?.message || 'Có lỗi xảy ra, vui lòng thử lại.', res.status, data);
  return { data, res };
}

export const qs = (o: Record<string, unknown>) => {
  const u = new URLSearchParams();
  for (const [k, v] of Object.entries(o)) {
    if (v === null || v === undefined || v === '' || v === false) continue;
    if (Array.isArray(v)) { if (v.length) u.set(k, v.join(',')); } else u.set(k, v === true ? '1' : String(v));
  }
  return u.toString();
};

export const post = (body: unknown, signal?: AbortSignal): RequestInit => ({ method: 'POST', body: JSON.stringify(body), signal });

export async function gs<T>(path: string, init: RequestInit = {}): Promise<T> {
  return (await request(BOOT.rest + path, init, { 'X-GS-Nonce': BOOT.publicNonce })).data as T;
}

let storeNonce = BOOT.storeNonce;
export async function store<T>(path: string, init: RequestInit = {}): Promise<T> {
  const { data, res } = await request(BOOT.store + path, init, { Nonce: storeNonce });
  storeNonce = res.headers.get('Nonce') || storeNonce;
  return data as T;
}
