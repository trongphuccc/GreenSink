<?php
/**
 * Plugin Name:       GreenSink Booking
 * Description:       Lõi nghiệp vụ GreenSink: CSDL lịch hẹn/chatbot, dữ liệu mẫu WooCommerce (Đợt 1); đặt lịch, chatbot, thanh toán sandbox (Đợt 2).
 * Version:           0.2.0
 * Requires at least: 6.5
 * Requires PHP:      8.2
 * Requires Plugins:  woocommerce
 * Author:            Nhóm 9 – UEH ITPM
 * Text Domain:       greensink-booking
 */

defined('ABSPATH') || exit;

const GS_BOOKING_VERSION = '0.2.0';
const GS_BOOKING_FILE    = __FILE__;

// PSR-4: GreenSink\Booking\X\Y  →  src/X/Y.php (không cần Composer khi chấm trên XAMPP).
spl_autoload_register(static function (string $class): void {
    $prefix = 'GreenSink\\Booking\\';
    if (!str_starts_with($class, $prefix)) {
        return;
    }
    $file = __DIR__ . '/src/' . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
    if (is_file($file)) {
        require $file;
    }
});

add_action('before_woocommerce_init', static function (): void {
    if (class_exists(\Automattic\WooCommerce\Utilities\FeaturesUtil::class)) {
        \Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility('custom_order_tables', GS_BOOKING_FILE, true);
    }
});

// Woo đọc filter này khi nạp lõi admin (trước plugins_loaded của plugin này) → đăng ký ngay khi file được nạp.
add_filter('woocommerce_admin_disabled', [\GreenSink\Booking\Services\Roles::class, 'disableWcAdminForStaff']);

register_activation_hook(__FILE__, [\GreenSink\Booking\Plugin::class, 'activate']);
register_deactivation_hook(__FILE__, [\GreenSink\Booking\Plugin::class, 'deactivate']);
add_action('plugins_loaded', [\GreenSink\Booking\Plugin::class, 'boot']);
