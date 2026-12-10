# INSTALL – GreenSink 3D (Đợt 1 – Đợt 3)

Môi trường đã dựng và kiểm chứng ngày 08/12/2026 trên máy XAMPP của nhóm.
Địa chỉ chạy: `http://localhost/greensink/` · Quản trị: `http://localhost/greensink/wp-admin/`

## 1. Phiên bản chính xác

| Thành phần | Phiên bản | Ghi chú |
|---|---|---|
| XAMPP Apache + PHP | PHP 8.2.12 (ZTS) | **KHÔNG bật OPcache** trong `php.ini` (máy này từng treo Apache khi bật) |
| MariaDB | 10.4.32 | CSDL `greensink_db`, utf8mb4_unicode_ci |
| WordPress | 7.1.5 (vi) | tự cập nhật nền đã tắt |
| WooCommerce | 11.3.1 + gói ngôn ngữ vi | HPOS bật, đồng bộ bảng cũ tắt |
| Storefront (theme cha) | 4.6.2 + gói ngôn ngữ vi | |
| Node.js / npm | 24.11.1 / 11.6.2 | **chỉ cần khi build lại**; giảng viên chấm không cần Node |

Gói npm (`frontend/package.json`): vite 8.4.2, @vitejs/plugin-react 6.3.1, typescript 7.0.2, tailwindcss + @tailwindcss/vite 4.3.5, three 0.187.0, @react-three/fiber 9.8.2, @react-three/drei 10.7.9, react / react-dom 19.3.1, gsap 3.15.1, lenis 1.3.30, lucide-react 1.89.0, @fontsource/be-vietnam-pro 5.3.1, playwright-core 1.65.2 (render ảnh SP, chụp ảnh, E2E), lighthouse 13.7.0 (đo hiệu năng PC-02).

## 2. Tài khoản quản trị

- Tên đăng nhập: `admin`
- Mật khẩu: xem `scripts/setup.env.php` (khóa `admin_pass`). Mật khẩu do PM cấp cho môi trường local demo; đổi ngay nếu đưa lên máy khác.
- Email: `admin@greensink.local`

### Tài khoản demo nhân viên bán hàng (Đợt 2)

- Tên đăng nhập: `nvbanhang` · vai trò **Nhân viên bán hàng** (`nhanvien_banhang`)
- Mật khẩu: xem `scripts/setup.env.php` (khóa `staff_pass`). `seed.php` tạo tài khoản này nếu chưa có.
- Quyền: Sản phẩm (sửa/đăng, không xóa), Đơn hàng HPOS (xem/sửa), GreenSink › Tổng quan, GreenSink › Lịch hẹn. **Không có `manage_woocommerce`**: không vào Cài đặt/Báo cáo/Analytics của Woo, không xem Nhật ký Chatbot và Cấu hình GreenSink.

## 3. Cài nhanh từ gói bàn giao – nạp CSDL có sẵn (khuyên dùng khi chấm)

Gói `GreenSink_Nhom9_Handover.zip` gồm mã nguồn, giao diện đã build (`assets/dist/`), `database/greensink.sql` (CSDL sạch: đã bỏ transient/cache và phiên giỏ hàng) và `database/uploads/` (ảnh mà CSDL trỏ tới). Không cần Node.js, không cần Python.

1. Giải nén zip vào `C:\` → được `C:\GreenSink_Web3D\`. Bật Apache + MySQL trong XAMPP. Giải nén WordPress 7.1.5 vào `C:\xampp\htdocs\greensink\`, WooCommerce 11.3.1 vào `wp-content\plugins\`, Storefront 4.6.2 vào `wp-content\themes\` (như bước 1 của mục 4).
2. Tạo CSDL và nạp dữ liệu (PowerShell, từ `C:\GreenSink_Web3D\`):
   ```powershell
   C:\xampp\mysql\bin\mysql.exe -u root -e "CREATE DATABASE greensink_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
   ```
   ```powershell
   cmd /c "C:\xampp\mysql\bin\mysql.exe -u root --default-character-set=utf8mb4 greensink_db < database\greensink.sql"
   ```
   (PowerShell không có toán tử `<` nên gọi qua `cmd /c`.) Cách khác: phpMyAdmin → tạo `greensink_db` (utf8mb4_unicode_ci) → Import → chọn `greensink.sql`. Nếu MySQL có mật khẩu root, thêm `-p` và sửa `db_pass` trong `scripts\setup.env.php`.
3. Sinh `wp-config.php` và `.htaccess` (permalink), chép ảnh, gắn mã nguồn:
   ```powershell
   C:\xampp\php\php.exe scripts\setup.php --config --htaccess
   ```
   ```powershell
   robocopy database\uploads C:\xampp\htdocs\greensink\wp-content\uploads /E
   ```
   ```powershell
   powershell -ExecutionPolicy Bypass -File scripts\link-src.ps1
   ```
   **Không** chạy `setup.php --install` sau khi nạp CSDL (bước đó đặt lại theme Storefront).
4. Mở `http://localhost/greensink/`. Đăng nhập bằng tài khoản ở mục 2. Bản dịch tiếng Việt của Woo/Storefront: Bảng tin → Cập nhật → "Cập nhật bản dịch".

Site phải chạy đúng tại `http://localhost/greensink/` vì `siteurl`/`home` trong CSDL trỏ về địa chỉ này.

Xuất lại CSDL sau khi đổi dữ liệu (ghi đè `database\greensink.sql`):
```powershell
powershell -ExecutionPolicy Bypass -File scripts\export-db.ps1
```
Đóng gói bàn giao (tự xuất lại CSDL trước, thêm `-SkipExport` để giữ bản hiện có; loại `frontend\node_modules`, `_backup_pre_batch1`, `inputs`, `.git`, `tests\preview_*` và các zip ảnh gốc của PM) → `dist_handover\GreenSink_Nhom9_Handover.zip`:
```powershell
powershell -ExecutionPolicy Bypass -File scripts\package.ps1
```

## 4. Cài từ đầu bằng script (máy có XAMPP)

Tất cả lệnh chạy từ `C:\GreenSink_Web3D\` bằng PHP CLI của XAMPP (không cần WP-CLI).

1. Bật Apache + MySQL trong XAMPP Control Panel. Giải nén WordPress 7.1.5 vào `C:\xampp\htdocs\greensink\`, WooCommerce 11.3.1 vào `wp-content\plugins\`, Storefront 4.6.2 vào `wp-content\themes\`.
2. Kiểm tra `scripts/setup.env.php` (đường dẫn, DB, tài khoản).
3. Sinh `wp-config.php` (salt ngẫu nhiên, `WP_DEBUG_LOG` bật, `WP_DEBUG_DISPLAY` tắt, `AUTOMATIC_UPDATER_DISABLED`, `DISALLOW_FILE_EDIT`):
   ```powershell
   C:\xampp\php\php.exe scripts\setup.php --config
   ```
4. Cài WordPress (vi, múi giờ Asia/Ho_Chi_Minh, permalink `/%postname%/`, `.htaccess`, kích hoạt Storefront):
   ```powershell
   C:\xampp\php\php.exe scripts\setup.php --install
   ```
5. Cấu hình WooCommerce (VND, mm/kg, chỉ VN, guest checkout, HPOS, BACS + COD, shortcode cổ điển cho giỏ/thanh toán/tài khoản, slug `cua-hang`, `gio-hang`, `thanh-toan`, `tai-khoan`, `san-pham`, `danh-muc`):
   ```powershell
   C:\xampp\php\php.exe scripts\setup.php --woo
   ```
6. Liên kết mã nguồn vào WordPress bằng junction (không copy):
   ```powershell
   powershell -ExecutionPolicy Bypass -File scripts\link-src.ps1
   ```
7. Kích hoạt plugin + child theme, tạo 3 bảng, nạp 26 sản phẩm / trang / chính sách, gắn ảnh sản phẩm:
   ```powershell
   C:\xampp\php\php.exe scripts\seed.php --images
   ```
   Seeder chạy lại an toàn: bản ghi đã có thì bỏ qua. Đợt 2: tạo thêm trang `/tra-cuu/`, `/du-toan/`, vai trò `nhanvien_banhang`, tài khoản `nvbanhang`; tắt ô "điều khoản" mặc định của Woo vì đã có ô đồng ý xử lý dữ liệu cá nhân riêng.
8. Gói ngôn ngữ vi cho WooCommerce/Storefront: Bảng tin → Cập nhật → "Cập nhật bản dịch" (cài thủ công; tự cập nhật nền vẫn tắt).

## 5. Build giao diện (chỉ khi sửa `frontend/`)

```powershell
cd frontend
npm ci
npm run build                               # tsc --noEmit + vite build → src/themes/greensink-child/assets/dist/ (kèm bản .gz)
py ..\scripts\make-stage-real.py           # ảnh thật tách nền cho Sân khấu 3D trang chủ → assets/stage-real/ (cần numpy, Pillow, scipy)
node ..\scripts\render-posters.mjs         # (công cụ cũ) ảnh render từ mô hình thủ tục – site Đợt 6 dùng 26/26 ảnh thật
node ..\scripts\shoot-preview.mjs           # 4 ảnh nghiệm thu → tests/preview_batch1/
node ..\scripts\shoot-batch5-1.mjs         # nghiệm thu Đợt 5.1 (1 ảnh/chương, modal 3D, footer) → tests/preview_batch5_1/
py ..\scripts\prune-glb.py <vào.glb> <ra.glb> "<regex node bỏ>" "<nguồn>"   # Đợt 6: cắt node thừa của .glb CC0 → assets/models/
node ..\scripts\check-glb.mjs              # Đợt 6: render duyệt mắt mọi .glb → tests/preview_batch6/glb-check/
node ..\scripts\shoot-batch6.mjs           # nghiệm thu Đợt 6 (tab 3D theo .glb, nắp bồn cầu, 26/26 ảnh, footer) → tests/preview_batch6/
```

`assets/dist/` và `assets/stage-real/` đã được build sẵn và nằm trong mã nguồn, nên máy chấm chỉ cần XAMPP. Mỗi tệp `.js/.css` có bản `.gz` nén sẵn; `assets/.htaccess` phục vụ bản này khi trình duyệt nhận gzip (XAMPP tắt `mod_deflate` mặc định).

## 6. Kiểm tra sau cài

- `C:\xampp\htdocs\greensink\wp-content\debug.log` phải 0 byte (hoặc không tồn tại).
- Trang chủ, `/danh-muc/bon-cau/`, `/san-pham/bon-cau-mot-khoi-toto-gs-bc101/` trả 200 và Console không có lỗi.
- Không có request ra CDN ngoài (font tự host trong `assets/fonts/`, avatar Gravatar đã tắt).
- E2E 3 vai trò (33 ca, tự dọn dữ liệu, xuất `docs/04_TEST_CASES.md`; cần `npm ci` trong `frontend/` và Chrome): `node tests\e2e\run.mjs`
- Lighthouse Mobile (PC-02, LCP ≤ 2,5 s; báo cáo vào `tests\perf\`): `powershell -ExecutionPolicy Bypass -File tests\perf\lighthouse.ps1 -Runs 3`

## 7. Đợt 2 – nghiệp vụ

- Thanh toán: chuyển khoản (đơn `on-hold` chờ đối soát), COD, **VNPAY (sandbox mô phỏng)** `gs_vnpay`, **MoMo (sandbox mô phỏng)** `gs_momo`. Hai cổng mô phỏng chạy hoàn toàn cục bộ: trang `?gs-pay=…` có 3 nút Thành công / Thất bại / Hủy, mỗi nút gửi kết quả ký HMAC-SHA256 (`wp_salt('auth')`); chỉ đơn đang `pending` mới được xử lý.
- REST `greensink/v1`: `/search`, `/products/filter`, `/compare`, `/estimate`, `/slots`, `/calendar`, `/appointments`, `/lookup`, `/chat`, `/admin/*`. Endpoint ghi dữ liệu của khách yêu cầu header `X-GS-Nonce` và có giới hạn tần suất (đặt lịch 5/giờ, tra cứu 10/10 phút, chatbot 30/10 phút theo IP đã băm).
- Chatbot chạy cục bộ 100% (không API key). Nhật ký ở bảng `wp_gs_chat_logs`, tự xóa sau 90 ngày bằng wp-cron `gs_chat_logs_purge`.
- Kiểm thử đơn vị: `C:\xampp\php\php.exe tests\php\run.php`.

## 8. Nạp ảnh sản phẩm & showroom thật (Đợt 3)

Chép `user_images.zip` (5 thư mục `bon-cau/`, `lavabo/`, `sen-voi/`, `phu-kien/`, `showroom/`; nhận `.jpg/.jpeg/.png/.webp/.avif`) vào `database\`, rồi chạy **1 lệnh** (cần Python 3 + Pillow: `pip install pillow`):

```powershell
python scripts\import-user-images.py
```

Script đọc ảnh thẳng từ zip (chặn zip-slip, zip-bomb, tệp lạ), lưu bản gốc vào `database\seed\images\raw\<nhom>\`, chuẩn hóa ảnh sản phẩm thành WebP 1000×1000 (contain, nền trắng hoặc đồng màu viền, ≤ 60 KB) vào `database\seed\images\real\<nhom>\`, ảnh showroom thành `real\showroom.webp` 1280×720 (cắt 16:9, ≤ 95 KB), rồi tự chạy `seed.php --images`. Ảnh đã chuẩn sẵn (WebP 1000×1000, ≤ 60 KB) được giữ nguyên byte, không nén lại. Thư mục `showroom/` là tùy chọn: thiếu thì giữ ảnh showroom hiện tại. Seeder chọn ảnh trong `real\<nhom>\` theo bảng `Seeder::IMAGE_PICK` (SKU → số thứ tự ảnh, để ảnh đúng loại sản phẩm; `0` = dùng render 3D vì bộ ảnh chưa có ảnh cùng loại), SKU ngoài bảng thì xoay vòng đều; sau đó `real\{SKU}.webp`, cuối cùng ảnh render 3D. Ảnh showroom gắn vào khối Showroom trang chủ (option `gs_showroom_image`). **Đổi bộ ảnh khác thì soát lại `IMAGE_PICK`.** Ảnh đúng mã SP `real\by-sku\{SKU}.webp` (Đợt 6–7, 1000×1000) luôn được ưu tiên trước `IMAGE_PICK`; thay ảnh một SP chỉ cần ghi đè tệp đó rồi chạy `C:\xampp\php\php.exe scripts\seed.php --images`.

- Chỉ tạo WebP, không đụng CSDL: `python scripts\import-user-images.py --no-seed`
- Tự kiểm script: `python scripts\import-user-images.py --selftest`

## 8b. Dữ liệu vận hành mẫu & ảnh minh chứng §15.4

```powershell
C:\xampp\php\php.exe scripts\seed-demo.php   # xóa lịch/log chatbot/đơn thử, nạp 4 lịch + 3 đơn + 5 log chatbot giả lập (ngày tính theo hôm nay)
node scripts\shoot-15-4.mjs                    # 10 ảnh → docs/screenshots_15_4/ (cần Python + Pillow để ghép ảnh 01b/07/08)
```

`seed-demo.php` chạy lại được nhiều lần (trả lại tồn kho của đơn mẫu cũ trước khi tạo lại). **Lưu ý:** script xóa toàn bộ bảng lịch hẹn và nhật ký chatbot, chỉ dùng cho bản demo.

## 9. Sao lưu

CSDL cũ trước khi cài sạch: `_backup_pre_batch1\greensink_db_old.sql`.
