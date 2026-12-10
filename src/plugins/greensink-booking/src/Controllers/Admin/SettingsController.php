<?php

namespace GreenSink\Booking\Controllers\Admin;

use GreenSink\Booking\Services\Settings;

defined('ABSPATH') || exit;

/** GreenSink › Cấu hình (YC-18) qua Settings API: options.php tự kiểm nonce + capability. */
final class SettingsController
{
    private const GROUP = 'gs_settings_group';

    private const FIELDS = [
        'showroom' => ['Showroom và liên hệ', [
            'showroom_address' => 'Địa chỉ showroom',
            'showroom_hours'   => 'Giờ mở cửa',
            'hotline'          => 'Hotline',
            'zalo'             => 'Zalo',
        ]],
        'faq' => ['Nội dung trả lời của chatbot', [
            'faq_payment'  => 'Thanh toán',
            'faq_shipping' => 'Giao hàng và lắp đặt',
            'faq_return'   => 'Đổi trả',
            'faq_warranty' => 'Bảo hành',
            'faq_privacy'  => 'Bảo vệ dữ liệu cá nhân',
        ]],
    ];

    public static function register(): void
    {
        register_setting(self::GROUP, Settings::OPTION, ['type' => 'array', 'sanitize_callback' => [Settings::class, 'sanitize'], 'default' => Settings::DEFAULTS]);
        // options.php mặc định đòi manage_options; mở đúng cho capability riêng của trang này.
        add_filter('option_page_capability_' . self::GROUP, static fn () => 'gs_manage_settings');
        $values = Settings::all();
        foreach (self::FIELDS as $section => [$title, $fields]) {
            add_settings_section('gs_' . $section, $title, '__return_false', 'gs-settings');
            foreach ($fields as $key => $label) {
                add_settings_field($key, $label, static function () use ($key, $values): void {
                    $name = Settings::OPTION . '[' . $key . ']';
                    if (str_starts_with($key, 'faq_')) {
                        printf('<textarea id="%1$s" name="%2$s" rows="3" class="large-text" maxlength="1000">%3$s</textarea>', esc_attr($key), esc_attr($name), esc_textarea($values[$key]));
                    } else {
                        printf('<input id="%1$s" name="%2$s" type="text" class="regular-text" maxlength="200" value="%3$s">', esc_attr($key), esc_attr($name), esc_attr($values[$key]));
                    }
                }, 'gs-settings', 'gs_' . $section, ['label_for' => $key]);
            }
        }
    }

    public static function render(): void
    {
        if (!current_user_can('gs_manage_settings')) {
            wp_die('Bạn không có quyền xem trang này.', 403);
        }
        echo '<div class="wrap"><h1>Cấu hình GreenSink</h1>';
        settings_errors();
        echo '<p class="description">Chatbot và chân trang đọc trực tiếp các giá trị này. Đường dẫn 6 trang chính sách được gắn tự động.</p>';
        echo '<form method="post" action="options.php">';
        settings_fields(self::GROUP);
        do_settings_sections('gs-settings');
        submit_button('Lưu cấu hình');
        echo '</form></div>';
    }
}
