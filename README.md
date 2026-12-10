# GreenSink 3D – Showroom thiết bị vệ sinh trực tuyến

> Đồ án môn **Quản trị Dự án Công nghệ Thông tin** – Nhóm 9, Đại học Kinh tế TP.HCM (UEH).
> Nhà tài trợ dự án (giả định): **Ông Nguyễn Minh Khang**, Giám đốc Công ty TNHH GreenSink.

GreenSink là website bán lẻ thiết bị vệ sinh (bồn cầu, lavabo, sen vòi, phụ kiện) cho một showroom tại TP. Hồ Chí Minh. Khách xem sản phẩm bằng ảnh thật hoặc mô hình 3D xoay 360° có thước đo milimét, lọc và so sánh sản phẩm, đặt lịch tư vấn tại showroom, rồi thanh toán qua 4 cổng (VNPAY/MoMo bản Sandbox mô phỏng, chuyển khoản, COD). Toàn bộ chạy cục bộ trên XAMPP, không tải tài nguyên từ CDN bên ngoài.

![Trang chủ GreenSink](docs/screenshots_15_4/01a-trang-chu-hero.png)

## Kiến trúc công nghệ

| Lớp | Công nghệ |
|---|---|
| Lõi thương mại | WordPress 7.1 + WooCommerce 11.3 (HPOS) · theme cha Storefront |
| Nghiệp vụ | Plugin `src/plugins/greensink-booking/`: PHP 8.2 OOP theo MVC-lite, REST API `greensink/v1`, 3 bảng riêng (lịch hẹn, nhật ký lịch hẹn, nhật ký chatbot) |
| Giao diện | Child theme `src/themes/greensink-child/` + `frontend/` (Vite, React 19, TypeScript, Tailwind CSS 4) |
| 3D & chuyển động | Three.js · `@react-three/fiber` · `@react-three/drei` · GSAP ScrollTrigger · Lenis |
| Hiệu năng | Poster-First + Lazy 3D: ảnh tĩnh hiện trước, cảnh 3D chỉ tải khi khách bấm "Xem 3D 360°"; font Be Vietnam Pro tự host |
| Bảo mật | Nonce, `$wpdb->prepare()`, escaping đầu ra, giới hạn tần suất REST, chữ ký HMAC-SHA256 cho cổng Sandbox, vai trò `nhanvien_banhang` không có `manage_woocommerce` |

Bản build giao diện (`src/themes/greensink-child/assets/dist/`) và 6 mô hình `.glb` đã có sẵn trong repo, nên **không cần Node.js** để chạy website.

## Kết quả kiểm định (chốt 10/12/2026)

| Hạng mục | Kết quả |
|---|---|
| Kiểm thử đơn vị PHP (`tests/php/run.php`) | **40/40** đạt |
| Kiểm thử đầu-cuối E2E (`tests/e2e/run.mjs`, Playwright) | **33/33** đạt – chi tiết ở [`docs/04_TEST_CASES.md`](docs/04_TEST_CASES.md) |
| Lighthouse Mobile (PC-02) | Trang chủ 98đ · Danh mục 98đ · Chi tiết SP 97đ |
| LCP / CLS / TBT | LCP ≤ 2,11 s (yêu cầu ≤ 2,5 s) · CLS 0 · TBT 0 ms |
| Tài nguyên ngoài | 0 request CDN bên ngoài · `debug.log` 0 byte |
| Responsive 390 px | 0 px cuộn ngang trên trang chủ, danh mục, chi tiết, đặt lịch, thanh toán |

## Cài đặt nhanh

Yêu cầu: XAMPP (Apache + PHP 8.2 + MariaDB 10.4), WordPress 7.1.5, WooCommerce 11.3.1, Storefront 4.6.2. **Không bật OPcache.**

```powershell
git clone https://github.com/trongphuccc/GreenSink.git C:\GreenSink_Web3D
cd C:\GreenSink_Web3D
copy scripts\setup.env.example.php scripts\setup.env.php   # rồi điền mật khẩu tài khoản demo
C:\xampp\php\php.exe scripts\setup.php --config
C:\xampp\php\php.exe scripts\setup.php --install
C:\xampp\php\php.exe scripts\setup.php --woo
powershell -ExecutionPolicy Bypass -File scripts\link-src.ps1
C:\xampp\php\php.exe scripts\seed.php --images
C:\xampp\php\php.exe scripts\seed-demo.php                 # (tùy chọn) dữ liệu vận hành mẫu
```

Mở `http://localhost/greensink/`. Hướng dẫn đầy đủ (phiên bản, tài khoản, build lại giao diện, chạy kiểm thử, sao lưu) ở [`docs/INSTALL.md`](docs/INSTALL.md).

Repo công khai nên **không** chứa `scripts/setup.env.php` (mật khẩu demo) và bản xuất CSDL `database/greensink.sql`. Bản cài nhanh có sẵn CSDL nằm trong gói bàn giao nộp cho giảng viên.

## Tài liệu

| Tệp | Nội dung |
|---|---|
| [`docs/PROJECT_BRIEF.md`](docs/PROJECT_BRIEF.md) | Phạm vi, yêu cầu YC-01 → YC-18, ràng buộc PC-01 → PC-06 |
| [`docs/01_SYSTEM_ARCHITECTURE.md`](docs/01_SYSTEM_ARCHITECTURE.md) | Kiến trúc hệ thống |
| [`docs/02_DATABASE_AND_WORKFLOWS.md`](docs/02_DATABASE_AND_WORKFLOWS.md) | CSDL và luồng nghiệp vụ |
| [`docs/03_3D_UI_UX_BLUEPRINT.md`](docs/03_3D_UI_UX_BLUEPRINT.md) | Thiết kế UI/UX và 3D |
| [`docs/04_TEST_CASES.md`](docs/04_TEST_CASES.md) | Ca kiểm thử và kết quả đo hiệu năng |
| [`docs/screenshots_15_4/`](docs/screenshots_15_4/) | 10 ảnh minh chứng |

## Phân công

| Thành viên | Vai trò | Phụ trách |
|---|---|---|
| Hồ Trọng Phúc ([@trongphuccc](https://github.com/trongphuccc)) | Backend & QA Lead | Plugin `greensink-booking`, `database/`, script cài đặt – CSDL – đóng gói, bộ kiểm thử `tests/`, tài liệu `PROJECT_BRIEF`, `01`, `02`, `04`, `INSTALL` |
| Lê Quân ([@pxshyn](https://github.com/pxshyn)) | UI/UX & 3D Lead | `frontend/`, child theme `greensink-child`, mô hình `.glb`, script tài nguyên UI/3D, tài liệu `03` và ảnh minh chứng |

## Giấy phép tài nguyên

Mô hình 3D: CC0, nguồn ghi ở `src/themes/greensink-child/assets/models/CREDITS.md`. Ảnh sản phẩm: nguồn ghi ở `database/seed/images/real/CREDITS.md`. Font Be Vietnam Pro: SIL Open Font License (`assets/fonts/OFL.txt`).
