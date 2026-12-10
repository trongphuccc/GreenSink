<?php

namespace GreenSink\Booking;

use GreenSink\Booking\Controllers\Admin\Menu;
use GreenSink\Booking\Controllers\Front\PaymentMockController;
use GreenSink\Booking\Database\Schema;
use GreenSink\Booking\Gateways\Icons;
use GreenSink\Booking\Gateways\MomoSandbox;
use GreenSink\Booking\Gateways\VnpaySandbox;
use GreenSink\Booking\Models\ChatLog;
use GreenSink\Booking\Rest\RestRouter;
use GreenSink\Booking\Services\ConsentService;
use GreenSink\Booking\Services\Roles;
use GreenSink\Booking\Services\VietnameseNormalizer;

defined('ABSPATH') || exit;

final class Plugin
{
    public static function activate(): void
    {
        Schema::install();
        Roles::install();
        if (!wp_next_scheduled(ChatLog::CRON)) {
            wp_schedule_event(time() + HOUR_IN_SECONDS, 'daily', ChatLog::CRON);
        }
    }

    public static function deactivate(): void
    {
        wp_clear_scheduled_hook(ChatLog::CRON);
    }

    public static function boot(): void
    {
        if (get_option('gs_db_version') !== Schema::VERSION) {
            Schema::install();
        }
        // _gs_norm: chuỗi không dấu để tìm kiếm/chatbot ("bon cau" khớp "Bồn cầu"); chạy sau khi Woo lưu xong terms.
        add_action('woocommerce_new_product', [self::class, 'syncNorm']);
        add_action('woocommerce_update_product', [self::class, 'syncNorm']);

        Roles::init();
        ConsentService::init();
        PaymentMockController::init();
        RestRouter::init();
        add_filter('woocommerce_payment_gateways', static fn (array $g) => [...$g, VnpaySandbox::class, MomoSandbox::class]);
        Icons::init();
        // Đợt 7 (BE-05): hàng vật lý → bỏ "Tệp tải xuống"; Checkout bỏ trường tùy chọn dư (giữ nguyên các trường bắt buộc/ID TC-15..20).
        add_filter('woocommerce_account_menu_items', static function (array $items): array {
            unset($items['downloads']);
            return $items;
        });
        add_filter('woocommerce_checkout_fields', static function (array $f): array {
            unset($f['billing']['billing_company'], $f['billing']['billing_postcode'], $f['shipping']['shipping_company'], $f['shipping']['shipping_postcode']);
            return $f;
        });
        add_action(ChatLog::CRON, [ChatLog::class, 'purgeOld']);
        // 0 CDN ngoài: avatar mặc định của WP tải từ secure.gravatar.com (thanh quản trị, bình luận) → tắt avatar.
        add_filter('pre_option_show_avatars', '__return_zero');
        // Plugin đã kích hoạt từ Đợt 1 nên activate() không chạy lại. Lên lịch ở `init`: wp_get_schedules() gọi
        // filter cron_schedules của Woo (nhãn có dịch) → chạy ở plugins_loaded sinh notice "translation too early".
        add_action('init', static function (): void {
            if (!wp_next_scheduled(ChatLog::CRON)) {
                wp_schedule_event(time() + HOUR_IN_SECONDS, 'daily', ChatLog::CRON);
            }
        });
        if (is_admin()) {
            Menu::init();
        }
    }

    public static function syncNorm(int $productId): void
    {
        $product = wc_get_product($productId);
        if (!$product) {
            return;
        }
        $parts = [$product->get_name(), $product->get_sku()];
        foreach (['product_cat', 'pa_thuong-hieu', 'pa_hoan-thien'] as $tax) {
            $names = wp_get_post_terms($productId, $tax, ['fields' => 'names']);
            if (!is_wp_error($names)) {
                array_push($parts, ...$names);
            }
        }
        update_post_meta($productId, '_gs_norm', VietnameseNormalizer::normalize(implode(' ', $parts)));
    }
}
