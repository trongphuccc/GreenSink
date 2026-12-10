<?php
/**
 * Trợ giúp CLI cho tests/e2e/run.mjs (chỉ chạy từ dòng lệnh, in JSON).
 *   php tests/e2e/helper.php env            → tài khoản từ scripts/setup.env.php
 *   php tests/e2e/helper.php reset          → xóa bộ đếm rate-limit, trả mốc id nhật ký chatbot
 *   php tests/e2e/helper.php order <id>     → trạng thái đơn
 *   php tests/e2e/helper.php appt <code>    → trạng thái lịch hẹn
 *   php tests/e2e/helper.php chat-since <id>
 *   php tests/e2e/helper.php last-order     → đơn E2E mới nhất
 *   php tests/e2e/helper.php cleanup <chatBaseline> <sessionBaseline> → dọn đơn/lịch/log do E2E sinh ra, trả lại tồn kho
 */
if (PHP_SAPI !== 'cli') { exit(1); }
const E2E_EMAIL = 'e2e@greensink.local';
const E2E_PHONE = '0900000999';
$env = require dirname(__DIR__, 2) . '/scripts/setup.env.php';
[$cmd, $arg] = [$argv[1] ?? '', $argv[2] ?? ''];
if ($cmd === 'env') {
    echo json_encode(['admin' => [$env['admin_user'], $env['admin_pass']], 'staff' => [$env['staff_user'], $env['staff_pass']], 'wp' => $env['wp_path'], 'email' => E2E_EMAIL, 'phone' => E2E_PHONE]);
    exit;
}
$_SERVER['HTTP_HOST']   = 'localhost';
$_SERVER['REQUEST_URI'] = '/greensink/';
require $env['wp_path'] . '/wp-load.php';
global $wpdb;
$p   = $wpdb->prefix;
$out = [];
switch ($cmd) {
    case 'reset':
        $wpdb->query("DELETE FROM {$wpdb->options} WHERE option_name LIKE '\\_transient%gs\\_rl\\_%'");
        $out = [
            'chat'    => (int) $wpdb->get_var("SELECT COALESCE(MAX(id),0) FROM {$p}gs_chat_logs"),
            'session' => (int) $wpdb->get_var("SELECT COALESCE(MAX(session_id),0) FROM {$p}woocommerce_sessions"),
        ];
        break;
    case 'order':
        $o   = wc_get_order((int) $arg);
        $out = $o ? ['status' => $o->get_status(), 'paid' => $o->is_paid(), 'method' => $o->get_payment_method()] : null;
        break;
    case 'last-order':
        $o   = wc_get_orders(['billing_email' => E2E_EMAIL, 'limit' => 1, 'orderby' => 'id', 'order' => 'DESC', 'status' => array_keys(wc_get_order_statuses())])[0] ?? null;
        $out = $o ? ['id' => $o->get_id(), 'status' => $o->get_status(), 'paid' => $o->is_paid(), 'method' => $o->get_payment_method(), 'txn' => $o->get_transaction_id(), 'order_total' => (int) $o->get_total()] : null;
        break;
    case 'appt':
        $out = $wpdb->get_row($wpdb->prepare("SELECT id, status, seat_no, appt_type, appt_date, slot_start FROM {$p}gs_appointments WHERE booking_code = %s", $arg), ARRAY_A);
        break;
    case 'chat-since':
        $out = $wpdb->get_results($wpdb->prepare("SELECT intent, response_type, product_ids FROM {$p}gs_chat_logs WHERE id > %d", (int) $arg), ARRAY_A);
        break;
    case 'cleanup':
        $orders = wc_get_orders(['billing_email' => E2E_EMAIL, 'limit' => -1, 'status' => array_keys(wc_get_order_statuses())]);
        foreach ($orders as $o) {
            wc_increase_stock_levels($o); // chỉ cộng lại dòng đã trừ kho (_reduced_stock)
            $o->delete(true);
        }
        $ids = $wpdb->get_col($wpdb->prepare("SELECT id FROM {$p}gs_appointments WHERE customer_phone = %s", E2E_PHONE));
        foreach ($ids as $id) {
            $wpdb->delete("{$p}gs_appointment_logs", ['appointment_id' => $id], ['%d']);
            $wpdb->delete("{$p}gs_appointments", ['id' => $id], ['%d']);
        }
        $chat = $wpdb->query($wpdb->prepare("DELETE FROM {$p}gs_chat_logs WHERE id > %d", (int) $arg));
        // Phiên giỏ hàng của khách E2E: mọi phiên tạo sau mốc reset (máy local, không có khách thật).
        $sess = $wpdb->query($wpdb->prepare("DELETE FROM {$p}woocommerce_sessions WHERE session_id > %d OR session_value LIKE %s", (int) ($argv[3] ?? PHP_INT_MAX), '%' . $wpdb->esc_like(E2E_EMAIL) . '%'));
        $wpdb->query("DELETE FROM {$wpdb->options} WHERE option_name LIKE '\\_transient%gs\\_rl\\_%'");
        // Mở màn "Thêm mới" trong wp-admin sinh bản nháp tự động rỗng; WP tự xoá sau 7 ngày, ở đây dọn luôn.
        $drafts = get_posts(['post_type' => 'any', 'post_status' => 'auto-draft', 'numberposts' => -1, 'fields' => 'ids']);
        foreach ($drafts as $d) wp_delete_post($d, true);
        $out = ['orders' => count($orders), 'appointments' => count($ids), 'chat' => (int) $chat, 'sessions' => (int) $sess, 'auto_drafts' => count($drafts)];
        break;
    default:
        fwrite(STDERR, "lệnh không hợp lệ\n");
        exit(1);
}
echo wp_json_encode($out);
