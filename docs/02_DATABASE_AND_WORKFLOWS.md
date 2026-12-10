# 02 – Cơ sở dữ liệu & quy trình nghiệp vụ

> v1.0 · 08/12/2026 · Tiền tố bảng mặc định `wp_` (code luôn dùng `$wpdb->prefix`). Charset `utf8mb4_unicode_ci`.

## Quyết định chính

| # | Quyết định | Lý do |
|---|---|---|
| B1 | Chỉ thêm **3 bảng custom**; sản phẩm, đơn, khách, tồn kho dùng **bảng gốc WP/Woo** | Không nhân bản dữ liệu; Woo quản lý tồn kho & đơn (HPOS `wp_wc_orders`) |
| B2 | **Sức chứa 2 khách/khung giờ ép bằng ràng buộc DB**: cột `seat_no` (1 hoặc 2) + `UNIQUE (appt_type, appt_date, slot_start, seat_no)`; lịch hủy đặt `seat_no = NULL` để trả chỗ | Hai người bấm cùng lúc không thể vượt 2 chỗ (DB chặn, không cần khóa bảng) |
| B3 | Trạng thái dùng `VARCHAR` + whitelist trong Service, không `ENUM` | Thêm trạng thái không phải `ALTER` |
| B4 | **Không khai báo FOREIGN KEY** (dbDelta không hỗ trợ, WP core cũng không dùng); toàn vẹn tham chiếu kiểm tra ở Service | Theo chuẩn WordPress; ERD vẫn thể hiện quan hệ logic |
| B5 | Giờ lưu theo **múi giờ site (Asia/Ho_Chi_Minh)** qua `current_time('mysql')` | Lịch hẹn là giờ địa phương |

**Quy tắc lịch hẹn (giả định nghiệp vụ, ghi rõ ở 15.6):**

| Loại | Khung giờ | Ngày |
|---|---|---|
| `showroom` – tư vấn tại showroom (YC-11) | 8 khung/ngày, mỗi khung 60 phút: 08:00, 09:00, 10:00, 11:00, 13:00, 14:00, 15:00, 16:00 | Thứ 2 – Thứ 7 |
| `home_survey` – khảo sát tại nhà (YC-12) | 4 khung/ngày, mỗi khung 120 phút: 08:00, 10:00, 13:00, 15:00; **bắt buộc địa chỉ** trong khu vực phục vụ TP.HCM | Thứ 2 – Thứ 7 |
| Chung | **Tối đa 2 khách/khung** (mỗi loại tính riêng) · **khóa Chủ nhật** · **khóa ngày/giờ đã qua** (khung trong hôm nay phải cách hiện tại ≥ 2 giờ) · đặt trước tối đa 30 ngày | |

---

## 1. ERD

```mermaid
erDiagram
  wp_users ||--o{ wp_wc_orders : "customer_id (khách có TK)"
  wp_users ||--o{ wp_gs_appointments : "customer_user_id (tùy chọn)"
  wp_users ||--o{ wp_gs_appointments : "assigned_staff_id (NV phụ trách)"
  wp_users ||--o{ wp_gs_appointment_logs : "actor_user_id"
  wp_users ||--o{ wp_gs_chat_logs : "user_id (tùy chọn)"
  wp_posts ||--o{ wp_postmeta : "meta (giá, tồn, kích thước, _gs_model)"
  wp_posts ||--o{ wp_posts : "post_parent (biến thể hoàn thiện)"
  wp_posts ||--o{ wp_gs_appointments : "product_id (SP quan tâm)"
  wp_wc_orders ||--|{ wp_woocommerce_order_items : "dòng hàng"
  wp_wc_orders ||--o{ wp_gs_appointments : "order_id (khảo sát cho đơn)"
  wp_gs_appointments ||--|{ wp_gs_appointment_logs : "nhật ký"

  wp_users {
    bigint ID PK
    varchar user_login
    varchar user_email
    varchar display_name
  }
  wp_posts {
    bigint ID PK
    varchar post_type "product | product_variation | page"
    varchar post_title
    varchar post_status
    bigint post_parent
  }
  wp_postmeta {
    bigint meta_id PK
    bigint post_id FK
    varchar meta_key "_price _stock _length _width _height _gs_model _gs_norm"
    longtext meta_value
  }
  wp_wc_orders {
    bigint id PK
    varchar status "wc-pending wc-processing wc-on-hold wc-completed wc-cancelled wc-failed"
    decimal total_amount
    bigint customer_id FK
    varchar payment_method "gs_vnpay gs_momo bacs cod"
    varchar transaction_id
  }
  wp_woocommerce_order_items {
    bigint order_item_id PK
    bigint order_id FK
    varchar order_item_name
  }
  wp_gs_appointments {
    bigint id PK
    varchar booking_code UK
    varchar appt_type "showroom | home_survey"
    date appt_date
    time slot_start
    tinyint seat_no "1|2, NULL khi hủy"
    varchar status
    varchar customer_name
    varchar customer_phone
    varchar address
    bigint product_id FK
    bigint order_id FK
    bigint customer_user_id FK
    bigint assigned_staff_id FK
    datetime consent_at
  }
  wp_gs_appointment_logs {
    bigint id PK
    bigint appointment_id FK
    varchar action
    varchar from_status
    varchar to_status
    bigint assigned_to FK
    varchar reason
    bigint actor_user_id FK
  }
  wp_gs_chat_logs {
    bigint id PK
    char session_id
    bigint user_id FK
    varchar message
    varchar intent
    decimal confidence
    varchar response_type
    char ip_hash
  }
```

---

## 2. Data Dictionary

### 2.1 `wp_gs_appointments` – lịch tư vấn & khảo sát

| Cột | Kiểu | Null | Mặc định | Ràng buộc / ý nghĩa |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED | – | AUTO_INCREMENT | PK |
| `booking_code` | VARCHAR(20) | – | | UNIQUE. Dạng `GS-LH-YYMMDD-XXXX` (4 ký tự không nhầm lẫn: bỏ 0/O/1/I) – khách dùng để tra cứu |
| `appt_type` | VARCHAR(20) | – | | `showroom` \| `home_survey` |
| `appt_date` | DATE | – | | Không Chủ nhật, không quá khứ, ≤ hôm nay + 30 |
| `slot_start` | TIME | – | | Thuộc danh sách khung của loại |
| `seat_no` | TINYINT UNSIGNED | ✓ | NULL | 1 hoặc 2; NULL khi `cancelled` → trả chỗ. **UNIQUE(appt_type, appt_date, slot_start, seat_no)** |
| `status` | VARCHAR(20) | – | `pending` | `pending` (chờ xác nhận) · `confirmed` · `completed` · `cancelled` · `no_show` |
| `customer_name` | VARCHAR(120) | – | | 2–120 ký tự |
| `customer_phone` | VARCHAR(15) | – | | Chuẩn hóa `0xxxxxxxxx` |
| `customer_email` | VARCHAR(100) | ✓ | NULL | `is_email()` |
| `address` | VARCHAR(255) | ✓ | NULL | **Bắt buộc** khi `home_survey` |
| `district` | VARCHAR(60) | ✓ | NULL | Quận/huyện trong danh sách phục vụ (giả định) |
| `note` | TEXT | ✓ | NULL | ≤ 1000 ký tự |
| `product_id` | BIGINT UNSIGNED | ✓ | NULL | → `wp_posts.ID` (product) – đặt từ trang sản phẩm |
| `order_id` | BIGINT UNSIGNED | ✓ | NULL | → `wp_wc_orders.id` |
| `customer_user_id` | BIGINT UNSIGNED | ✓ | NULL | → `wp_users.ID` nếu khách đăng nhập |
| `assigned_staff_id` | BIGINT UNSIGNED | ✓ | NULL | → `wp_users.ID` có vai trò `nhanvien_banhang` |
| `consent_at` | DATETIME | – | | Thời điểm tick ô đồng ý xử lý DLCN (PC-05) |
| `cancel_reason` | VARCHAR(255) | ✓ | NULL | Bắt buộc khi chuyển `cancelled` |
| `source` | VARCHAR(20) | – | `web` | `web` \| `chatbot` \| `admin` |
| `created_at` / `updated_at` | DATETIME | – | | `current_time('mysql')` |

Chỉ mục: `KEY status_date (status, appt_date)` cho dashboard · `KEY staff (assigned_staff_id)` · `KEY phone (customer_phone)` cho tra cứu.

**Máy trạng thái:** `pending → confirmed → completed` · `pending|confirmed → cancelled` (cần lý do) · `confirmed → no_show`. `completed/cancelled/no_show` là trạng thái cuối.

### 2.2 `wp_gs_appointment_logs` – nhật ký thao tác

| Cột | Kiểu | Null | Ý nghĩa |
|---|---|---|---|
| `id` | BIGINT UNSIGNED | – | PK |
| `appointment_id` | BIGINT UNSIGNED | – | → `wp_gs_appointments.id`; `KEY appointment (appointment_id)` |
| `action` | VARCHAR(30) | – | `created` · `status_changed` · `assigned` · `rescheduled` · `note` |
| `from_status` / `to_status` | VARCHAR(20) | ✓ | Trạng thái trước/sau |
| `assigned_to` | BIGINT UNSIGNED | ✓ | Nhân viên được phân công |
| `reason` | VARCHAR(255) | ✓ | Lý do hủy / ghi chú |
| `actor_user_id` | BIGINT UNSIGNED | ✓ | Người thao tác; NULL = khách/hệ thống |
| `created_at` | DATETIME | – | |

Chỉ ghi thêm (append-only), không sửa/xóa từ giao diện → bằng chứng truy vết.

### 2.3 `wp_gs_chat_logs` – lịch sử chatbot cục bộ

| Cột | Kiểu | Null | Ý nghĩa |
|---|---|---|---|
| `id` | BIGINT UNSIGNED | – | PK |
| `session_id` | CHAR(32) | – | Token ngẫu nhiên lưu ở `localStorage`, không định danh cá nhân |
| `user_id` | BIGINT UNSIGNED | ✓ | Nếu khách đăng nhập |
| `message` | VARCHAR(500) | – | Câu hỏi **đã che SĐT/email** |
| `message_norm` | VARCHAR(500) | – | Bản chuẩn hóa không dấu (phục vụ cải tiến từ khóa) |
| `intent` | VARCHAR(40) | – | Ý định nhận diện (mục 4.3) |
| `confidence` | DECIMAL(4,3) | – | 0.000 – 1.000 |
| `entities` | LONGTEXT | ✓ | JSON thực thể (`CHECK (JSON_VALID(entities))`) |
| `product_ids` | VARCHAR(255) | ✓ | ID sản phẩm đã trả về (CSV) |
| `response_type` | VARCHAR(20) | – | `products` · `faq` · `lookup` · `booking` · `fallback` |
| `ip_hash` | CHAR(64) | – | SHA-256(IP + salt), dùng cho rate limit/thống kê |
| `created_at` | DATETIME | – | `KEY intent_created (intent, created_at)`; tự xóa > 90 ngày |

---

## 3. SQL `CREATE TABLE` (dùng cho activation hook)

Viết đúng định dạng `dbDelta()`: mỗi cột một dòng, `PRIMARY KEY  (id)` có **2 dấu cách**, dùng `KEY` thay `INDEX`, không có FOREIGN KEY. `{$p}` = `$wpdb->prefix`, `{$c}` = `$wpdb->get_charset_collate()`.

```sql
CREATE TABLE {$p}gs_appointments (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  booking_code varchar(20) NOT NULL,
  appt_type varchar(20) NOT NULL,
  appt_date date NOT NULL,
  slot_start time NOT NULL,
  seat_no tinyint(3) unsigned DEFAULT NULL,
  status varchar(20) NOT NULL DEFAULT 'pending',
  customer_name varchar(120) NOT NULL,
  customer_phone varchar(15) NOT NULL,
  customer_email varchar(100) DEFAULT NULL,
  address varchar(255) DEFAULT NULL,
  district varchar(60) DEFAULT NULL,
  note text DEFAULT NULL,
  product_id bigint(20) unsigned DEFAULT NULL,
  order_id bigint(20) unsigned DEFAULT NULL,
  customer_user_id bigint(20) unsigned DEFAULT NULL,
  assigned_staff_id bigint(20) unsigned DEFAULT NULL,
  consent_at datetime NOT NULL,
  cancel_reason varchar(255) DEFAULT NULL,
  source varchar(20) NOT NULL DEFAULT 'web',
  created_at datetime NOT NULL,
  updated_at datetime NOT NULL,
  PRIMARY KEY  (id),
  UNIQUE KEY booking_code (booking_code),
  UNIQUE KEY slot_seat (appt_type,appt_date,slot_start,seat_no),
  KEY status_date (status,appt_date),
  KEY staff (assigned_staff_id),
  KEY phone (customer_phone)
) {$c};

CREATE TABLE {$p}gs_appointment_logs (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  appointment_id bigint(20) unsigned NOT NULL,
  action varchar(30) NOT NULL,
  from_status varchar(20) DEFAULT NULL,
  to_status varchar(20) DEFAULT NULL,
  assigned_to bigint(20) unsigned DEFAULT NULL,
  reason varchar(255) DEFAULT NULL,
  actor_user_id bigint(20) unsigned DEFAULT NULL,
  created_at datetime NOT NULL,
  PRIMARY KEY  (id),
  KEY appointment (appointment_id)
) {$c};

CREATE TABLE {$p}gs_chat_logs (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  session_id char(32) NOT NULL,
  user_id bigint(20) unsigned DEFAULT NULL,
  message varchar(500) NOT NULL,
  message_norm varchar(500) NOT NULL,
  intent varchar(40) NOT NULL,
  confidence decimal(4,3) NOT NULL DEFAULT 0.000,
  entities longtext DEFAULT NULL,
  product_ids varchar(255) DEFAULT NULL,
  response_type varchar(20) NOT NULL,
  ip_hash char(64) NOT NULL,
  created_at datetime NOT NULL,
  PRIMARY KEY  (id),
  KEY session (session_id),
  KEY intent_created (intent,created_at)
) {$c};
```

Lưu `gs_db_version` trong `wp_options`; khi số phiên bản đổi, chạy lại `dbDelta` (nâng cấp không mất dữ liệu). `CHECK (JSON_VALID(entities))` thêm bằng câu `ALTER` riêng sau `dbDelta` (dbDelta không hiểu CHECK).

**Giữ chỗ an toàn (B2) – thuật toán trong `SlotService::reserve()`:**
1. Kiểm tra luật ngày/khung (Chủ nhật, quá khứ, ≤ 30 ngày, khung hợp lệ).
2. `INSERT … seat_no = 1` → nếu lỗi trùng `slot_seat` thì `INSERT … seat_no = 2` → nếu vẫn trùng: trả "Khung giờ đã đủ 2 khách".
3. Ghi `wp_gs_appointment_logs (action='created')`.
Hủy lịch: `UPDATE … SET status='cancelled', seat_no=NULL` → chỗ được trả ngay.

---

## 4. Quy trình nghiệp vụ

### WF-01 – Mua hàng & thanh toán 4 cổng (YC-05 → YC-10, PC-05)

```mermaid
flowchart TD
  A([Khách xem SP / Studio 3D]) --> B[Thêm vào giỏ<br/>Mini-Cart Drawer qua Store API]
  B --> C[Thanh toán – không bắt buộc tài khoản YC-06]
  C --> D{Đã tick ô đồng ý<br/>xử lý DLCN? PC-05}
  D -- Chưa --> C
  D -- Rồi --> E{Chọn phương thức}

  E -- "COD (YC-10)" --> COD[Đơn: Đang xử lý<br/>trừ tồn kho<br/>ghi số tiền thu khi giao]
  E -- "Chuyển khoản (YC-09)" --> BACS[Đơn: Tạm giữ on-hold<br/>trừ tồn kho<br/>hiện STK + nội dung CK = mã đơn]
  BACS --> BACS2{NV đối soát<br/>đã nhận tiền?}
  BACS2 -- Có --> PROC
  BACS2 -- "Quá hạn / Không" --> CAN[Đơn: Đã hủy<br/>hoàn tồn kho]

  E -- "VNPAY / MoMo Sandbox (YC-07, YC-08)" --> P[Đơn: Chờ thanh toán pending<br/>chưa trừ tồn]
  P --> M[Trang mô phỏng cổng cục bộ<br/>mã GD giả lập · số tiền · 3 nút]
  M -- Thành công --> V{Callback: kiểm chữ ký HMAC<br/>+ order_key + đơn còn pending?}
  V -- Hợp lệ --> OK["payment_complete(txn_id)<br/>Đơn: Đang xử lý · trừ tồn kho"]
  V -- Sai --> ERR[Từ chối · ghi ghi chú đơn]
  M -- Thất bại --> FAIL[Đơn: Thất bại<br/>cho phép thanh toán lại]
  M -- Khách hủy --> CXL[Đơn: Đã hủy<br/>KHÔNG chuyển 'đã thanh toán']
  P -- "Hết hạn giữ hàng (60 phút)" --> CXL

  OK --> PROC[Đang xử lý]
  COD --> PROC
  PROC --> SHIP[NV đóng gói, giao] --> DONE([Hoàn thành])
```

Điểm kiểm thử bắt buộc (theo [BT-CL] §6.2): đối chiếu **mã GD + số tiền + trạng thái đúng đơn**; khách hủy không thành "đã thanh toán"; chuyển khoản ở trạng thái chờ đối soát; COD đúng số tiền; tồn kho giảm đúng 1 lần.

### WF-02 – Đặt lịch 2 loại & quản trị duyệt lịch (YC-11, YC-12, YC-15)

```mermaid
flowchart TD
  S([Khách mở Đặt lịch<br/>từ menu / trang SP / chatbot]) --> T{Chọn loại}
  T -- Tư vấn showroom --> G1[Lưới khung giờ 60 phút]
  T -- Khảo sát tại nhà --> G2[Lưới khung 120 phút<br/>+ địa chỉ, quận bắt buộc]
  G1 --> CAL
  G2 --> CAL
  CAL[Lịch: CN & ngày qua bị khóa<br/>GET /slots → còn 0/1/2 chỗ] --> F[Form: họ tên, SĐT, email tùy chọn, ghi chú<br/>+ ô đồng ý DLCN bắt buộc]
  F --> R{POST /appointments<br/>nonce · honeypot · rate limit · validate}
  R -- Lỗi dữ liệu --> F
  R -- Hợp lệ --> SEAT{Giữ seat 1, rồi seat 2<br/>UNIQUE slot_seat}
  SEAT -- Hết chỗ --> CAL
  SEAT -- Được --> PEND[Lịch: Chờ xác nhận<br/>sinh mã GS-LH-…<br/>email xác nhận nếu có email]

  PEND --> ADM[NV mở GreenSink › Lịch hẹn<br/>lọc theo ngày/loại/trạng thái]
  ADM --> ACT{Thao tác}
  ACT -- Phân công NV --> LOG1[log: assigned]
  ACT -- Xác nhận --> CONF[confirmed · log]
  ACT -- Hủy + lý do --> CANC[cancelled · seat_no=NULL<br/>trả chỗ · log lý do]
  CONF --> DAY{Đến ngày hẹn}
  DAY -- Khách đến/đã khảo sát --> COMP[completed · log]
  DAY -- Khách vắng --> NS[no_show · log]
  LOG1 --> ADM
  PEND -. Khách tra cứu bằng mã + SĐT .-> LK[Trang Tra cứu]
```

### WF-03 – Chatbot cục bộ truy vấn MySQL trả thẻ sản phẩm

```mermaid
flowchart TD
  Q([Khách gõ: 'bon cau duoi 5tr con hang khong']) --> API[POST /chat<br/>nonce · rate limit 30 tin/10 phút]
  API --> MASK[Che SĐT/email trong câu]
  MASK --> NORM[VietnameseNormalizer<br/>thường hóa · remove_accents · đ→d<br/>5tr → 5.000.000 · gộp khoảng trắng]
  NORM --> INT[IntentClassifier<br/>điểm từ khóa có trọng số + regex]
  INT --> ENT[Trích thực thể<br/>danh mục đồng nghĩa: bon cau/toilet/bet<br/>thương hiệu từ pa_thuong-hieu · khoảng giá<br/>hoàn thiện · mã đơn · mã lịch]
  ENT --> RT{Ý định}

  RT -- "product_search / price / stock" --> WCQ["wc_get_products()<br/>danh mục + meta _gs_norm LIKE<br/>+ khoảng giá + ưu tiên còn hàng · tối đa 4"]
  WCQ --> CARD[Thẻ SP thật: ảnh, tên, giá,<br/>tình trạng kho, nút Xem / Thêm giỏ]
  RT -- "policy_*" --> FAQ[FAQ từ trang cài đặt<br/>+ link 6 trang chính sách]
  RT -- showroom_info --> INFO[Địa chỉ, giờ mở cửa, nút Đặt lịch]
  RT -- "order_lookup / booking_lookup" --> LKP{Có đủ mã + SĐT?}
  LKP -- Chưa --> ASK[Hỏi thêm mã/SĐT]
  LKP -- Đủ --> LQ[Truy vấn wp_wc_orders / wp_gs_appointments<br/>chỉ trả trạng thái, không trả địa chỉ]
  RT -- booking_help --> BK[Nút mở Đặt lịch điền sẵn loại]
  RT -- "fallback (điểm dưới 0,35)" --> FB[Gợi ý 3 câu hỏi mẫu<br/>+ hotline/Zalo showroom]

  CARD --> LOGC
  FAQ --> LOGC
  INFO --> LOGC
  LQ --> LOGC
  ASK --> LOGC
  BK --> LOGC
  FB --> LOGC
  LOGC[(INSERT wp_gs_chat_logs<br/>intent · confidence · entities · product_ids)] --> RESP([JSON → ChatWidget render])
```

**Danh sách ý định ban đầu:** `greeting`, `product_search`, `price`, `stock`, `policy_payment`, `policy_shipping`, `policy_return`, `policy_warranty`, `policy_privacy`, `showroom_info`, `booking_help`, `booking_lookup`, `order_lookup`, `fallback`. Bảng từ khóa đặt trong `IntentClassifier` + phần FAQ có thể sửa ở trang cài đặt; `tests/php/` có bộ câu mẫu có dấu và không dấu, tối thiểu 30 câu, mục tiêu ≥ 90% nhận đúng ý định.

Thêm meta `_gs_norm` (tên + SKU + thương hiệu đã bỏ dấu) cập nhật trên `save_post_product`, vì collation `utf8mb4_unicode_ci` không coi `đ` = `d`.
