# PROJECT BRIEF – Website GreenSink (Nhóm 9 – QTDA CNTT – UEH)

> **Phiên bản 1.0 (LOCKED)** · 08/12/2026 · Lập từ tài liệu gốc trong `inputs/` (toàn văn ở `inputs/_extracted_text/`). Mọi thay đổi sau bản này phải ghi vào mục 0 và nhật ký thay đổi.

## 0. Quyết định đã chốt (v1.0 – PM xác nhận 08/12/2026)

| Mã | Quyết định | Hệ quả kỹ thuật |
|---|---|---|
| **D2** | Làm **bản demo chạy thật đầy đủ**: Chương XV đủ 15.1–15.6; nộp **source code + database `.sql` + hướng dẫn chạy trên XAMPP** | Gói tĩnh `assets/dist/` build sẵn; giảng viên không cần Node.js |
| **D4** | Nhà tài trợ giả định: **Ông Nguyễn Minh Khang – Giám đốc Công ty TNHH GreenSink** (thay "Nguyễn An Tế" để không trùng tên GV) | Dùng tên này trong web (Giới thiệu, footer, chính sách) và toàn bộ tài liệu PTTKHT |
| **QĐ-CB** | **Chatbot 100% cục bộ**, không API key/Internet: phân tích ý định + từ khóa tiếng Việt (hỗ trợ không dấu, vd "bon cau") bằng PHP trong plugin; truy vấn trực tiếp SP/giá/tồn kho WooCommerce; trả thẻ SP thật, FAQ chính sách/showroom, tra cứu lịch/đơn; log vào `wp_gs_chat_logs` | Mức **Mong muốn** (ngoài Charter) – khai rõ ở 15.1/15.6 |
| **QĐ-TT** | Thanh toán demo **giả lập cục bộ**: 2 gateway WooCommerce tự viết **VNPAY Sandbox** và **MoMo Sandbox** (trang mô phỏng Thành công/Thất bại, sinh mã GD, cập nhật trạng thái đơn & tồn kho, **khách hủy ≠ "đã thanh toán"**) + Chuyển khoản (`YC-09`) + COD (`YC-10`) | Đủ 4 phương thức theo Quality Baseline; 15.6 ghi rõ không kết nối cổng thật |
| **QĐ-ID** | **Bộ nhận diện GIẢ ĐỊNH** do nhóm đề xuất: logo chữ SVG; đen đá `#0D100F` ↔ trắng sứ `#F6F5F0`, nền phụ `#ECEAE4`, nhấn xanh lục trầm `#1F4E46`; font Be Vietnam Pro | Chi tiết ở `docs/03_3D_UI_UX_BLUEPRINT.md` |
| **QĐ-DL** | **Có** ô đồng ý xử lý dữ liệu cá nhân + link chính sách trên form đặt hàng & đặt lịch (`PC-05`, đề xuất CL2) | Checkbox bắt buộc, lưu thời điểm đồng ý |
| **QĐ-PL** | 6 trang chính sách **không trích số hiệu luật/nghị định chưa kiểm chứng**; chỉ viết "theo quy định pháp luật hiện hành" | Áp dụng cho nội dung seed |
| **KH-Outline** | Nhóm **chưa có** tệp KH-Outline (D1, D3, D5–D8) → các điểm đó không chặn việc làm website | Ghi nhận là thiếu |
> Ký hiệu nguồn: **[Charter]** 01 Project Charter · **[PMP]** 02 Project Management Plan · **[BT-PV]** 03 Quản lý Phạm vi · **[BT-TG]** 04 Thời gian · **[BT-CP]** 05 Chi phí · **[BT-CL]** 06 Chất lượng · **[Outline]** Nhom09 – DO AN (đề cương đồ án) · **[Slide ChX]** bài giảng TS. Nguyễn An Tế.
> Quy ước: mọi số liệu dưới đây chép từ nguồn; chỗ nào tài liệu không có ghi **[THIẾU]**; GreenSink là **doanh nghiệp giả định**, số liệu là **giả định có cơ sở**.

---

## 1. Bối cảnh doanh nghiệp & nỗi đau cần giải quyết

| Hạng mục | Nội dung | Nguồn |
|---|---|---|
| Doanh nghiệp | Công ty TNHH GreenSink – kinh doanh **thiết bị vệ sinh và phụ kiện nhà tắm** | [Charter] §1 |
| Quy mô | **1 showroom + 1 kho tại TP.HCM, 15 nhân viên** | [Charter] §1 |
| Sản phẩm | **~300 mã sản phẩm** (tên, giá, ảnh, thông số). Nhóm gợi ý: bồn cầu, lavabo, sen vòi, phụ kiện… | [Charter] §3.1; [Outline] 2.2 |
| Dịch vụ | Tư vấn tại showroom; khảo sát tại nhà | [Charter] §1; [Outline] 2.2 |
| Khách hàng mục tiêu | **[THIẾU]** – đề cương chỉ gợi ý giả định 3–4 nhóm (hộ gia đình xây/sửa nhà, chủ căn hộ cho thuê, nhà thầu nhỏ) | [Outline] 2.3 |
| Bên thực hiện | Công ty TNHH Công nghệ **NovaWeb** (5 thành viên = 5 SV Nhóm 9) | [Charter] §1, §3.6 |

**Quy trình thủ công hiện tại & nỗi đau** ([Charter] §2.1):
- Chưa có website/kênh bán online; bán tại showroom, tư vấn qua **Zalo, Facebook**.
- Khách chỉ biết giá/thông số khi đến showroom hoặc nhắn tin → nhân viên **mất nhiều thời gian trả lời tin nhắn hỏi giá**.
- Lịch tư vấn, khảo sát tại nhà **ghi nhận thủ công**.
- Không có đội công nghệ riêng; cần website **trước mùa mua sắm Tết Nguyên đán 2027**.

**Mục tiêu website** ([Charter] §1, §2.2, §3): khách xem sản phẩm, tìm/lọc, đặt hàng, thanh toán online, đặt lịch tư vấn/khảo sát; nhân viên quản lý sản phẩm, đơn hàng, lịch hẹn, nội dung trang.
Chỉ tiêu kinh doanh (**KHÔNG dùng làm tiêu chí nghiệm thu**, GreenSink tự theo dõi đến 22/03/2027): ≥ 120 đơn online, ≥ 150 lượt đặt lịch qua web, tin nhắn hỏi giá T3/2027 giảm ≥ 50% so với T11/2026.

**Thông số hợp đồng** ([Charter] §1, §7; [PMP] §1, §17): trọn gói **80.000.000 đ** (chưa VAT; VAT 8% → 86,4 tr) · 19/10 – 31/12/2026 (11 tuần, 54 ngày làm việc) · **ra mắt 22/12/2026** · bảo hành 3 tháng đến **31/03/2027** · BAC 64,0 tr (nhân sự 57,4 + bản quyền 5,0 + khác 1,6) + dự phòng 6,4 = ngân sách thực hiện **70,4 tr** · thanh toán 30/40/30%.

---

## 2. Quy ước bắt buộc của nhóm & môn học

### 2.1 Quy ước đặt tên/thuật ngữ ([Outline] tr.2)
| Quy ước | Chuẩn | Ghi chú lỗi cũ |
|---|---|---|
| Tên nhóm | **Nhóm 9** | Tệp/bìa 01–05 ghi nhầm **"Nhom10/Nhóm 10"**; chỉ 06 Chất lượng ghi đúng "Nhóm 9" |
| Tài liệu yêu cầu | **URD** (User Requirement Document – theo [Slide Ch3]) | [Charter] Bảng 4, mốc M2/M3, [PMP] §6/§10, WBS 2.1, [BT-CL] §6.2 còn ghi **SRS** |
| Mã yêu cầu | **YC-xx** (chức năng), **PC-xx** (phi chức năng) | [BT-PV] Bảng 3 |
| Mức ưu tiên | **2 mức: Bắt buộc / Mong muốn** – mọi chức năng trong Charter = Bắt buộc; ngoài Charter = Mong muốn, chỉ làm khi qua quy trình thay đổi | [BT-PV] §3 |
| Văn phong | Viết như **kế hoạch** ("sẽ", "dự kiến"), không ghi "đã đạt/đã hoàn thành" | [Outline] tr.2 |
| Nhà tài trợ | **Ông Nguyễn Minh Khang – Giám đốc GreenSink** (D4 đã chốt; tài liệu gốc ghi "Nguyễn An Tế" phải sửa) | [Outline] tr.2; mục 0 |
| Dữ liệu cá nhân | Không ghi SĐT/email thật; dữ liệu thử dùng thông tin **giả lập** | [Outline] 11.5; [BT-CL] §6.2 |
| Khai báo AI | Mọi phần AI viết/sửa phải ghi nhật ký (ngày, công cụ, mục, AI làm gì, nhóm sửa gì) → mục XVI | [Outline] tr.2, XVI |

### 2.2 Vai trò các bên liên quan ([Charter] §3.7–3.9; [PMP] §2.1–2.2, §15)
| Người / Bên | Vai trò | Trách nhiệm chính liên quan website |
|---|---|---|
| Ông Nguyễn Minh Khang (Giám đốc GreenSink)* | Nhà tài trợ | Duyệt Charter, PMP, URD + thiết kế (M2), thay đổi phạm vi/giá/mốc; ký nghiệm thu M6 |
| Trưởng bộ phận bán hàng GreenSink | Đầu mối nghiệp vụ | Làm rõ yêu cầu, cung cấp dữ liệu SP, demo, **UAT + ký biên bản UAT** |
| Nhân viên bán hàng GreenSink | Người dùng trang quản trị | Tự đăng SP, xử lý đơn, quản lý lịch hẹn sau đào tạo |
| Khách mua hàng | Người dùng website | Xem giá, đặt hàng, thanh toán thuận tiện |
| Trần Đức Phát | Trưởng dự án (20%) | Kế hoạch, kiểm soát thay đổi, hợp đồng, hồ sơ thông báo web, chủ trì QA |
| Nguyễn Hoàng Phúc | BA + UI/UX | URD, thiết kế Figma, nhật ký thay đổi, nhập 300 mã, đào tạo |
| Hồ Trọng Phúc | Dev Sprint 1 | Cài nền tảng, danh mục, trang SP, tìm kiếm/lọc, trang chính sách; hỗ trợ sau ra mắt |
| Nguyễn Ngọc Triều Phương | Dev Sprint 2 | Máy chủ, sao lưu, giỏ hàng, đặt hàng, thanh toán, đặt lịch, trang quản trị, ra mắt |
| Lê Quân | Tester/QA | Test case, ma trận truy vết YC↔WBS↔test case, kiểm thử hệ thống, tổ chức UAT |
| UBND TP.HCM; VNPAY, MoMo; NCC tên miền/máy chủ | Bên ngoài | Xác nhận thông báo web; cổng thanh toán; hạ tầng (đứng tên GreenSink) |

\* Theo D4; tài liệu gốc ghi "Nguyễn An Tế".

### 2.3 Lưu ý Chương XV – Sản phẩm & tiêu chí nộp bài ([Outline] tr.39)
- Chương XV là **phần thêm, tùy quyết định D2**: nếu chỉ làm mockup → đổi tên "Thiết kế giao diện", giữ 15.1/15.4/15.6.
- **[Slide Ch0] tr.17: đồ án nộp source code, data** (slide Ch0 **không có** trong bộ slide được cung cấp – chỉ dẫn lại qua [Outline]).
- 15.1 Giới thiệu bản demo: có chức năng nào, **khác bản thật ở đâu**.
- 15.2 Kiến trúc: WordPress, WooCommerce, giao diện, plugin (đặt lịch, thanh toán…) + **1 sơ đồ đơn giản**.
- 15.3 Môi trường cài đặt: phần mềm (**LocalWP hoặc XAMPP**), phiên bản, **cách chạy lại trên máy khác**.
- 15.4 Ảnh chụp bắt buộc: **trang chủ, danh mục, chi tiết SP, giỏ hàng, đặt hàng, đặt lịch, trang quản trị** (mỗi ảnh 1–2 câu).
- 15.5 Bảng **test case chạy thật** trên demo: mã | mô tả | kết quả | lỗi (format theo [BT-CL] §6.2: điều kiện đầu, dữ liệu thử, thao tác, kết quả mong đợi, phiên bản, thiết bị/trình duyệt, kết quả thực tế, mã lỗi).
- 15.6 Giới hạn demo (vd. **thanh toán ở chế độ thử**, ít dữ liệu mẫu).
- 9.5: số lỗi Pareto đang giả định – **"nếu làm demo thật thì dùng lỗi thật"**.

---

## 3. Danh mục yêu cầu (URD – [BT-PV] §5; [Charter] §3.2; [PMP] §18)

### 3.1 Yêu cầu chức năng (18 – tất cả **Bắt buộc**)
| Mã | Yêu cầu | Gói WBS | Tiêu chí chấp nhận / kịch bản nghiệm thu |
|---|---|---|---|
| YC-01 | Danh mục sản phẩm | 3.1 | Test case đạt |
| YC-02 | Chi tiết SP: ảnh, giá, thông số, tình trạng còn hàng | 3.1 | 300 mã đủ tên/giá/ảnh/thông số; kiểm 30 mã ngẫu nhiên **0 sai giá** (1 giá sai → trả lô) |
| YC-03 | Tìm kiếm sản phẩm | 3.1 | Test case đạt (vd lỗi: gõ "bon cau" không ra kết quả = lỗi Trung bình) |
| YC-04 | Lọc theo **loại, thương hiệu, khoảng giá** | 3.1 | Test case đạt |
| YC-05 | Giỏ hàng | 3.2 | Đúng SP, đúng giá từ trang chi tiết vào đơn |
| YC-06 | Đặt hàng **không bắt buộc tạo tài khoản** (guest checkout) | 3.2 | Test case đạt |
| YC-07 | Thanh toán **VNPAY** | 3.2 | Giao dịch thử thành công; đối chiếu mã GD, số tiền, trạng thái đúng đơn; **khách hủy → đơn không thành "đã thanh toán"** |
| YC-08 | Thanh toán **ví MoMo** | 3.2 | Như YC-07 |
| YC-09 | **Chuyển khoản** ngân hàng | 3.2 | Đơn ở trạng thái **chờ đối soát** đến khi xác nhận nhận tiền |
| YC-10 | **COD** | 3.2 | Đơn ghi đúng số tiền cần thu khi giao |
| YC-11 | Đặt lịch **tư vấn tại showroom** | 3.2 | Nhân viên tìm thấy lịch trên trang quản trị, phân biệt đúng loại, đọc đúng thời gian/địa điểm (thông báo "thành công" phía khách **chưa đủ**) |
| YC-12 | Đặt lịch **khảo sát tại nhà** | 3.2 | Như YC-11 |
| YC-13 | Quản trị sản phẩm | 3.2 | Nhân viên tự đăng SP trong buổi đào tạo/UAT |
| YC-14 | Quản trị đơn hàng | 3.2 | Đổi được trạng thái đơn (không đổi được = lỗi Cao) |
| YC-15 | Quản trị lịch hẹn | 3.2 | Nhân viên tự quản lý lịch hẹn |
| YC-16 | **Phân quyền tài khoản nhân viên** | 3.2 | Tách quyền theo nhiệm vụ; chỉ một số vai trò xem đơn/lịch (chống lộ dữ liệu) |
| YC-17 | **6 trang chính sách**: mua hàng, thanh toán, giao hàng, đổi trả, bảo hành, bảo vệ dữ liệu cá nhân | 3.1 | Đủ trang (đối chiếu danh mục) – điều kiện hồ sơ thông báo web |
| YC-18 | Quản lý nội dung hiển thị trên trang (từ [Charter] §3, không có trong §3.2) | 3.2 | Test case đạt |

### 3.2 Yêu cầu phi chức năng
| Mã | Yêu cầu | Mức chấp nhận | Cách đo |
|---|---|---|---|
| PC-01 | Hiển thị đa thiết bị | Đúng trên **Chrome, Safari, Edge; Android, iPhone** | Kiểm thử thủ công (ghi cấu hình thiết bị) |
| PC-02 | Tốc độ | **LCP ≤ 2,5 s trên di động** cho **trang chủ + trang sản phẩm** | **PageSpeed Insights, dữ liệu lab, chế độ Mobile** |
| PC-03 | An toàn | **HTTPS toàn site; sao lưu tự động hằng ngày; khôi phục thử thành công**; bản sao lưu ngoài máy chủ | Kiểm tra cấu hình, khôi phục thử |
| PC-04 | Môi trường | **WordPress + WooCommerce**; máy chủ cloud **tại Việt Nam** (2 vCPU, 4 GB RAM – [Charter] §3.6) | Kiểm tra cấu hình |
| PC-05 | Pháp lý | Xác nhận thông báo website; đủ 6 trang chính sách viết "theo quy định pháp luật hiện hành" (QĐ-PL); **ô đồng ý xử lý DLCN + link chính sách** bắt buộc trên form đặt hàng & đặt lịch (QĐ-DL) | Đối chiếu danh mục; kiểm thử form |
| PC-06 | Thời gian | Ra mắt **22/12/2026** (M5) | Mốc |

### 3.3 Quality Baseline – tiêu chí nghiệm thu tổng ([PMP] §18; [BT-CL] Bảng 4)
| Chỉ tiêu | Mức chấp nhận |
|---|---|
| Chức năng | **100% test case Bắt buộc đạt** (ca bị chặn/chưa chạy vẫn tính vào mẫu số) |
| Lỗi tồn đọng | **0 lỗi Nghiêm trọng / Cao** trước ra mắt |
| Thanh toán | **Đủ 4 phương thức** VNPAY, MoMo, chuyển khoản, COD giao dịch thử thành công + 1 giao dịch thật giá trị nhỏ trước ra mắt |
| Tốc độ | LCP ≤ 2,5 s Mobile (trang chủ, trang SP) |
| Hiển thị | Chrome/Safari/Edge, Android/iPhone |
| Dữ liệu SP | 300 mã đủ trường; 30 mã mẫu không sai giá |
| An toàn | HTTPS, backup hằng ngày, restore thử OK |
| Pháp lý | Đủ 6 trang chính sách + xác nhận thông báo |
| Đào tạo | Nhân viên tự đăng SP, xử lý đơn, quản lý lịch hẹn |
| Bảo hành | Lỗi do NovaWeb sửa miễn phí theo thời hạn mức lỗi đến 31/03/2027 |

Phân loại lỗi ([PMP] Bảng 6): **Nghiêm trọng** (site sập, không đặt/thanh toán được, sai giá, lộ DLKH) – 24 h · **Cao** (chức năng bắt buộc sai, không có cách thay thế) – 2 ngày LV · **Trung bình** – trước 18/12 · **Thấp** (hiển thị, chính tả) – trước 31/12.

Yêu cầu khác: thành phần bàn giao (đào tạo, tài liệu HDSD, tài khoản quản trị, **mã nguồn**, bản quyền theme/plugin, bản sao lưu) – [BT-PV] §5.3; tên miền/máy chủ/cổng TT đứng tên GreenSink.

---

## 4. Ranh giới phạm vi ([Charter] §3.5; [BT-PV] §6.3)

| ✅ Trong phạm vi (hợp đồng) | ❌ Ngoài phạm vi |
|---|---|
| Phân tích yêu cầu, thiết kế UI (Figma), phát triển, kiểm thử website (phần khách + trang quản trị) | **Ứng dụng di động** |
| Cài đặt, cấu hình máy chủ; tích hợp **VNPAY, MoMo** + chuyển khoản + COD | **Kết nối phần mềm kế toán / quản lý kho** |
| Hỗ trợ GreenSink đăng ký tên miền, máy chủ, cổng thanh toán | **Chụp ảnh sản phẩm** |
| **Nhập dữ liệu 300 mã sản phẩm** | **Quảng cáo trả phí, dịch vụ SEO** |
| Chuẩn bị hồ sơ thông báo website + 6 trang chính sách | Chi phí tên miền, máy chủ, phí giao dịch (GreenSink trả) |
| Đào tạo nhân viên + tài liệu HDSD | Vận hành, bảo trì **ngoài thời gian bảo hành**; nâng cấp chức năng |
| Hỗ trợ sau ra mắt đến 31/12/2026; bảo hành lỗi đến 31/03/2027 | Tài liệu kỹ thuật riêng (nếu cần → yêu cầu mới) |
| | **Báo cáo đơn hàng / doanh thu** (URD không có – [BT-CL] CL2) |
| | Tính năng ngoài Charter (vd ví dụ minh họa **TĐ-01 "tích điểm"**) → chỉ làm khi có phụ lục hợp đồng |

**Ranh giới bản demo đồ án (Chương XV):** chạy local (XAMPP/LocalWP), thanh toán **sandbox/chế độ thử**, dữ liệu mẫu có thể < 300 mã, không có HTTPS/cloud VN/xác nhận UBND thật → phải khai rõ ở 15.6.

---

## 5. Khoảng trống & cơ hội nâng cấp trải nghiệm

### 5.1 Lõi bắt buộc (không được hy sinh)
YC-01 → YC-18, PC-01 → PC-06, Quality Baseline. Đặc biệt các điểm "dễ trượt" khi làm web 3D:
- **PC-02 LCP ≤ 2,5 s Mobile** trên trang chủ + trang SP → hero 3D phải là **ảnh poster tĩnh làm phần tử LCP**, canvas 3D tải lười sau tương tác/idle; trang sản phẩm ưu tiên ảnh tối ưu (rủi ro "trang chậm do ảnh lớn" 9 điểm – [BT-CL] Bảng 7).
- **PC-01 Safari/iPhone**: WebGL/scroll animation phải có fallback; lỗi che nút đặt hàng trên điện thoại được chấm **12 điểm – mức Cao**.
- **YC-13/YC-18 + đào tạo**: nhân viên phải **tự cập nhật SP và nội dung qua wp-admin** – lý do chọn WordPress ([Charter] §3). Giao diện React/3D không được khóa nội dung trong mã nguồn.
- **YC-16**: phân quyền theo vai trò (nhân viên bán hàng không có quyền quản trị cửa hàng toàn phần – trùng với quy định `manage_woocommerce` trong CLAUDE.md).
- **YC-06 guest checkout** và kịch bản hủy thanh toán / chờ đối soát / COD đúng số tiền.

### 5.2 Điểm nâng cấp trải nghiệm (ngoài URD → mức **Mong muốn**)
| Nâng cấp | Có trong tài liệu gốc? | Cách định vị trong đồ án |
|---|---|---|
| Giao diện 3D tương tác + scrollytelling (cảm hứng motionsites.ai) | **Không** | Cách hiện thực PC-01/"Features" sáu yếu tố CL; không thêm chức năng nghiệp vụ → không đổi phạm vi, miễn giữ PC-02 |
| Chatbot | **Không** | **CHỐT (QĐ-CB):** chatbot cục bộ, mức Mong muốn; giải nỗi đau "trả lời tin nhắn hỏi giá" ([Charter] §2.1) |
| Báo cáo đơn hàng/doanh thu trong admin | Không (CL2 ghi rõ thiếu) | Chỉ dùng báo cáo mặc định WooCommerce, không tự làm thêm |
| Ô đồng ý DLCN trên form | Đề xuất CL2 | **CHỐT (QĐ-DL):** làm trên form đặt hàng + đặt lịch |
| Biến thể SP (màu/kích thước) | Câu hỏi phỏng vấn, **chưa có câu trả lời** | Giả định: dùng biến thể WooCommerce chuẩn cho chất liệu/màu (vd sen vòi chrome/đen nhám) |

### 5.3 Khoảng trống thông tin **[THIẾU]**
- Danh sách thương hiệu, cây danh mục, khoảng giá thật; dữ liệu 300 mã (tài liệu không kèm dữ liệu mẫu).
- Thông tin form đặt lịch (trường nào, ai xác nhận, giới hạn khu vực khảo sát, khung giờ showroom).
- Danh sách vai trò nhân viên cụ thể và quyền từng vai trò (YC-16).
- Phạm vi "quản lý nội dung trang" (YC-18) là những khối nào.
- Nhận diện thương hiệu – không có trong tài liệu gốc → **đã dùng bộ nhận diện giả định (QĐ-ID)**.
- Tệp **[KH-Outline]** (16 điểm mâu thuẫn mục 3.2 + quyết định **D1–D8**), tài liệu **[Nhóm 2]**, **slide Ch0** và **Ch8** – được [Outline] nhắc tới nhưng **không có trong bộ tài liệu gửi kèm**.

---

## 6. Mâu thuẫn / điểm chưa rõ cần xác nhận

| # | Vấn đề | Nguồn | Ảnh hưởng tới website |
|---|---|---|---|
| 1 | ~~D2 – demo thật hay mockup?~~ → **ĐÃ CHỐT: demo thật** | [Outline] XV | Chương XV đầy đủ |
| 2 | ~~D4 – tên nhà tài trợ~~ → **ĐÃ CHỐT: Ông Nguyễn Minh Khang** | [Outline] tr.2; [Charter] §3.7 | Trang Giới thiệu/footer, tài liệu PTTKHT |
| 3 | Nhóm 10 vs Nhóm 9; SRS vs URD | 01–05 vs 06, [Outline] | Đặt tên tệp, tài liệu, comment mã nguồn |
| 4 | Phương án R2 "ra mắt chỉ với chuyển khoản + COD" **trái** Quality Baseline 4 phương thức | [Charter] §4; [BT-CL] CL2; [BT-PV] §9.3 | **Đã xử lý ở demo (QĐ-TT):** đủ 4 phương thức giả lập |
| 5 | Bảo hành đến 31/03/2027 nhưng dự án đóng 31/12/2026; chưa có ngân sách bảo hành | [BT-PV] §6.5; [BT-CP] §2.4 | Không ảnh hưởng code |
| 6 | Thanh lý hợp đồng 31/12/2026 trong khi đợt 3 thu 08/01/2027 | [BT-PV] | Không ảnh hưởng code |
| 7 | Dự phòng 6,4 tr gọi "dự phòng quản lý" (ngoài baseline) vs contingency | [PMP] §17; [BT-CP] §4.4 | Không ảnh hưởng code |
| 8 | Căn cứ pháp lý (Luật TMĐT 122/2025/QH15, NĐ 248/2026/NĐ-CP, thủ tục UBND) **chưa kiểm chứng** | [Charter] §3.2; [BT-PV]; [Outline] 3.1.2 | **Đã xử lý (QĐ-PL):** trang chính sách chỉ ghi "theo quy định pháp luật hiện hành" |
| 9 | M3 (04/12) yêu cầu đã nộp hồ sơ thông báo, nhưng công việc H kéo đến 11/12; đường găng 0 ngày đệm trước M5 | [BT-TG] | Không ảnh hưởng code |
| 10 | YC-18 lấy từ Charter §3 chứ không phải §3.2 | [BT-PV] §5.1 | Cần chốt phạm vi "nội dung trang" |
| 11 | Đề xuất R9–R11 (sai dữ liệu SP, xung đột plugin, lỗi đặt hàng trên điện thoại) chưa được đưa vào Risk Register | [BT-CL] CL3 | R10/R11 liên quan trực tiếp tới việc thêm theme 3D tùy biến |
| 12 | Stack trong CLAUDE.md (React + Three.js + plugin đặt lịch tự viết) khác mô tả gốc ("plugin có sẵn cho giỏ hàng, thanh toán, đặt lịch") | [Charter] §3; CLAUDE.md | Giải thích "làm hay mua" ở 15.2; nội dung động qua REST/`wp_localize_script` (xem `01_SYSTEM_ARCHITECTURE.md` §3.2) |
