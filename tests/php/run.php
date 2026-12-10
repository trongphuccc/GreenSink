<?php
/**
 * Kiểm thử đơn vị Đợt 2 (không cần PHPUnit). Chạy: C:\xampp\php\php.exe tests\php\run.php
 * Nạp WordPress thật (wp-load) vì SlotService dùng bảng wp_gs_appointments; bản ghi tạo ra được xóa khi kết thúc.
 */
if (PHP_SAPI !== 'cli') { exit(1); }
$env = require dirname(__DIR__, 2) . '/scripts/setup.env.php';
$_SERVER['HTTP_HOST']   = 'localhost';
$_SERVER['REQUEST_URI'] = '/greensink/';
require $env['wp_path'] . '/wp-load.php';

use GreenSink\Booking\Gateways\AbstractMockGateway as Gateway;
use GreenSink\Booking\Models\Appointment;
use GreenSink\Booking\Services\AppointmentService;
use GreenSink\Booking\Services\IntentClassifier;
use GreenSink\Booking\Services\LookupService;
use GreenSink\Booking\Services\SlotService;
use GreenSink\Booking\Services\VietnameseNormalizer as N;

$pass = 0;
$fail = 0;
function check(string $name, bool $ok, string $detail = ''): void
{
    global $pass, $fail;
    $ok ? $pass++ : $fail++;
    echo ($ok ? '  PASS ' : '  FAIL ') . $name . ($ok || $detail === '' ? '' : "  → $detail") . "\n";
}

// ---------------------------------------------------------------- 1. VietnameseNormalizer
echo "VietnameseNormalizer\n";
check('bỏ dấu + chữ thường', N::normalize('Bồn Cầu Một Khối TOTO') === 'bon cau mot khoi toto');
check('đ → d, gộp khoảng trắng', N::normalize("  Đá   xám  đen nhám ") === 'da xam den nham');
check('5tr → 5000000', N::money('duoi 5tr') === 'duoi 5000000');
check('2tr5 → 2500000', N::money('2tr5') === '2500000');
check('3 trieu 5 → 3500000', N::money('3 trieu 5') === '3500000');
check('500k → 500000', N::money('500k') === '500000');
check('"2tr con hang" không dính chữ', N::money('2tr con hang') === '2000000 con hang', N::money('2tr con hang'));
check('đồng nghĩa toilet → bon cau', N::canonical('toilet toto') === 'bon cau toto', N::canonical('toilet toto'));
check('"bon cau" giữ nguyên', N::canonical('bon cau') === 'bon cau');
check('full(): dấu + tiền + đồng nghĩa', N::full('Toilet dưới 5 triệu') === 'bon cau duoi 5000000', N::full('Toilet dưới 5 triệu'));

// ---------------------------------------------------------------- 2. IntentClassifier (≥ 30 câu, có/không dấu, ≥ 90 %)
echo "IntentClassifier\n";
$cases = [
    ['Xin chào', 'greeting'], ['chao ban', 'greeting'], ['hello shop', 'greeting'],
    ['Tìm bồn cầu một khối', 'product_search'], ['co lavabo dat ban khong', 'product_search'], ['toilet treo tuong', 'product_search'],
    ['sen tắm cây INAX', 'product_search'], ['voi lavabo nong lanh', 'product_search'],
    ['Bồn cầu TOTO giá bao nhiêu', 'price'], ['lavabo duoi 2tr', 'price'], ['sen voi tu 3 trieu den 8 trieu', 'price'], ['gia bon cau caesar', 'price'],
    ['Bồn cầu GS-BC101 còn hàng không', 'stock'], ['lavabo con hang khong', 'stock'], ['het hang chua', 'stock'],
    ['Thanh toán bằng những cách nào', 'policy_payment'], ['co nhan chuyen khoan khong', 'policy_payment'], ['tra gop momo duoc khong', 'policy_payment'],
    ['Giao hàng mất mấy ngày', 'policy_shipping'], ['phi lap dat bao nhieu', 'policy_shipping'],
    ['Chính sách đổi trả thế nào', 'policy_return'], ['hang loi doi duoc khong', 'policy_return'],
    ['Bảo hành bao lâu', 'policy_warranty'], ['bao hanh bon cau may nam', 'policy_warranty'],
    ['Dữ liệu cá nhân của tôi dùng để làm gì', 'policy_privacy'], ['bao mat thong tin', 'policy_privacy'],
    ['Showroom ở đâu', 'showroom_info'], ['gio mo cua showroom', 'showroom_info'], ['hotline la so may', 'showroom_info'],
    ['Tôi muốn đặt lịch khảo sát tại nhà', 'booking_help'], ['dat lich xem mau', 'booking_help'],
    ['Tra cứu lịch hẹn GS-LH-261210-ABCD 0901234567', 'booking_lookup'], ['kiem tra lich hen cua toi', 'booking_lookup'],
    ['Đơn hàng 123 của tôi tới đâu rồi', 'order_lookup'], ['tra cuu don hang', 'order_lookup'],
    ['asdkj qwe zzz', 'fallback'], ['thời tiết hôm nay', 'fallback'],
];
$ok = 0;
foreach ($cases as [$q, $want]) {
    $got = IntentClassifier::classify($q)['intent'];
    if ($got === $want) {
        $ok++;
    } else {
        echo "    lệch: \"$q\" → $got (mong đợi $want)\n";
    }
}
$rate = $ok / count($cases);
check(sprintf('%d câu, đúng %d (%.1f %%) ≥ 90 %%', count($cases), $ok, $rate * 100), count($cases) >= 30 && $rate >= 0.9);
$e = IntentClassifier::classify('bồn cầu TOTO dưới 5 triệu')['entities'];
check('thực thể: nhóm + hãng + giá trần', ($e['category'] ?? '') === 'bon-cau' && ($e['max'] ?? 0) === 5000000 && !empty($e['brand']), json_encode($e));

// ---------------------------------------------------------------- 3. SlotService: 2 chỗ/khung, chặn đặt trùng, hủy trả chỗ
echo "SlotService\n";
$tz  = wp_timezone();
$now = new DateTimeImmutable('2026-12-08 09:00', $tz); // Thứ Ba
check('khóa Chủ nhật', SlotService::dayLock('2026-12-13', $now) === 'sunday');
check('khóa ngày đã qua', SlotService::dayLock('2026-12-07', $now) === 'past');
check('khóa ngày > 30 ngày', SlotService::dayLock('2027-01-08', $now) === 'too_far');
check('nhận ngày thứ 30', SlotService::dayLock('2027-01-07', $now) === null);
check('khóa khung hôm nay cách < 2 giờ', SlotService::slotLock('showroom', '2026-12-08', '10:00', $now) === 'lead');
check('nhận khung hôm nay cách ≥ 2 giờ', SlotService::slotLock('showroom', '2026-12-08', '11:00', $now) === null);
check('khóa giờ ngoài danh sách', SlotService::slotLock('home_survey', '2026-12-09', '09:00', $now) === 'invalid');
check('mã lịch GS-LH-YYMMDD-XXXX', (bool) preg_match('/^GS-LH-261208-[A-HJ-NP-Z2-9]{4}$/', SlotService::code($now)), SlotService::code($now));

// Khung thử: ngày làm việc thật trong 30 ngày tới, khung 16:00 showroom, bỏ qua nếu đã có khách thật.
$real = SlotService::now();
$day  = $real->modify('+27 days');
if ((int) $day->format('N') === 7) { $day = $day->modify('-1 day'); }
$date    = $day->format('Y-m-d');
$created = [];
$base    = ['appt_type' => 'showroom', 'appt_date' => $date, 'slot_start' => '16:00', 'customer_phone' => '0900000000', 'consent_at' => current_time('mysql'), 'source' => 'admin'];
if ((Appointment::takenByDate('showroom', $date)['16:00'] ?? 0) > 0) {
    check("khung $date 16:00 trống để thử", false, 'đã có lịch thật, chọn ngày khác');
} else {
    $a = SlotService::reserve($base + ['customer_name' => 'Kiểm thử A']);
    $b = SlotService::reserve($base + ['customer_name' => 'Kiểm thử B']);
    $c = SlotService::reserve($base + ['customer_name' => 'Kiểm thử C']);
    foreach ([$a, $b, $c] as $r) { if (is_array($r)) { $created[] = $r['id']; } }
    check('khách 1 → chỗ 1', is_array($a) && $a['seat'] === 1);
    check('khách 2 → chỗ 2', is_array($b) && $b['seat'] === 2);
    check('khách 3 → bị từ chối "full"', $c === 'full', var_export($c, true));
    $dup = Appointment::insert($base + ['customer_name' => 'Ghi trùng', 'seat_no' => 1, 'booking_code' => 'GS-LH-TEST-DUP1', 'status' => 'pending', 'created_at' => current_time('mysql'), 'updated_at' => current_time('mysql')]);
    if (is_int($dup)) { $created[] = $dup; }
    check('UNIQUE slot_seat chặn ghi trùng chỗ ở tầng CSDL', $dup === 'duplicate_seat', var_export($dup, true));
    $grid = SlotService::grid('showroom', $date);
    $slot = array_values(array_filter($grid['slots'], static fn ($s) => $s['time'] === '16:00'))[0];
    check('lưới hiển thị còn 0/2 + lý do', $slot['left'] === 0 && $slot['lock'] === 'full');
    check('hủy bắt buộc lý do', AppointmentService::changeStatus($a['id'], 'cancelled', '') !== true);
    check('hủy có lý do', AppointmentService::changeStatus($a['id'], 'cancelled', 'Kiểm thử trả chỗ') === true);
    check('hủy → seat_no = NULL', Appointment::find($a['id'])['seat_no'] === null);
    $d = SlotService::reserve($base + ['customer_name' => 'Kiểm thử D']);
    if (is_array($d)) { $created[] = $d['id']; }
    check('chỗ được trả cho khách mới (chỗ 1)', is_array($d) && $d['seat'] === 1);
    check('không chuyển trái luồng (cancelled → confirmed)', AppointmentService::changeStatus($a['id'], 'confirmed') !== true);

    // Tra cứu: không lộ địa chỉ
    $hs = SlotService::reserve(['appt_type' => 'home_survey', 'appt_date' => $date, 'slot_start' => '15:00', 'customer_name' => 'Kiểm thử Địa Chỉ', 'customer_phone' => '0900000001', 'address' => '99 Đường Bí Mật', 'district' => 'Quận 7', 'consent_at' => current_time('mysql'), 'source' => 'admin']);
    if (is_array($hs)) {
        $created[] = $hs['id'];
        $res = LookupService::appointment($hs['code'], '0900000001');
        $json = json_encode($res, JSON_UNESCAPED_UNICODE);
        check('tra cứu đúng mã + SĐT', is_array($res) && $res['code'] === $hs['code']);
        check('tra cứu không trả địa chỉ/quận', !str_contains($json, 'Bí Mật') && !str_contains($json, 'Quận 7') && !isset($res['address']), $json);
        check('sai SĐT → không tìm thấy', LookupService::appointment($hs['code'], '0911111111') === null);
    }
}
global $wpdb;
foreach ($created as $id) {
    $wpdb->delete(Appointment::table(), ['id' => $id], ['%d']);
    $wpdb->delete($wpdb->prefix . 'gs_appointment_logs', ['appointment_id' => $id], ['%d']);
}

// ---------------------------------------------------------------- 4. Cổng mô phỏng: HMAC-SHA256
echo "Gateway HMAC\n";
$sig = Gateway::sign(126, 24560000, 'success', 'VNP2612080001');
check('chữ ký là HMAC-SHA256 hex', (bool) preg_match('/^[a-f0-9]{64}$/', $sig));
check('chữ ký đúng được chấp nhận', Gateway::verify(126, 24560000, 'success', 'VNP2612080001', $sig));
check('sửa số tiền → từ chối', !Gateway::verify(126, 1000, 'success', 'VNP2612080001', $sig));
check('đổi kết quả → từ chối', !Gateway::verify(126, 24560000, 'cancelled', 'VNP2612080001', $sig));
check('đổi mã giao dịch → từ chối', !Gateway::verify(126, 24560000, 'success', 'VNP2612080002', $sig));
check('đổi mã đơn → từ chối', !Gateway::verify(127, 24560000, 'success', 'VNP2612080001', $sig));
check('chữ ký rỗng → từ chối', !Gateway::verify(126, 24560000, 'success', 'VNP2612080001', ''));

echo "\n$pass đạt, $fail lỗi\n";
exit($fail ? 1 : 0);
