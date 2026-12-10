# 03 – Bản thiết kế 3D, UI/UX & bản đồ tính năng

> v1.0 · 08/12/2026 · **Bộ nhận diện trong tài liệu này là GIẢ ĐỊNH do nhóm đề xuất (QĐ-ID)**, GreenSink là doanh nghiệp mô phỏng.

## Quyết định chính

| # | Quyết định |
|---|---|
| C1 | Grammar trang chủ: **Gallery / catalog** (scroll-craft §2.6). Câu hỏi thật của khách là "có những lựa chọn nào", không phải "có nên tin không". Đi qua 4 vật thể với một bộ nhãn thống nhất, sau đó khép trang bằng cảnh "Trọn bộ" |
| C2 | Signature move riêng: **"Tráng men"**. Vật thể xuất hiện dạng nét kỹ thuật có kích thước mm thật; khi cuộn, lớp men chảy từ đáy lên và biến nét vẽ thành sứ/chrome thật |
| C3 | Đỉnh cảm xúc (peak) ở **chương kết "Trọn bộ"**: 4 vật thể ghép thành một góc phòng tắm, tổng tiền cộng dồn từ giá thật. Chương này có quãng cuộn dài nhất |
| C4 | **Một canvas WebGL duy nhất** cho cả trang chủ. Mô hình 3D **sinh bằng code (procedural)**, không cần tải file. Ánh sáng dựng bằng `<Lightformer>`, 0 CDN |
| C6 (Đợt 5, 09/12) | **Thay C2 + C4 trên trang chủ.** PM không duyệt nhịp nền tối/sáng xen kẽ và lưới dây procedural. Trang chủ chuyển sang **một tông Sáng – Trắng** (`#FFFFFF` / bề mặt `#F6F7F6`) và **Sân khấu 3D bằng ảnh thật** (CSS 3D `perspective: 1400px` + `preserve-3d`, GSAP ScrollTrigger + Lenis). Three.js chỉ còn ở tab `Mô hình 3D 360°` trang SP và modal `Xem 3D 360°` khi khách chủ động bấm |
| C7 (Đợt 5.1, 09/12) | **Tinh chỉnh C6 theo góp ý PM.** (1) Chương Bồn cầu · Lavabo · Sen vòi chỉ còn **1 ảnh thật** của đúng mẫu tiêu biểu (GS-BC101 · GS-LV110 · GS-SV100); Phụ kiện giữ nhiều món vì mẫu tiêu biểu là bộ 5 món GS-PK100. (2) **Ảnh ↔ mô tả ↔ 3D khớp 1-1**: nút `Xem 3D 360°` của chương dựng `_gs_model` của chính mẫu tiêu biểu (trước đây dùng mã nhóm); GS-LV110 chuyển sang `lavabo-vuong` 500 × 380 × 140 mm; `bon-cau` một khối dựng lại thân sau liền khối, két thấp. (3) Thân trang giữ trắng; riêng **footer nền xanh lục trầm `#163832`** làm điểm chốt |
| C8 (Đợt 6, 09/12) | **Mô hình 3D thật thay mô hình thủ tục (Hướng B của PM).** Studio và modal `Xem 3D` tải **`.glb` thật CC0** tự host trong `assets/models/` (12 tệp, 108 KB – 1,2 MB, không Draco, 0 CDN) qua `GLTFLoader`; chuẩn hoá khi tải: tâm X/Z = 0, đáy y = 0 (khớp bóng sàn), thu phóng đồng nhất để hộp đo vừa khít kích thước Woo. Mã `_gs_model` **không có `.glb` → ẩn tab "Mô hình 3D 360°" / nút `Xem 3D`** (10/26 SP, chương 04 Phụ kiện), không dùng mô hình thủ tục hay low-poly thay thế. Ảnh SP: 26/26 ảnh thật (`real/by-sku/<SKU>.webp` ưu tiên). GS-LV110 về **chậu tròn Ø420 × 140** (`lavabo-tron`) theo ảnh thật mới; footer nhãn cột `#B3CEC7` | Mô hình thủ tục chỉ còn cho công cụ poster nội bộ (chunk riêng 17 KB, không tải trên site) |
| C9 (Đợt 7, 10/12) | **Chốt 3D: 6 tệp `.glb` CC0 sạch cho 9 SKU**, 17 SKU còn lại chỉ ảnh thật + Lightbox `<dialog>` (§2.0). Nắp/bệ bồn cầu mở 82°/80° không đâm xuyên két; ánh sáng Chrome dựng lại bằng Lightformer + negative-fill. Trang chủ: 4 chương + Peak dùng sân khấu ảnh thật, 3D chỉ mở qua nút `Xem 3D 360°` | Mô hình thủ tục/`.glb` lệch dáng không dùng thay thế |
| C5 | Trang chi tiết sản phẩm theo kiểu **Operate**: form WooCommerce là chính, Studio 3D chỉ là lớp tăng cường. Chất liệu đồng bộ hai chiều với **biến thể WooCommerce** |

### Đã học được gì và áp dụng ra sao

| Nguồn | Giữ | Bỏ |
|---|---|---|
| **motionsites.ai** (đã xem Roadster 3D, Sneaker Colourway Selector, Perfume Studio, Scroll Landing) | Mỗi màn hình đặt **một vật thể duy nhất** trên sân khấu tối, có bóng sàn và ánh đèn từ trên xuống. Chữ display cỡ lớn, tracking âm, kèm nhãn nhỏ viết hoa. Nhãn thông số nối với vật thể bằng **đường dẫn mảnh**. **Hàng chọn màu ngay dưới vật thể**. Nút dạng pill nhỏ, viền 1 px. Toàn trang đơn sắc, chỉ một màu nhấn | Hạt bụi lấp lánh, chữ viền rỗng (outline), banner khuyến mãi phát sáng neon |
| **motionsites.ai + studio.motionsites.ai – khảo sát lại Đợt 5** (xem Card Story, Perfume Studio, Smoothie Slider/“Berry” trên trang Studio) | **(1) Ảnh thật là vật thể 3D**: Card Story đặt ảnh chụp phẳng vào không gian phối cảnh, mỗi tấm ở một độ sâu khác nhau → GreenSink dùng ảnh sản phẩm thật tách nền làm từng lớp `translateZ`, không cần mô hình. **(2) Một vật thể chính + vật thể phụ lệch chiều sâu**: Smoothie Slider để chai ở giữa, quả mọng bay ở lớp trước/sau → mỗi chương có ảnh chính và thẻ thông số ở các lớp Z khác nhau (Đợt 5.1: 1 ảnh/chương, riêng Phụ kiện là bộ nhiều món); khi nghiêng/cuộn chúng tự lệch pha. **(3) Nền sáng trung tính, nhiều khoảng trắng, bóng mềm thay đường viền dày**: Perfume Studio dùng dải ảnh trên nền sáng, chữ lớn, tương phản nhẹ → nền `#FFFFFF`, khung sân khấu `#F6F7F6` viền 1 px, bóng sàn radial nhiều lớp, thẻ nổi bo 14 px | Banner khuyến mãi neon, nền tối gradient, chữ khổng lồ chạy ngang sau vật thể (che thông số) |
| **scroll-craft** | Viết feeling curve trước rồi mới chọn device. Một peak duy nhất. Không dùng cùng device hai chương liền nhau. Nhãn có schema cố định. Trang mobile được dàn lại riêng. Khi reduced-motion thì giảm chuyển động chứ không tắt hết. Chỉ animate `transform`/`opacity` | Mũi tên "cuộn xuống", bộ đếm `01 / 06`, eyebrow ở mọi mục, chữ gradient, hiệu ứng glow, gạch ngang dài (em dash) trong chữ hiển thị |
| **ui-ux-pro-max** | Độ tương phản ≥ 4,5:1, vùng chạm ≥ 44 px, focus nhìn thấy được, nhãn form hiển thị rõ, báo lỗi ngay cạnh ô nhập, breakpoint 375/768/1024/1440, icon SVG (Lucide). Với Three.js: duyệt `traverse` khi tải mô hình, `dispose` texture | Gợi ý tự động "Liquid Glass + Cormorant/Montserrat + nhấn vàng" (lệch bộ nhận diện đã chốt, và kính mờ thuần trang trí nằm trong refuse-list) |
| **cta.gallery** (đợt polish 09/12; xem lưới mẫu Twohands, Henceapp, Native Security) | Khối CTA tách hai vùng: **tiêu đề lớn bên trái, hành động bên phải**. Một nút chính đặc + một nút phụ viền, cùng chiều cao. Ngay dưới nút có **dòng tin cậy ngắn ghi sự thật kiểm chứng được** (không phải khẩu hiệu). Khoảng thở quanh CTA rộng hơn khoảng giữa các phần tử bên trong | Ảnh nền lớn sau chữ, sticker xoay, nút có hiệu ứng đổ bóng |
| **footer.design** (xem Lantern, The Content Architecture, chân trang 60fps) | **Ba tầng**: (1) câu chốt + hành động, (2) lưới cột liên kết chữ nhỏ có tiêu đề cột viết hoa, (3) **wordmark tràn ngang** ở đáy làm điểm kết thị giác, kèm dòng pháp lý cỡ nhỏ. Đường chia 1 px giữa các tầng | Minh họa vẽ tay, nền ảnh, footer động theo con trỏ |
| **60fps.design** (Segmented Control, Bottom Sheet, Counter) | **Viên chỉ báo trượt dùng chung** (shared element) cho tab/segmented thay vì đổi nền tức thì. Vào chậm hơn ra: mở 280 ms, đóng 180 ms. Số đếm đổi bằng chuyển động "rơi chữ số" ngắn. Nhấn nút co `scale(0.97)` | Lò xo nảy mạnh, confetti, glow, blur nền |
| **studio.motionsites.ai** | Xác nhận lại: sân khấu tối một vật thể, chữ display tracking âm, điều khiển pill viền mảnh | Thẻ preview gradient sặc sỡ |
| **fontshare.com** | Kiểm tra API `languages`: Satoshi, General Sans, Switzer, Cabinet Grotesk có ghi "Vietnamese" và Satoshi hiển thị được `Ộ Ữ Ệ Ẩ Đ`. **Quyết định: giữ Be Vietnam Pro.** Lý do: thêm họ font thứ hai tốn thêm woff2 trên đường LCP, trái nguyên tắc "một họ font", và chưa kiểm chứng đủ 100% glyph dấu chồng ở mọi độ đậm. Chỉ học **tỷ lệ**: nhãn chữ hoa 0,75rem/+0,08em, display tracking −0,035em, số dạng tabular | Font thứ hai, font display trang trí |
| **impeccable** | Trang chủ ở chế độ **Persuade**: màn hình đầu phải có hành động thật (ô tìm kiếm + Đặt lịch). Trang quản trị và checkout ở chế độ **Operate**: thế giới thương hiệu chỉ góp phần chữ, màu, mật độ và một điểm nhấn, còn bố cục và điều khiển giữ chuẩn | Không chạy launcher (cần tải file thực thi bên ngoài). Đã đọc trực tiếp tài liệu tham chiếu của skill |

---

## 1. Bộ nhận diện GreenSink (giả định)

### 1.1 Logo

Phần biểu tượng là **miệng chậu nhìn từ trên xuống**: một vòng bo tròn với lỗ thoát nước đặt lệch tâm, dùng màu nhấn. Phần chữ viết thường `greensink`, Be Vietnam Pro 600, tracking −0,04em. Khi giao file cuối, phần chữ phải chuyển thành path để logo sắc nét mà không phụ thuộc font.

```svg
<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 168 40" role="img" aria-label="GreenSink">
  <rect x="2" y="7" width="34" height="26" rx="13" fill="none" stroke="#0D100F" stroke-width="2.5"/>
  <circle cx="24" cy="20" r="3.2" fill="#1F4E46"/>
  <text x="46" y="27" font-family="Be Vietnam Pro" font-weight="600" font-size="21" letter-spacing="-0.84" fill="#0D100F">greensink</text>
</svg>
```

Biến thể: trên nền tối đổi nét và chữ sang `#F6F5F0`, lỗ thoát dùng `#8FB8AE`. Kích thước tối thiểu 96 px ngang. Favicon chỉ dùng phần biểu tượng.

### 1.2 Bảng màu

| Token | Hex | Vai trò | Tương phản |
|---|---|---|---|
| `--gs-stone` | `#111413` *(Đợt 5)* | Chữ chính | 18,5:1 trên `#FFFFFF` |
| `--gs-porcelain` | `#FFFFFF` *(Đợt 5)* | Nền chính toàn site (trang chủ, cửa hàng, danh mục, SP, giỏ, thanh toán, đặt lịch, tài khoản) | |
| `--gs-mist` / `--gs-surface` | `#F6F7F6` *(Đợt 5)* | Bề mặt phụ: khung sân khấu, tóm tắt đơn, khối dự toán; Showroom dùng `#F4F7F6`, Studio 3D mặc định `#F5F6F5` | |
| `--gs-moss` | `#1F4E46` | Xanh lục trầm: nút chính, liên kết, viền men (signature), focus | 8,6:1 trên `porcelain` → dùng được cho chữ |
| `--gs-moss-on-dark` *(phái sinh)* | `#8FB8AE` | Màu nhấn khi đặt trên nền tối (`moss` trên `stone` chỉ đạt 2:1, không dùng cho chữ) | 8,8:1 trên `stone` |
| `--gs-ink-soft` *(phái sinh)* | `#5A615E` *(Đợt 5)* | Chữ phụ, chú thích | 6,3:1 trên `#FFFFFF`, 5,9:1 trên `#F6F7F6` |
| `--gs-line` | `rgb(17 20 19 / 0.09)` *(Đợt 5)* | Đường kẻ / viền thẻ 1 px | |
| Footer `--gs-f-*` | nền `#163832` · chữ `#F6F7F6` · chữ phụ / nhãn cột `#B3CEC7` · kẻ `rgb(246 245 240 / .16)` *(Đợt 5.1; nhãn cột Đợt 6)* | Chân trang – khối nền tối duy nhất của site; nút CTA trắng chữ `#163832` (hover `#E8F0EE`), wordmark kem `opacity .45` | 11,9:1 · 7,6:1 · nút 12,8:1 |
| `--gs-danger` *(phái sinh)* | `#A23B2A` | Lỗi form, trạng thái Hủy | 6,0:1 |
| `--gs-warn` *(phái sinh)* | `#8A5A00` | Chờ đối soát, sắp hết hàng | 5,3:1 |

Quy tắc: tối đa **1 màu nhấn** trên mỗi màn hình; `moss #1F4E46` (hover `#163933`) chỉ cho CTA chính, gạch nhấn và con số tổng tiền. **Đợt 5 bỏ hẳn** các nền `#0E1D1A`, `#141817`, `#E7E4DB`, `#EFECE5`, class `gs-ch--dark`/`gs-warm` và nền moss của khối Showroom; khối dự toán và đầu khung chat cũng về nền sáng. **Đợt 5.1**: riêng footer chuyển nền xanh lục trầm `#163832` để khép trang, nút chat `Hỏi GreenSink` thêm viền sáng `1px rgb(255 255 255 / .28)` để nổi trên footer. Thành công dùng `moss`. Không dùng chữ gradient, glow hay kính mờ trang trí.

### 1.3 Chữ, khoảng trắng, viền

- **Be Vietnam Pro** (giấy phép OFL, tự host woff2, subset latin + vietnamese, 3 độ đậm 400/500/600). Dùng một họ font duy nhất cho cả display và body.
- Thang cỡ chữ:
  - Display `clamp(2.6rem, 6vw, 5.5rem)`, weight 600, tracking −0,035em, **line-height 1,08**. Tiếng Việt có dấu chồng (Ộ, Ữ) nên không hạ xuống 0,94 như chữ Latin.
  - H2 `clamp(2rem, 4vw, 3.25rem)`, line-height 1,12.
  - Body 1rem/1,6 (tối thiểu 16 px), độ dài dòng 62ch.
  - Nhãn chữ hoa 0,75rem, tracking +0,08em.
  - Giá và kích thước mm dùng `font-variant-numeric: tabular-nums`.
- Khoảng trắng theo thang 4 px. Khoảng trên tiêu đề lớn hơn khoảng dưới. Mục trên desktop dùng `clamp(6rem, 12vh, 10rem)`, trên mobile 4rem.
- Đường kẻ 1 px `--gs-line`. Khung media vuông góc (radius 0). Nút pill cao 44 px. Ô nhập radius 6 px. **Không đổ bóng UI**; bóng duy nhất trên trang là bóng sàn của vật thể 3D.
- Chuyển động UI: hover 150 ms, nhấn `scale(0.97)`, easing `cubic-bezier(0.23,1,0.32,1)`. Mở lớp phủ (drawer, popover, chat, thanh So sánh) 280 ms, đóng 180 ms. Viên chỉ báo trượt cho mọi nhóm nút chọn một (tab Ảnh/3D, góc camera, nắp bồn cầu). Chỉ animate `transform`/`opacity`. Không dùng `transition: all`. Lớp phủ dùng viền 1 px thay cho đổ bóng.
- Tailwind dùng prefix `gs:`, **không nạp preflight**, chỉ áp trong `.gs-scope`, nên form WooCommerce giữ nguyên style của Storefront. Token màu và font khai báo trong `@theme`.

---

## 2. Mô hình 3D trong Studio

### 2.0 Đợt 7 (chốt cuối) – 6 tệp `.glb` CC0 sạch cho 9 SKU

| Tệp `assets/models/` | Mã `_gs_model` → SP | Nguồn CC0 | Tương tác |
|---|---|---|---|
| `bon-cau.glb` | `bon-cau` (BC101, BC512, BC618), `bon-cau-hai-khoi` (BC310) | [Innerscene – Close-coupled WC with seat](https://www.innerscene.com/tools/library/3d-parts/close-coupled-wc-with-seat-d83cd74a) (bỏ ống cấp nước) | Đóng nắp / Mở nắp / Mở bệ ngồi – bản lề quay quanh trục thật của nắp (node `Lid…`, `Seat ring…`); **nắp mở 82°, bệ 80°** để nắp dựng gọn trước két, không đâm xuyên két nước |
| `bon-cau-treo-tuong.glb` | `bon-cau-treo-tuong` (BC205) | [Innerscene – Wall-hung WC](https://www.innerscene.com/tools/library/3d-parts/wall-hung-wc-with-concealed-cistern-frame-and-flush-plate-3bf059f0) (bỏ két âm, khung, mặt nút xả) | Nắp 82° + bệ 80° như trên |
| `lavabo.glb` | `lavabo-tron` (LV110) | [Innerscene – Round vessel basin](https://www.innerscene.com/tools/library/3d-parts/countertop-vanity-with-round-vessel-basin-on-a-timber-top-67ae8f26) (bỏ tủ, ngăn kéo, mặt gỗ, vòi rời) | Kích thước mm đo thân chậu |
| `sen-cay.glb` | `sen-cay` (SV100) | [Innerscene – Thermostatic shower set](https://www.innerscene.com/tools/library/3d-parts/thermostatic-shower-set-with-rail-hand-shower-and-rain-head--e7d9be9b) (bỏ mảng tường) | – |
| `voi-lavabo-cao.glb` | `voi-lavabo-cao` (SV315) | [Innerscene – Tall basin mixer](https://www.innerscene.com/tools/library/3d-parts/tall-basin-mixer-for-vessel-basins-chrome-22df362c) | – |
| `voi-bep.glb` | `voi-bep` (SV505) | [Innerscene – Pull-down kitchen mixer](https://www.innerscene.com/tools/library/3d-parts/high-arch-pull-down-spray-kitchen-mixer-chrome-40ed5589) | – |

**17 SKU còn lại** (`_gs_model` rỗng – BC420, BC701, LV220, LV305, LV430, LV512, LV618, SV210, SV420, SV612, SV708, PK100, PK210, PK305, PK410, PK512, PK620): ẩn tab `Mô hình 3D 360°` / nút `Xem 3D`, chỉ hiện **ảnh thật + Lightbox phóng to dùng `<dialog>` gốc** kèm thông số kỹ thuật; không dùng mô hình lệch dáng. REST `/greensink/v1/products/filter` trả `model` + `has3d` cho từng thẻ. Đã loại 6 tệp không khớp ảnh (`lavabo-ban-am`, `lavabo-treo-tuong`, `lavabo-chan-dung`, `lavabo-tu`, `voi-lavabo`, `pk-lo-giay`; > 2,1 MB).

**Ánh sáng Chrome (Đợt 7, `three/stage.tsx` + `three/glb.ts`):** chỉ dùng `<Lightformer>` (0 CDN, không HDR): vòm studio trung tính `#DFE3E1`, softbox bản rộng quanh đường chân trời, 3 dải negative-fill tối `#181C1B`/`#222625` và 1 vệt sáng dọc cường độ 4,0 tạo vệt chuyển sắc gương trên trụ vòi đứng. Vật liệu kim loại của `.glb`: metalness 1, roughness ≤ 0,08, envMapIntensity 1,25; sứ envMapIntensity 0,85.

Quy trình: tải về `dl/` cách ly → `scripts/prune-glb.py` bỏ node thừa (giữ nguyên byte lưới + texture, ghi nguồn vào `asset.copyright`) →
`node scripts/check-glb.mjs` render 2 góc để duyệt mắt. Ánh xạ mã → tệp nằm ở `Home::glb()` (PHP, một nguồn duy nhất; `GLB_ALIAS`: `bon-cau-hai-khoi` → `bon-cau`, `lavabo-tron` → `lavabo`);
`frontend/src/three/glb.ts` chuẩn hoá + đổi tông hoàn thiện nhẹ (Xám đá: sứ `#9A9B96`; Đen nhám: sứ `#232524`, kim loại `#2A2C2B` nhám 0,55), giữ texture gốc.
Chi tiết nguồn/giấy phép: `assets/models/CREDITS.md`.

### 2.1 Mô hình thủ tục (trước Đợt 6 – nay chỉ dùng cho công cụ poster nội bộ)

**Quy ước chung**
- 1 đơn vị = 1 m. Gốc tọa độ đặt tại tâm điểm chạm sàn.
- Mỗi mô hình là một hàm TypeScript trả về `Group` gồm 3 nhóm lưới theo **slot hoàn thiện**: `ceramic`, `metal`, `stone`.
- `LatheGeometry`: **64 phân đoạn quanh trục**, profile lấy mẫu 48 điểm từ `SplineCurve`.
- `ExtrudeGeometry`: `curveSegments 32`, `bevelSegments 8`.
- `TubeGeometry`: `tubularSegments 128`, `radialSegments 24`.
- Sau khi dựng: `mergeVertices` rồi `computeVertexNormals`, để mặt cong mượt và không lộ cạnh đa giác.
- Geometry chỉ dựng **một lần** rồi dùng lại. Dispose khi thoát.
- **Cấm khối hộp thô.** Mọi cạnh lộ ra đều phải có bevel hoặc profile bo.
- **Đường `.glb`:** từ Đợt 6 là mặc định – xem §2.0 (chốt Đợt 7: 6 tệp / 9 SKU).

| Mô hình | Bộ phận → kỹ thuật dựng | Kích thước tiêu biểu (mm, giả định) |
|---|---|---|
| `bon-cau` (bồn cầu một khối) | **Chân đế**: Lathe profile thon dần, scale x 0,62 thành mặt oval. **Lòng bồn**: Lathe vỏ mỏng có gờ miệng cuộn, scale z 1,3. **Nắp + bệ ngồi**: Extrude từ Shape oval dày 18 mm, bevel 4 mm. **Két nước**: Extrude hình chữ nhật bo góc r30, bevel 12 mm. **Nút xả**: Lathe Ø38 (slot `metal`). *Đợt 5.1 (khớp ảnh GS-BC101)*: thân sau là **loft** 8 mặt cắt (`geo.ts › loft`) loe đúng biên dạng thân bồn, lùi theo vách hốc lòng bồn → mặt bên liền một khối, không khe; két thấp gọn 372–712 mm, góc bo r72; nắp dày 30 mm bo theo miệng bồn; vẫn mở nắp/bệ 95° và lòng bồn rỗng | 690 sâu × 370 rộng × 760 cao |
| `lavabo` (chậu đặt bàn) | **Chậu**: Lathe profile kín gồm thành ngoài và thành trong dày 8 mm, miệng bo tròn. **Lỗ thoát**: Lathe Ø40 `metal`. **Mặt đá**: Extrude 900×500×30, bevel 2 mm (`stone`). **Vòi cao**: thân Lathe, cổ vòi là Tube chạy theo cung tròn, cần gạt Lathe | Chậu Ø420 × 140; mặt bàn 900 × 500. Biến thể `lavabo-vuong` (GS-LV110, Đợt 5.1): chậu chữ nhật bo góc thành mỏng 500 × 380 × 140 + vòi đứng thân vuông |
| `sen-voi` (bộ sen cây) | **Thanh trượt**: Tube r11 chạy theo CatmullRom (cao 1100, cút 90° vươn ra 300). **Bát sen**: Lathe Ø250 dày 8 mm, mép vát, có 120 lỗ phun dựng bằng `InstancedMesh`. **Tay sen**: Lathe. **Dây sen**: Tube r7 chạy theo đường võng tự nhiên. **Củ sen**: Lathe Ø60 + cần gạt Extrude | Cao 1100; bát Ø250 |
| `phu-kien` (bộ 4 phụ kiện) | **Thanh vắt khăn**: Tube thẳng 600 + 2 chân bắt tường Lathe. **Lô giấy**: Tube cung + đế Lathe Ø55. **Móc áo**: Tube cong chữ S. **Kệ xà phòng**: Lathe đĩa nông Ø110 (`ceramic`) + vòng giữ Torus (`metal`). **Mảng tường nền**: tấm Extrude `mist` | Thanh vắt khăn dài 600 |

### 2.2 Bốn vật liệu `MeshPhysicalMaterial`

| Mã | Vật liệu | Thông số chính |
|---|---|---|
| M1 | **Sứ trắng bóng** | color `#F4F3EE`, roughness 0,08, metalness 0, clearcoat 1, clearcoatRoughness 0,04, ior 1,5 |
| M2 | **Xám đá mờ** | color `#8E8F8A`, roughness 0,85, metalness 0, clearcoat 0; normal map nhiễu 256 px sinh bằng canvas (không cần tải) |
| M3 | **Đen nhám** | color `#1A1C1B`, roughness 0,6, metalness 0,15, clearcoat 0,1 |
| M4 | **Chrome** | color `#E6E7E8`, roughness 0,05, metalness 1, envMapIntensity 1,2 |

**Preset hoàn thiện** gắn với thuộc tính biến thể WooCommerce `pa_hoan-thien`. Mỗi preset gán một cặp (vật liệu cho slot ceramic, vật liệu cho slot metal):

| Preset | Slot ceramic | Slot metal |
|---|---|---|
| `trang-chrome` | M1 | M4 |
| `xam-da` | M2 | M4 |
| `den-nham` | M3 | M3 |
| `chrome` (sản phẩm toàn kim loại) | – | M4 |

Studio chỉ hiện những preset mà sản phẩm **thật sự có biến thể**, nên giá và tồn kho luôn đúng.

### 2.3 Ánh sáng & đổ bóng

- **`<Environment resolution={256} frames={1}>` chỉ gồm các `<Lightformer>`**. Tuyệt đối không dùng `preset`, vì preset tải file HDR từ CDN.
  - Đèn chính: tấm phẳng 4×1 m đặt phía trên, cường độ 2,5.
  - Hai dải viền dọc hai bên, cường độ 1,2.
  - Một vòng `ring` phía sau, cường độ 0,6.
  - Một tấm phản xạ sàn màu `#F6F5F0`, cường độ 0,3.
- `<ContactShadows opacity={0.42} blur={2.6} far={1.2} resolution={512} frames={1} color="#0D100F">`, tính bóng một lần.
- Renderer: tone mapping `AgX` (dự phòng ACES), sRGB, `localClippingEnabled = true` (cần cho signature move).

---

## 3. Storyboard

### 3.1 Trang chủ: scrollytelling 4 chương (GSAP ScrollTrigger + Lenis)

**Feeling curve** (viết trước khi chọn device):

| Chương | Cảm xúc | Điều gì trên màn hình tạo ra cảm xúc đó |
|---|---|---|
| Hero · Ch.1 Bồn cầu | Tự tin, rõ ràng | Vật thể sắc nét. Giá và hành động thấy ngay, không phải đoán |
| Ch.2 Lavabo | Tò mò | Camera xoay quanh, đường kích thước tự vẽ ra |
| Ch.3 Sen vòi | Sảng khoái, nhẹ nhõm | Camera trượt dọc thanh sen từ củ sen lên bát sen |
| Ch.4 Phụ kiện | Gọn gàng, vui | Các món ở dạng tách rời, rồi tự lắp vào mảng tường. Chương ngắn, tạo khoảng lặng trước peak |
| **Kết · Trọn bộ (PEAK)** | **Thỏa mãn, "mình làm được"** | 4 vật thể trượt vào thành một góc phòng tắm hoàn chỉnh. Sổ dự toán bên phải cộng từng dòng bằng giá thật |

> Câu khách kể lại với người khác: **"Đó là trang mà kéo xuống thì phòng tắm tự lắp ráp và báo luôn tổng tiền."**

> **Đợt 5 (09/12/2026) thay toàn bộ phần dưới đây** cho trang chủ. Bản cũ (canvas WebGL cố định, lưới dây "Tráng men", nhịp nền tối/sáng) đã gỡ: `three/HomeScene.tsx`, `lib/tone.ts`, `assets/posters/`.

| Phần | Bố cục | Chuyển động (desktop ≥ 768 px, không reduced-motion) | Ảnh thật (`assets/stage-real/`) |
|---|---|---|---|
| **Hero** | 2 cột: chữ + ô tìm kiếm + "Đặt lịch tư vấn" bên trái; sân khấu 3D bên phải | Cả sân khấu nghiêng `rotateX/rotateY` ±6° theo chuột (`gsap.quickTo`, 0,9 s); tường nền −180 px, bóng sàn −10 px, ảnh +60 px, 3 thẻ thông số +110…+190 px nên tự lệch pha. Cuộn rời Hero: các lớp tách xa theo chiều sâu | `bon-cau-hero.webp` (đúng mẫu GS-BC101 trong sổ dự toán), `fetchpriority="high"` |
| **4 chương** Bồn cầu · Lavabo · Sen vòi · Phụ kiện | 2 cột xen kẽ trái/phải; nhãn schema giữ nguyên | ScrollTrigger `scrub 0.6` trên từng sân khấu: vào khung `rotateY ±24° → 0`, `translateZ −240 → 0`, `scale .94 → 1`; ảnh chính parallax `y 56 → −48`; thẻ (và ảnh phụ ở chương Phụ kiện) đi từ sau ra trước theo `--z` của chính nó; bóng sàn `scaleX .55 → 1`; rời khung xoay nhẹ chiều ngược lại. Nút `Xem 3D 360°` góc trên phải mở modal Three.js | Đợt 5.1: 1 ảnh/chương đúng mẫu tiêu biểu – `bon-cau-hero` (GS-BC101), `lavabo-a` (GS-LV110 – Đợt 6: ảnh thật mới, chậu tròn), `sen-voi-a` (GS-SV100); Phụ kiện `phu-kien-a` + `giay`, `ring`, `moc` |
| **Peak "Trọn bộ"** | Ảnh phòng tắm thật trong khung kiến trúc sáng + 4 thẻ ảnh thật ghim trên ảnh; sổ dự toán bên phải | Khung showroom ngả `rotateX 14° → 0` khi tới; section cao 230vh, khối nội dung `sticky`; theo `PEAK_ARRIVALS` từng thẻ ảnh bay từ `−220 px` vào chỗ, dòng sổ sáng lên, tổng cộng dồn; món vừa tới nổi `translateZ +130 px`. Di chuột / focus vào dòng sổ ↔ thẻ tương ứng nổi lên | `showroom-1280/760.webp` + 4 ảnh mẫu tiêu biểu |
| Showroom, chính sách | Nền sáng `#F4F7F6` / `#FFFFFF` | Không | — |
| Footer *(Đợt 5.1)* | Nền xanh lục trầm `#163832`, chữ kem | Không | — |

**Kỹ thuật chung:**
- Mỗi sân khấu là khung `aspect-ratio` cố định + `perspective: 1400px`; `.gs-scene__rig` mang `transform-style: preserve-3d`. Độ sâu tĩnh của từng lớp đặt bằng thuộc tính CSS `translate: 0 0 var(--z)`; GSAP gộp `translate` vào `transform` ở lần tween đầu nên mọi tween `z` tính **tương đối** theo `--z`.
- Chỉ animate `transform`/`opacity`; `opacity` đặt trên lớp lá, không đặt trên rig (opacity < 1 làm phẳng cả cảnh `preserve-3d`).
- Chiều cao Peak (230vh + sticky) quyết định bằng media query + class `gs-js` do `boot.js` gắn trước lần vẽ đầu → JS chạy không gây CLS.
- Không còn chunk Three.js trên trang chủ lúc tải: `mount-*.js` (≈ 981 KB) chỉ tải khi bấm `Xem 3D 360°`.
- Ảnh tách nền: `python scripts\make-stage-real.py` (flood-fill nền trắng 255 từ biên, loang tối đa 4 px qua quầng nhiễu nén, alpha mép làm mượt + khử viền trắng; món chrome có lỗ rỗng dùng chế độ "nhìn xuyên"; mỗi ảnh ≤ 65 KB; contact sheet kiểm mắt `tests/preview_batch5/stage-real-check.png`).

**Mobile (< 768 px):** bố cục dọc bằng chính bộ ảnh thật, sân khấu giữ độ sâu tĩnh nhưng không nghiêng theo chuột, không scrub; Peak không ghim, đủ 4 thẻ và tổng tiền ngay; `Xem 3D 360°` mở modal như desktop. Lenis tắt trên cảm ứng.

**`prefers-reduced-motion`:** không Lenis, không scrub, không nghiêng; ảnh thật tĩnh, thẻ Peak không bay khi hover. Nội dung và thứ tự đọc giữ nguyên.

### 3.2 Studio 3D 360° trên trang chi tiết sản phẩm

```text
┌──────────────── 7 cột ────────────────┐┌──────── 5 cột ────────┐
│ [Poster WebP = LCP] → canvas khi chạm  ││ Tên SP · SKU           │
│         "Xem 3D" (mobile)              ││ Giá (theo biến thể)    │
│       hoặc tự tải khi rảnh (desktop)   ││ Tình trạng kho         │
│                                        ││ Hoàn thiện: ● ● ● ●   │ ← form biến thể Woo
│  [Chính diện] [3/4] [Từ trên] [⟲]     ││ [Thêm vào giỏ]         │
│  [□ Kích thước mm]  ● ● ● ● (swatch)   ││ [Đặt lịch xem mẫu]     │
└────────────────────────────────────────┘└────────────────────────┘
```

- **Đợt 6:** tab `Mô hình 3D 360°` chỉ hiện khi mã `_gs_model` có `.glb` thật (`Home::glb`); nút nắp bồn cầu chỉ hiện cho mã `bon-cau*` có tệp. Mô hình tải bất đồng bộ (0 CDN), poster ảnh thật vẫn là LCP.
- **Xoay 360°:** `OrbitControls` có damping. Góc nhìn dọc bị giới hạn 10°–85°, zoom trong khoảng 0,8×–1,6×. Phím ← → xoay 15° mỗi lần.
- **3 góc camera nhanh:** Chính diện, 3/4 (35°), Từ trên. Tween GSAP 600 ms, sau đó gán `aria-pressed`.
- **Khung kích thước mm:** 3 đoạn thẳng kèm nhãn lấy từ trường Kích thước của WooCommerce. Nếu SP thiếu kích thước thì ẩn nút này.
- **Đổi 4 chất liệu:** swatch và form biến thể Woo đồng bộ **hai chiều**:
  - Chọn swatch → gán giá trị cho `<select>` thuộc tính và kích hoạt `change`.
  - Form phát `found_variation` → cập nhật vật liệu trong 3D.
- **Tối thiểu:** nút ≥ 44 px, có `aria-label`. Canvas có `role="img"` và mô tả chữ thay thế. Phím Tab đi qua mọi điều khiển.
- **Fallback (WebGL không khả dụng, mất context, máy yếu, reduced-motion):** dùng thư viện ảnh Woo kèm **bản vẽ SVG 2 hình chiếu** (chính diện, cạnh) sinh từ kích thước mm. Thông tin vẫn đầy đủ, không có màn hình trống.
- **Safari/iOS:** giới hạn dpr 1,5, không dùng vật liệu transmission. Bắt sự kiện `webglcontextlost` để chuyển sang fallback. Dispose khi rời trang.

---

## 4. Bản đồ tính năng

### 4.1 18 yêu cầu Bắt buộc

| Mã | Hiện thực | Nơi xuất hiện |
|---|---|---|
| YC-01 Danh mục | WooCommerce danh mục + template Storefront có style lại | `/cua-hang`, `/danh-muc/*`, 4 chương trang chủ |
| YC-02 Chi tiết SP | Woo + Studio 3D + kích thước mm + tồn kho | Trang SP |
| YC-03 Tìm kiếm | Woo search + **Live Search** (E-01) bỏ dấu qua `_gs_norm` | Header, hero |
| YC-04 Lọc loại/thương hiệu/giá | **AJAX Filter** (E-03); không có JS thì dùng form GET thường | Cửa hàng, danh mục |
| YC-05 Giỏ hàng | Woo cart + **Mini-Cart Drawer** (E-02) | Mọi trang |
| YC-06 Không bắt buộc tài khoản | Bật "Cho phép thanh toán không đăng nhập" của Woo | Checkout |
| YC-07 VNPAY | Gateway `gs_vnpay` (sandbox giả lập, QĐ-TT) | Checkout |
| YC-08 MoMo | Gateway `gs_momo` (sandbox giả lập) | Checkout |
| YC-09 Chuyển khoản | Woo BACS, STK giả lập, đơn ở trạng thái chờ đối soát | Checkout, Dashboard |
| YC-10 COD | Woo COD | Checkout |
| YC-11 Đặt lịch showroom | Plugin + **Lưới khung giờ** (E-06) | `/dat-lich`, trang SP, chatbot |
| YC-12 Đặt lịch khảo sát | Plugin + lưới 120 phút + địa chỉ | `/dat-lich` |
| YC-13 Quản trị SP | Woo admin (vai trò `nhanvien_banhang`) | wp-admin |
| YC-14 Quản trị đơn | Woo đơn hàng HPOS | wp-admin |
| YC-15 Quản trị lịch hẹn | Plugin "GreenSink › Lịch hẹn" (lọc, phân công, đổi trạng thái, xem nhật ký) | wp-admin |
| YC-16 Phân quyền | Vai trò `nhanvien_banhang` + cap riêng (xem 01 §3.3) | wp-admin |
| YC-17 6 trang chính sách | 6 Trang WP (seed); văn bản chỉ ghi "theo quy định pháp luật hiện hành" (QĐ-PL) | Footer, checkout, chatbot |
| YC-18 Quản lý nội dung trang | Trang/Danh mục/Cài đặt plugin cấp dữ liệu cho giao diện 3D (01 §3.2) | wp-admin |
| PC-05 bổ sung | **Ô đồng ý xử lý DLCN** bắt buộc trên checkout + đặt lịch, lưu `consent_at` (QĐ-DL) | Checkout, `/dat-lich` |

### 4.2 Tính năng nâng cao trải nghiệm (mức Mong muốn, khai ở 15.1)

| Mã | Tính năng | Hỗ trợ YC | Mô tả ngắn |
|---|---|---|---|
| E-01 | **Live Search** | YC-03 | Debounce 200 ms, gõ không dấu vẫn ra kết quả, dropdown có ảnh + giá, điều hướng bằng phím |
| E-02 | **Mini-Cart Drawer** | YC-05 | Store API, sửa số lượng ngay trong drawer, giữ focus trong drawer, đóng bằng Esc |
| E-03 | **AJAX Filter** | YC-04 | Đồng bộ tham số lên URL nên chia sẻ link và nút Back vẫn đúng; có trạng thái "không có kết quả" |
| E-04 | **So sánh 3 SP** | YC-02 | Lưu ID ở `localStorage`; bảng so sánh lấy thuộc tính Woo, kích thước mm, giá, kho |
| E-05 | **Dự toán trọn bộ phòng tắm** | YC-05, YC-12 | Chọn 1 SP mỗi nhóm kèm hoàn thiện. **Tổng tính phía máy chủ** (`/estimate`). Hai nút "Thêm cả bộ vào giỏ" và "Đặt lịch khảo sát" |
| E-06 | **Lưới khung giờ đặt lịch** | YC-11, YC-12 | Hiện số chỗ còn lại trên tối đa 2. Chủ nhật và ngày đã qua bị khóa, có kèm lý do hiển thị |
| E-07 | **Trang Tra cứu** | YC-14, YC-15 (phía khách) | Nhập mã + SĐT để xem trạng thái lịch/đơn. Không hiện địa chỉ |
| E-08 | **Chatbot cục bộ** | QĐ-CB | Xem 02 §WF-03. Bong bóng góc phải dưới, mở bằng bàn phím được |
| E-09 | **Bảng điều khiển vận hành** (`/wp-admin`, chế độ Operate) | YC-14, YC-15 | Bốn thẻ: *Lịch hôm nay*, *Chờ xác nhận*, *Đơn chờ đối soát CK*, *Sắp hết hàng (≤ 3)*. Admin thấy thêm "Câu hỏi chatbot chưa trả lời được". Dùng bảng và nút chuẩn của WP admin |
| E-10 | **Studio 3D 360°** | YC-02 | Xem mục 3.2 |

### 4.3 Sơ đồ trang

Trang chủ · Cửa hàng/Danh mục · Chi tiết SP · Giỏ · Thanh toán · Đặt lịch · Tra cứu · Dự toán · So sánh · Giới thiệu (nhà tài trợ Ông Nguyễn Minh Khang) · Showroom/Liên hệ · 6 trang chính sách · Tài khoản (không bắt buộc).

### 4.4 Checklist trước khi bàn giao giao diện

Kiểm tra đủ các mục sau:
- Tương phản ≥ 4,5:1.
- Focus 2 px màu `moss`, offset 2 px.
- Vùng chạm ≥ 44 px.
- Nhãn form luôn hiển thị; lỗi báo cạnh ô nhập.
- Ảnh có `alt` lấy từ thư viện media.
- Không dùng emoji làm icon (dùng Lucide SVG, tree-shake).
- Breakpoint 375/768/1024/1440, không có cuộn ngang.
- Reduced-motion hoạt động đúng.
- Lighthouse Mobile: LCP ≤ 2,5 s trên trang chủ + trang SP.
- Console 0 error với cả 3 vai trò: khách, `nhanvien_banhang`, admin.
- `debug.log` = 0 byte.
