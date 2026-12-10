<?php
/**
 * Dọn dữ liệu thử (Đợt 2) + nạp bộ dữ liệu vận hành mẫu sạch cho Dashboard/ảnh minh chứng.
 * 100% thông tin cá nhân là GIẢ LẬP (SĐT dải 0900111xxx, email @example.com) – quy ước [Outline] 11.5.
 * Chạy lại được nhiều lần (xóa bộ mẫu cũ rồi nạp lại, ngày tính theo hôm nay).
 * Chạy: C:\xampp\php\php.exe scripts\seed-demo.php
 */
if (PHP_SAPI !== 'cli') { exit(1); }
$env = require __DIR__ . '/setup.env.php';
$_SERVER['HTTP_HOST']   = 'localhost';
$_SERVER['REQUEST_URI'] = '/greensink/';
$_SERVER['REMOTE_ADDR'] = '127.0.0.1';
require $env['wp_path'] . '/wp-load.php';

use GreenSink\Booking\Services\AppointmentService;
use GreenSink\Booking\Services\ChatbotService;
use GreenSink\Booking\Services\SlotService;

wp_set_current_user(1);
add_filter('pre_wp_mail', '__return_true'); // không gửi mail xác nhận cho dữ liệu mẫu
global $wpdb;
$p   = $wpdb->prefix;
$tz  = wp_timezone();
$now = SlotService::now();

// 1) Dọn: toàn bộ lịch hẹn/log/chat log (chỉ có dữ liệu thử) + đơn thử #126 + đơn mẫu của lần chạy trước.
foreach (['gs_appointment_logs', 'gs_appointments', 'gs_chat_logs'] as $t) {
    $wpdb->query("TRUNCATE TABLE `{$p}{$t}`");
}
$old = wc_get_orders(['limit' => -1, 'status' => array_keys(wc_get_order_statuses()), 'meta_key' => '_gs_demo', 'meta_value' => '1']);
if ($o = wc_get_order(126)) { $old[] = $o; }
foreach ($old as $o) {
    wc_increase_stock_levels($o); // chỉ cộng lại dòng đã trừ kho
    $o->delete(true);
}

// Ngày làm việc (bỏ Chủ nhật) lệch $n ngày so với hôm nay.
$workday = static function (int $n) use ($now): string {
    $d = $now->modify(($n >= 0 ? '+' : '') . $n . ' days');
    if ((int) $d->format('N') === 7) { $d = $d->modify($n >= 0 ? '+1 day' : '-1 day'); }
    return $d->format('Y-m-d');
};
$sku   = static fn (string $s): int => (int) wc_get_product_id_by_sku($s);
$staff = get_user_by('login', $env['staff_user'] ?? '')?->ID ?: 1;

// 2) 4 lịch hẹn: 2 showroom + 2 khảo sát; hôm nay có 2 lịch (1 chờ xác nhận, 1 đã xác nhận).
$appts = [
    ['showroom', $workday(-1), '10:00', 'Trần Thị Mai Anh', '0900111201', 'maianh.demo@example.com', '', '', 'Xem mẫu bồn cầu thông minh cho căn hộ mới.', 'GS-BC420', -4, ['confirmed', 'completed']],
    ['home_survey', $now->format('Y-m-d'), '15:00', 'Lê Hoàng Phúc', '0900111202', '', '25 Đường Nguyễn Thị Thập, Phường Tân Phú', 'Quận 7', 'Khảo sát cải tạo 2 phòng tắm, cần báo giá trọn bộ.', 'GS-LV430', -2, ['confirmed']],
    ['showroom', $now->format('Y-m-d'), '16:00', 'Phạm Ngọc Hân', '0900111203', 'ngochan.demo@example.com', '', '', 'Muốn so sánh lavabo âm bàn và bán âm.', 'GS-LV220', -1, []],
    ['home_survey', $workday(2), '08:00', 'Võ Minh Tuấn', '0900111204', '', '118 Đường Xô Viết Nghệ Tĩnh, Phường 21', 'Quận Bình Thạnh', 'Nhà phố 3 tầng, đo đạc vị trí lắp bồn cầu treo tường.', 'GS-BC205', 0, []],
];
$codes = [];
foreach ($appts as [$type, $date, $slot, $name, $phone, $email, $addr, $dist, $note, $pSku, $ago, $flow]) {
    $made = $now->modify("$ago days")->setTime(9, 15);
    $row  = ['appt_type' => $type, 'appt_date' => $date, 'slot_start' => $slot, 'customer_name' => $name, 'customer_phone' => $phone,
             'consent_at' => $made->format('Y-m-d H:i:s'), 'source' => 'web', 'note' => $note, 'product_id' => $sku($pSku)];
    if ($email) { $row['customer_email'] = $email; }
    if ($type === 'home_survey') { $row['address'] = $addr; $row['district'] = $dist; }
    $r = SlotService::reserve($row, $made->modify('-1 day')); // giữ chỗ "như lúc khách đặt"
    if (!is_array($r)) { fwrite(STDERR, "Không giữ được chỗ $date $slot: $r\n"); exit(1); }
    if ($flow) { AppointmentService::assign($r['id'], $staff, 1); }
    foreach ($flow as $to) { AppointmentService::changeStatus($r['id'], $to, '', $staff); }
    $ts = $made->format('Y-m-d H:i:s');
    $wpdb->update("{$p}gs_appointments", ['created_at' => $ts, 'consent_at' => $ts], ['id' => $r['id']]);
    $wpdb->query($wpdb->prepare("UPDATE {$p}gs_appointment_logs SET created_at = %s WHERE appointment_id = %d AND action = 'created'", $ts, $r['id']));
    $codes[] = $r['code'];
}

// 3) 3 đơn hàng mẫu: VNPAY processing, COD processing, Chuyển khoản on-hold (chờ đối soát).
$orders = [
    ['gs_vnpay', 'processing', 'Nguyễn Thanh Bình', '0900111301', 'thanhbinh.demo@example.com', '42 Đường Lê Văn Sỹ, Phường 13', 'Quận Phú Nhuận', [['GS-BC101', 1], ['GS-SV708', 1]], -2],
    ['cod', 'processing', 'Đặng Thu Trang', '0900111302', 'thutrang.demo@example.com', '9 Đường Cộng Hòa, Phường 4', 'Quận Tân Bình', [['GS-LV110', 1], ['GS-SV210', 1], ['GS-PK100', 1]], -1],
    ['bacs', 'on-hold', 'Huỳnh Gia Khang', '0900111303', 'giakhang.demo@example.com', '310 Đường Võ Văn Ngân, Phường Bình Thọ', 'TP. Thủ Đức', [['GS-SV100', 1], ['GS-PK620', 2]], 0],
];
$gateways = WC()->payment_gateways()->payment_gateways();
$ids = [];
foreach ($orders as [$pm, $status, $name, $phone, $email, $addr, $dist, $items, $ago]) {
    [$first, $last] = [mb_substr($name, 0, mb_strrpos($name, " ")), mb_substr($name, mb_strrpos($name, " ") + 1)]; // Woo ghép "first last" → "Huỳnh Gia Khang"
    $o = wc_create_order(['created_via' => 'checkout']);
    foreach ($items as [$s, $q]) {
        $prod = wc_get_product($sku($s));
        if ($prod->is_type('variable')) { $prod = wc_get_product($prod->get_children()[0]); }
        $o->add_product($prod, $q);
    }
    $addrArr = ['first_name' => $first, 'last_name' => $last, 'address_1' => $addr, 'city' => $dist, 'state' => '', 'country' => 'VN', 'phone' => $phone, 'email' => $email];
    $o->set_address($addrArr, 'billing');
    unset($addrArr['email']);
    $o->set_address($addrArr, 'shipping');
    $o->set_payment_method($gateways[$pm] ?? $pm);
    $o->set_payment_method_title(($gateways[$pm] ?? null)?->get_title() ?? $pm);
    $o->set_date_created($now->modify("$ago days")->setTime(9, 20 + 10 * count($ids))->getTimestamp());
    $o->update_meta_data('_gs_demo', '1');
    $o->update_meta_data('_gs_consent_at', $now->modify("$ago days")->format('Y-m-d H:i:s'));
    $o->calculate_totals();
    if ($pm === 'gs_vnpay') {
        $o->set_transaction_id('VNP-DEMO-' . $now->format('ymd') . '01');
        $o->set_date_paid($o->get_date_created()->getTimestamp());
    }
    $o->set_status($status, 'Dữ liệu vận hành mẫu (giả lập).');
    $o->save();
    wc_reduce_stock_levels($o->get_id());
    $ids[] = $o->get_id();
}

// 4) 5 nhật ký chatbot đi qua chính ChatbotService (có dấu + không dấu, 1 câu fallback).
$msgs = [
    ['Bồn cầu một khối dưới 15 triệu còn hàng không?', -3, '09:12'],
    ['lavabo am ban gia bao nhieu', -2, '14:40'],
    ['Showroom mở cửa mấy giờ, ở đâu vậy?', -1, '19:05'],
    ['chinh sach bao hanh bon cau thong minh the nao', 0, '08:31'],
    ['Bên mình có nhận thi công chống thấm sân thượng không?', 0, '10:02'],
];
$chat = [];
foreach ($msgs as $i => [$m, $ago, $at]) {
    $r = ChatbotService::reply($m, md5('gs-demo-session-' . intdiv($i, 2)));
    $chat[] = "{$r['intent']}/{$r['type']}";
    $wpdb->query($wpdb->prepare("UPDATE {$p}gs_chat_logs SET created_at = %s WHERE id = %d", $now->modify("$ago days")->format('Y-m-d') . " $at:00", $wpdb->get_var("SELECT MAX(id) FROM {$p}gs_chat_logs")));
}

echo json_encode(['appointments' => $codes, 'orders' => $ids, 'chat' => $chat, 'kpis' => array_intersect_key(\GreenSink\Booking\Services\DashboardService::kpis(), array_flip(['today', 'pending', 'bacs', 'fallback']))], JSON_UNESCAPED_UNICODE), "\n";
