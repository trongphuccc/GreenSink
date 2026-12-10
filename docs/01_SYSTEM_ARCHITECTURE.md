# 01 – Kiến trúc hệ thống GreenSink (WordPress Hybrid 3D)

> v1.0 · 08/12/2026 · Căn cứ: `PROJECT_BRIEF.md` v1.0 (LOCKED). Tài liệu thiết kế, **chưa có code**.

## Quyết định chính (đọc 30 giây)

| # | Quyết định | Lý do |
|---|---|---|
| A1 | **WordPress 6.x + WooCommerce (HPOS bật) + theme cha Storefront**; theme con `greensink-child` | PC-04; Storefront là theme cổ điển chính chủ WooCommerce, ổn định với template hook |
| A2 | **Checkout cổ điển (shortcode `[woocommerce_checkout]`)**, không dùng Checkout Block | Gateway giả lập + ô đồng ý DLCN viết bằng PHP thuần, không phải viết thêm tích hợp React cho Blocks |
| A3 | Nghiệp vụ riêng (đặt lịch, chatbot, 2 gateway, REST, dashboard) gom **1 plugin** `greensink-booking`, PHP 8.2 OOP, MVC-lite, PSR-4 tự nạp | Tách logic khỏi giao diện; đổi theme không mất dữ liệu |
| A4 | Giao diện = **PHP render HTML thật** + **React "islands"** gắn vào từng vùng (không SPA) | SEO, LCP, form Woo giữ nguyên; React chỉ ở nơi cần tương tác |
| A5 | Vite build ra `assets/dist/` + `manifest.json`, **commit bản build**; giảng viên không cần Node.js | D2 |
| A6 | **0 CDN ngoài**: font, GSAP, Three, môi trường ánh sáng đều tự host / sinh thủ tục | CLAUDE.md; chạy offline trên XAMPP |
| A7 | Dữ liệu nội dung lấy từ **trường gốc của WP/Woo** (trang, danh mục, kích thước, biến thể); chỉ thêm 1 meta `_gs_model` | YC-13, YC-18: nhân viên sửa bằng UI quen thuộc |

---

## 1. Sơ đồ kiến trúc 3 lớp

```mermaid
flowchart TB
  subgraph Client["Trình duyệt (Chrome/Safari/Edge · Android/iPhone)"]
    HTML["HTML do PHP render<br/>ảnh thật Hero = phần tử LCP"]
    ISL["React islands (TS + Tailwind gs:)<br/>LiveSearch · MiniCart · Filter · SlotPicker<br/>Lookup · Compare · Estimator · ChatWidget"]
    S3D["Chunk 3D tải lười<br/>Three.js + R3F + drei<br/>HomeStory · ProductStudio"]
    MOT["GSAP ScrollTrigger + Lenis"]
    HTML --> ISL --> S3D
    ISL --- MOT
  end

  subgraph Present["Lớp 3 – Giao diện: themes/greensink-child"]
    TPL["Templates PHP<br/>front-page · single-product hooks<br/>page-dat-lich · page-tra-cuu"]
    ASSET["inc/Assets.php<br/>đọc manifest.json → enqueue module"]
    BOOT["inc/Boot.php<br/>GS_BOOT (wp_localize_script): restUrl, nonce,<br/>chương trang chủ, cấu hình 3D sản phẩm"]
    DIST["assets/dist/ · stage-real/ · fonts/"]
  end

  subgraph Biz["Lớp 2 – Nghiệp vụ: plugins/greensink-booking"]
    REST["Rest/ – namespace greensink/v1"]
    CTRL["Controllers/ – màn hình wp-admin, trang mô phỏng thanh toán"]
    SVC["Services/ – Slot, Appointment, Chatbot,<br/>Normalizer, Intent, Estimate, Roles, Consent"]
    MDL["Models/ – Appointment, AppointmentLog, ChatLog<br/>(chỉ $wpdb->prepare)"]
    GW["Gateways/ – VNPAY Sandbox, MoMo Sandbox<br/>(extends WC_Payment_Gateway)"]
    VIEW["Views/ – template PHP admin + mô phỏng cổng"]
    DBM["Database/ – Schema (dbDelta), Seeder"]
    REST --> SVC --> MDL
    CTRL --> SVC
    CTRL --> VIEW
    GW --> SVC
  end

  subgraph Core["Lớp 1 – Lõi: XAMPP (Apache 2.4 · PHP 8.2 · MariaDB)"]
    WP["WordPress core<br/>users · posts · options · REST · cron"]
    WC["WooCommerce<br/>sản phẩm · giỏ · checkout · đơn HPOS · tồn kho<br/>BACS (YC-09) · COD (YC-10)"]
    DB[("MariaDB greensink<br/>wp_* + wp_wc_* + wp_gs_*")]
    WP --- WC --- DB
  end

  Client -- "HTTP GET trang" --> TPL
  Client -- "fetch JSON + X-WP-Nonce" --> REST
  TPL --> ASSET --> DIST
  TPL --> BOOT
  Present -- "hàm WP/Woo" --> Core
  Biz -- "hooks, WC API, $wpdb" --> Core
```

Luồng một trang: Apache → WordPress → template PHP của theme con in **HTML đầy đủ** (tiêu đề, giá, nút, form Woo) + `<img>` ảnh thật → trình duyệt vẽ LCP → script module nhỏ gắn React vào các `<div data-gs-island="...">` → chunk Three.js chỉ tải khi khách mở Studio 3D / modal Xem 3D (mục 3.1).

---

## 2. Cây thư mục dự án

```text
C:\GreenSink_Web3D\
├─ CLAUDE.md
├─ docs/                          PROJECT_BRIEF · 01 · 02 · 03 · (sau: 04_TEST_CASES, INSTALL, AI_LOG)
├─ inputs/                        tài liệu gốc – chỉ đọc
├─ src/
│  ├─ plugins/greensink-booking/
│  │  ├─ greensink-booking.php    header plugin, autoload PSR-4, activation/deactivation hook
│  │  ├─ uninstall.php            xóa bảng wp_gs_* + options (chỉ khi gỡ hẳn)
│  │  ├─ src/                     namespace GreenSink\Booking\
│  │  │  ├─ Plugin.php            bootstrap, đăng ký hook theo module
│  │  │  ├─ Database/             Schema.php (CREATE TABLE/dbDelta) · Seeder.php
│  │  │  ├─ Models/               Appointment · AppointmentLog · ChatLog
│  │  │  ├─ Services/             SlotService · AppointmentService · ChatbotService
│  │  │  │                        VietnameseNormalizer · IntentClassifier · EstimateService
│  │  │  │                        Roles · ConsentService · RateLimiter
│  │  │  ├─ Controllers/          Admin/{Dashboard,Appointments,ChatLogs}Controller
│  │  │  │                        Front/PaymentMockController
│  │  │  ├─ Rest/                 RestRouter + 1 lớp/endpoint (mục 3.3)
│  │  │  └─ Gateways/             AbstractMockGateway · VnpaySandbox · MomoSandbox
│  │  └─ Views/                   admin/*.php · front/payment-mock.php · emails/*.php
│  └─ themes/greensink-child/
│     ├─ style.css · functions.php (chỉ require inc/*)
│     ├─ inc/                     Assets.php · Boot.php · Woo.php (hook template) · Setup.php
│     ├─ front-page.php · page-dat-lich.php · page-tra-cuu.php · page-du-toan.php
│     ├─ woocommerce/             override tối thiểu (ưu tiên dùng hook thay vì override)
│     │  ├─ package.json · vite.config.ts · tsconfig.json
│     │  └─ src/  main.ts · islands/*.tsx · three/{models,materials,stage}/* · motion/* · lib/* · styles/app.css
│     └─ assets/
│        ├─ dist/                 BẢN BUILD (commit) + manifest.json
│        ├─ stage-real/           Ảnh sản phẩm thật tách nền (WebP trong suốt ≤ 65 KB) cho Sân khấu 3D trang chủ
│        └─ fonts/                Be Vietnam Pro woff2 (latin + vietnamese, 400/500/600)
├─ frontend/                      MÃ NGUỒN Vite (ngang hàng src/, nộp kèm, không cần để chạy)
│  ├─ package.json · vite.config.ts (outDir: ../src/themes/greensink-child/assets/dist) · tsconfig.json
│  └─ src/  main.ts · islands/*.tsx · three/{models,materials,stage}/* · motion/* · lib/* · styles/app.css
├─ database/
│  ├─ greensink.sql               bản dump nộp bài (D2)
│  └─ seed/                       products.csv (dữ liệu giả lập) · policies/*.md (6 trang chính sách)
├─ scripts/                       setup.ps1 · link-src.ps1 (junction vào htdocs) · build.ps1
│                                 export-db.ps1 · package.ps1 · render-posters.mjs · make-stage-real.py
└─ tests/
   ├─ php/                        self-check assert: normalizer, intent, slot capacity, chữ ký gateway
   ├─ e2e/                        Playwright: mua hàng 4 cổng, đặt lịch, phân quyền, console 0 lỗi
   └─ perf/lighthouse.ps1         đo LCP Mobile (PC-02)
```

Cài đặt runtime: WordPress nằm ở `C:\xampp\htdocs\greensink\`; `scripts/link-src.ps1` tạo **directory junction** `wp-content/plugins/greensink-booking` và `wp-content/themes/greensink-child` trỏ về `src/` → sửa một nơi, không copy tay.

---

## 3. Giải pháp cho 3 ràng buộc sống còn

### 3.1 LCP ≤ 2,5 s trên di động (PC-02) – Poster-First + Lazy 3D

**Nguyên tắc:** phần tử LCP của trang chủ và trang sản phẩm **luôn là một ảnh WebP do PHP in ra**, không bao giờ là canvas hay nội dung do React render.

| Bước | Cơ chế | Chi tiết kỹ thuật |
|---|---|---|
| 1 | Ảnh thật Hero (Đợt 5) | Trang chủ không còn canvas: Hero là ảnh sản phẩm thật tách nền (`scripts/make-stage-real.py`, ≈ 13 KB) trong sân khấu CSS 3D, `<img fetchpriority="high" width height decoding="async">`; ảnh các chương `loading="lazy"`, khung `aspect-ratio` cố định nên CLS = 0 |
| 2 | Preload tối thiểu | Ảnh Hero ưu tiên qua `fetchpriority` · preload **1** font (600, subset vietnamese) · `font-display: swap` |
| 3 | CSS nghiêm ngặt | CSS critical cho màn hình đầu inline (≤ 10 KB), phần còn lại tải bình thường; reserve kích thước mọi media → CLS < 0,1 |
| 4 | JS ban đầu nhỏ | Entry `main.ts` (React + islands nhẹ, GSAP core + ScrollTrigger + Lenis) **≤ 90 KB gzip**, `type="module"`, defer theo mặc định |
| 5 | Lazy Hydration 3D | Chunk 3D (`three` + `@react-three/fiber` + `drei` ≈ 250 KB gzip) chỉ `import()` khi **đủ cả 4 điều kiện**: (a) đã có sự kiện `load` + `requestIdleCallback`; (b) vùng canvas vào viewport (IntersectionObserver); (c) thiết bị đạt ngưỡng: có WebGL2, `navigator.deviceMemory ≥ 4` (nếu có), không `saveData`, không `prefers-reduced-motion`; (d) trên di động: **chỉ khi người dùng chạm "Xem 3D"** |
| 6 | Canvas tiết kiệm | `frameloop="demand"`, `dpr={[1, 1.75]}`, `PerformanceMonitor` hạ dpr khi tụt FPS, `ContactShadows frames={1}` (bake 1 lần), dispose geometry/material/texture khi unmount |
| 7 | 0 CDN | **Không dùng `drei <Environment preset>`** (preset tải HDR từ CDN) → môi trường dựng bằng `<Lightformer>`; mô hình sinh thủ tục (0 KB tải) |
| 8 | Phía máy chủ | **KHÔNG bật OPcache** (máy XAMPP này từng treo Apache khi bật – QA 08/12/2026); `mod_deflate` + `mod_expires` cho `assets/dist` (tên file có hash → cache 1 năm); không plugin cache bên thứ ba; `wp-config.php` giữ `AUTOMATIC_UPDATER_DISABLED` để `debug.log` sạch |

**Cách đo:** Quality Baseline yêu cầu PageSpeed Insights (lab, Mobile). PSI không truy cập được `localhost` → đo bằng **Lighthouse cùng engine** (Chrome DevTools/`lighthouse` CLI, preset Mobile, throttling mặc định) trên trang chủ + 1 trang sản phẩm; lưu báo cáo JSON vào `tests/perf/`. Ghi rõ điều này ở 15.5/15.6.

### 3.2 Nhân viên tự sửa nội dung (YC-13, YC-18) – không hardcode

| Nội dung trên giao diện 3D | Nguồn dữ liệu (nhân viên sửa ở đâu) |
|---|---|
| Tiêu đề, mô tả hero; khối showroom | Trang "Trang chủ" (tiêu đề, đoạn trích, nội dung) – **Trang > Sửa** |
| 4 chương cuộn (Bồn cầu, Lavabo, Sen vòi, Phụ kiện) | **Danh mục sản phẩm** Woo: tên, mô tả, ảnh đại diện, thứ tự (ảnh sân khấu trang chủ lấy từ `assets/stage-real/`); term meta `_gs_model` + "sản phẩm tiêu biểu" |
| Mô hình 3D của sản phẩm | Meta sản phẩm `_gs_model` ∈ {`bon-cau`, `lavabo`, `sen-voi`, `phu-kien`} (hộp chọn trong khung "Dữ liệu sản phẩm") |
| Khung kích thước mm | **Trường Kích thước gốc của Woo** (Dài/Rộng/Cao), đơn vị cửa hàng đặt `mm` |
| Đổi chất liệu trong Studio | **Biến thể** Woo theo thuộc tính `pa_hoan-thien` (giá, tồn kho, SKU đi theo biến thể) |
| Giá, tồn kho, ảnh | Trường gốc Woo |
| FAQ chatbot, giờ mở cửa, địa chỉ | Trang cài đặt plugin "GreenSink › Cấu hình" (Settings API, `sanitize_*`) |

**Đường truyền dữ liệu:**
- **Lúc tải trang (dữ liệu nhỏ, cần ngay):** `Boot.php` gom dữ liệu bằng hàm WP/Woo rồi `wp_localize_script('gs-boot', 'GS_BOOT', …)` trên một handle cổ điển rất nhỏ chạy trước module chính (script module không nhận `wp_localize_script` trực tiếp). Gồm: `restUrl`, `nonce` (`wp_rest`), `publicNonce`, cấu hình chương trang chủ, cấu hình 3D sản phẩm hiện tại (model, kích thước, danh sách biến thể), chuỗi giao diện.
- **Khi tương tác (dữ liệu lớn/động):** REST `greensink/v1/*` (mục 3.3) và Store API có sẵn của Woo (`/wc/store/v1/cart` cho mini-cart, dùng nonce Store API).
- React **không bao giờ chứa văn bản nội dung cố định**, chỉ chứa nhãn giao diện (nút, aria-label).

### 3.3 Bảo mật & phân quyền (YC-16)

**Vai trò `nhanvien_banhang`** (tạo khi kích hoạt plugin, `add_role`):

| Được | Không được |
|---|---|
| `read`, `upload_files` | `manage_woocommerce` (**cấm** – CLAUDE.md) |
| Sản phẩm: `edit_products`, `edit_published_products`, `publish_products`, `edit_others_products`, `read_private_products` | `delete_*` sản phẩm/đơn, `manage_product_terms` (danh mục do quản trị) |
| Đơn hàng: `edit_shop_orders`, `edit_others_shop_orders`, `read_shop_order`, `edit_published_shop_orders` | Cài đặt Woo, báo cáo Analytics, coupon, plugin, theme, người dùng |
| Cap riêng: `gs_manage_appointments`, `gs_view_dashboard` | `gs_view_chat_logs`, `gs_manage_settings` (chỉ Administrator) |

**Tránh lỗi 403 trên console với vai trò này** (nguyên nhân: các màn hình WooCommerce Admin gọi `/wc-admin/*`, `/wc-analytics/*` vốn yêu cầu `manage_woocommerce`):
1. `add_filter('woocommerce_admin_disabled', fn() => !current_user_can('manage_woocommerce'))` → không nạp ứng dụng wc-admin cho người không có quyền.
2. Gỡ menu/thông báo cần quyền đó (`remove_submenu_page`, ẩn marketing/onboarding task list).
3. Mọi route `greensink/v1/admin/*` có `permission_callback` kiểm tra đúng cap riêng → trả 403 **chỉ khi thật sự sai quyền**, không phát sinh từ màn hình hợp lệ.
4. Test e2e: đăng nhập `nhanvien_banhang`, mở Sản phẩm, Đơn hàng, Lịch hẹn, Dashboard → **console 0 error** là tiêu chí đạt.

**Checklist bảo mật bắt buộc trong code:**

| Mối đe dọa | Biện pháp |
|---|---|
| SQL injection | 100% truy vấn bảng `wp_gs_*` qua `$wpdb->prepare()` / `$wpdb->insert/update` có format; không nối chuỗi SQL |
| CSRF | Form admin: `wp_nonce_field` + `check_admin_referer`; REST đăng nhập: `X-WP-Nonce` (`wp_rest`); REST công khai có ghi dữ liệu (đặt lịch, chat): header `X-GS-Nonce` (`wp_create_nonce('gs_public')`) + honeypot |
| XSS | Escape tại điểm in: `esc_html`, `esc_attr`, `esc_url`, `wp_kses_post`; JSON qua `wp_json_encode`; React mặc định escape, **cấm** `dangerouslySetInnerHTML` |
| Nhập liệu | `sanitize_text_field`, `sanitize_email`, chuẩn hóa SĐT `^0\d{9}$`, `absint`, whitelist enum (loại lịch, trạng thái), giới hạn độ dài |
| Lạm dụng | `RateLimiter` (transient theo `hash('sha256', IP + wp_salt)`): đặt lịch 5 lần/giờ, chat 30 tin/10 phút, tra cứu 10 lần/10 phút |
| Lộ dữ liệu | Tra cứu đơn/lịch yêu cầu **mã + SĐT khớp**; log chat không lưu SĐT/email (che bằng regex), IP chỉ lưu dạng hash; xóa log > 90 ngày (wp-cron) |
| Giả mạo kết quả thanh toán | Trang mô phỏng ký HMAC-SHA256 (`order_id|amount|result|txn` với `wp_salt('auth')`), callback xác minh chữ ký + `order_key` + trạng thái đơn còn `pending` (chống gọi lặp) |
| Truy cập trực tiếp file | `defined('ABSPATH') || exit;` đầu mọi file PHP |
| Nhật ký lỗi | `WP_DEBUG_LOG` bật khi phát triển; tiêu chí nghiệm thu **`debug.log` = 0 byte** |

**REST `greensink/v1`:**

| Route | Method | Quyền | Mục đích |
|---|---|---|---|
| `/home` | GET | công khai | Dữ liệu 4 chương (fallback khi cache trang) |
| `/search?q=` | GET | công khai | Live Search (chuẩn hóa không dấu) |
| `/products/filter` | GET | công khai | Lọc AJAX: loại, thương hiệu, khoảng giá (YC-04) |
| `/compare?ids=` | GET | công khai | So sánh tối đa 3 sản phẩm |
| `/estimate` | POST | công khai | Dự toán trọn bộ (tính giá phía máy chủ) |
| `/slots?type=&date=` | GET | công khai | Lưới khung giờ còn chỗ |
| `/appointments` | POST | công khai + `X-GS-Nonce` + rate limit | Tạo lịch (YC-11, YC-12) |
| `/lookup` | POST | công khai + mã + SĐT | Tra cứu lịch/đơn |
| `/chat` | POST | công khai + `X-GS-Nonce` + rate limit | Chatbot cục bộ |
| `/admin/appointments` · `/admin/appointments/{id}` | GET · PATCH | `gs_manage_appointments` | Duyệt, phân công, đổi trạng thái (YC-15) |
| `/admin/dashboard` | GET | `gs_view_dashboard` | Số liệu bảng điều khiển vận hành |

---

## 4. Phiên bản & ngân sách kỹ thuật

| Hạng mục | Mốc |
|---|---|
| PHP / MariaDB / Apache | 8.2 / 10.4+ / 2.4 (XAMPP sẵn có) |
| WordPress / WooCommerce / Storefront | bản ổn định mới nhất lúc cài, ghi số phiên bản vào `INSTALL.md` (rủi ro R10 xung đột plugin) |
| Node.js | **chỉ máy nhóm** (build); giảng viên không cần |
| JS ban đầu | ≤ 90 KB gzip · chunk 3D ≤ 260 KB gzip (lazy) · CSS ≤ 35 KB gzip |
| Poster hero | ≤ 90 KB (960w WebP) |
| Plugin bên thứ ba | **0** ngoài WooCommerce (mọi chức năng mở rộng nằm trong `greensink-booking`) |
