<?php

namespace GreenSink\Booking\Services;

defined('ABSPATH') || exit;

/**
 * PC-05 / QĐ-DL: ô đồng ý xử lý dữ liệu cá nhân bắt buộc trên Checkout và form Đặt lịch,
 * kèm link tới trang Chính sách bảo vệ dữ liệu cá nhân; lưu thời điểm đồng ý.
 */
final class ConsentService
{
    public const FIELD    = 'gs_consent';
    public const META     = '_gs_consent_at';
    public const POLICY   = 'chinh-sach-bao-ve-du-lieu-ca-nhan';

    public static function init(): void
    {
        add_action('woocommerce_review_order_before_submit', [self::class, 'checkbox']);
        // Ô đồng ý DLCN riêng đã dẫn tới chính sách → bỏ đoạn "Your personal data will be used…" (chưa có bản dịch) của Woo.
        remove_action('woocommerce_checkout_terms_and_conditions', 'wc_checkout_privacy_policy_text', 20);
        add_action('woocommerce_checkout_process', [self::class, 'validate']);
        add_action('woocommerce_checkout_create_order', [self::class, 'save']);
        add_action('woocommerce_admin_order_data_after_billing_address', [self::class, 'adminNote']);
    }

    public static function label(): string
    {
        return sprintf(
            'Tôi đồng ý để GreenSink xử lý dữ liệu cá nhân theo <a href="%s" target="_blank" rel="noopener">Chính sách bảo vệ dữ liệu cá nhân</a>.',
            esc_url(Settings::policyUrl(self::POLICY))
        );
    }

    public static function checkbox(): void
    {
        // phpcs:ignore WordPress.Security.NonceVerification -- chỉ đọc lại trạng thái tick khi Woo render lại form
        $checked = !empty($_POST[self::FIELD]);
        printf(
            '<p class="form-row validate-required gs-consent" id="gs_consent_field"><label class="woocommerce-form__label woocommerce-form__label-for-checkbox checkbox"><input type="checkbox" class="woocommerce-form__input woocommerce-form__input-checkbox input-checkbox" name="%1$s" id="%1$s" value="1" %2$s> <span>%3$s&nbsp;<abbr class="required" title="bắt buộc">*</abbr></span></label></p>',
            esc_attr(self::FIELD),
            checked($checked, true, false),
            wp_kses(self::label(), ['a' => ['href' => [], 'target' => [], 'rel' => []]])
        );
    }

    public static function validate(): void
    {
        // Woo đã kiểm nonce checkout trước hook này.
        if (empty($_POST[self::FIELD])) { // phpcs:ignore WordPress.Security.NonceVerification
            wc_add_notice('Vui lòng đánh dấu ô đồng ý xử lý dữ liệu cá nhân để đặt hàng.', 'error');
        }
    }

    public static function save(\WC_Order $order): void
    {
        $order->update_meta_data(self::META, current_time('mysql'));
    }

    public static function adminNote(\WC_Order $order): void
    {
        $at = $order->get_meta(self::META);
        if ($at) {
            printf('<p><strong>Đồng ý xử lý DLCN:</strong> %s</p>', esc_html(mysql2date('d/m/Y H:i', $at)));
        }
    }

    /** Dùng cho REST đặt lịch: giá trị tick từ client. */
    public static function given(mixed $value): bool
    {
        return in_array($value, [true, 1, '1', 'true', 'on', 'yes'], true);
    }
}
