<?php
/**
 * Kích hoạt plugin + child theme và nạp dữ liệu mẫu. Chạy: C:\xampp\php\php.exe scripts\seed.php
 */
if (PHP_SAPI !== 'cli') { exit(1); }
$env = require __DIR__ . '/setup.env.php';
$_SERVER['HTTP_HOST']   = 'localhost';
$_SERVER['REQUEST_URI'] = '/greensink/';
require $env['wp_path'] . '/wp-load.php';
require_once ABSPATH . 'wp-admin/includes/plugin.php';
wp_set_current_user(1);

if (!is_plugin_active('greensink-booking/greensink-booking.php')) {
    $r = activate_plugin('greensink-booking/greensink-booking.php');
    if (is_wp_error($r)) { fwrite(STDERR, $r->get_error_message() . "\n"); exit(1); }
}
if (get_stylesheet() !== 'greensink-child' && wp_get_theme('greensink-child')->exists()) {
    switch_theme('greensink-child');
}

// Nội dung mặc định của bản cài WordPress (vừa tạo) không dùng tới.
foreach ([['hello-world', 'post'], ['sample-page', 'page'], ['trang-mau', 'page']] as [$slug, $type]) {
    $p = get_page_by_path($slug, OBJECT, $type);
    if ($p) { wp_delete_post($p->ID, true); }
}

$r = \GreenSink\Booking\Database\Seeder::run();
if (in_array('--images', $argv, true)) {
    $r['images'] = \GreenSink\Booking\Database\Seeder::attachImages(dirname(__DIR__) . '/database/seed/images');
}
// Đợt 2: vai trò + tài khoản demo nhân viên bán hàng (mật khẩu trong setup.env.php).
\GreenSink\Booking\Services\Roles::install();
if (!empty($env['staff_user']) && !username_exists($env['staff_user'])) {
    $uid = wp_insert_user([
        'user_login' => $env['staff_user'], 'user_pass' => $env['staff_pass'], 'user_email' => $env['staff_email'],
        'display_name' => 'Nhân viên bán hàng (demo)', 'role' => \GreenSink\Booking\Services\Roles::ROLE,
    ]);
    $r['staff'] = is_wp_error($uid) ? $uid->get_error_message() : 'created';
} elseif (!empty($env['staff_user'])) {
    $u = get_user_by('login', $env['staff_user']);
    $u->set_role(\GreenSink\Booking\Services\Roles::ROLE);
    $r['staff'] = 'exists';
}
// Đợt 3C: trang Tài khoản có cột Đăng ký; đặt hàng không cần tài khoản (YC-06) vẫn giữ.
update_option('woocommerce_enable_myaccount_registration', 'yes');
update_option('woocommerce_enable_guest_checkout', 'yes');
update_option('woocommerce_registration_privacy_policy_text', 'Dữ liệu cá nhân của bạn chỉ dùng để quản lý tài khoản và xử lý đơn hàng theo [privacy_policy].');
flush_rewrite_rules(false);
echo json_encode($r), "\n";
