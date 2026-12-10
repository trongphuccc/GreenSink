<?php

namespace GreenSink\Booking\Gateways;

defined('ABSPATH') || exit;

/**
 * Logo 4 phương thức thanh toán, gắn qua filter `woocommerce_gateway_icon`; 0 CDN ngoài.
 * - bacs, cod: SVG nội tuyến tự vẽ (0 request).
 * - gs_vnpay, gs_momo (Đợt 7): ảnh WebP cục bộ trong `assets/icons/` của plugin (PM cung cấp), dùng cho cổng SANDBOX mô phỏng
 *   của bản demo – tên phương thức vẫn ghi rõ "Sandbox (mô phỏng)". Style nội tuyến để không phụ thuộc CSS theme.
 */
final class Icons
{
    private const SVG = [
        'bacs' => '<svg class="gs-pay-ico" viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="#1F4E46" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" role="img" aria-label="Chuyển khoản ngân hàng"><path d="M3 21h18M5 21v-9m4 9v-9m6 9v-9m4 9v-9M2.5 9 12 3l9.5 6z"/></svg>',
        'cod'  => '<svg class="gs-pay-ico" viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="#0D100F" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" role="img" aria-label="Tiền mặt khi nhận hàng"><rect x="2" y="6" width="20" height="12" rx="2"/><circle cx="12" cy="12" r="2.5"/><path d="M6 12h.01M18 12h.01"/></svg>',
    ];

    private const STYLE = 'height:26px;width:auto;display:inline-block;vertical-align:middle;object-fit:contain;border-radius:4px';

    /** id cổng → [tệp, alt, rộng, cao (px hiển thị)]; ảnh gốc cao 64 px (≈ 2,5× cho màn hình retina). */
    private const IMG = [
        'gs_vnpay' => ['vnpay.webp', 'VNPAY', 26, 26],
        'gs_momo'  => ['momo.webp', 'MoMo', 26, 26],
    ];

    public static function init(): void
    {
        add_filter('woocommerce_gateway_icon', [self::class, 'icon'], 10, 2);
    }

    public static function icon(string $html, string $id): string
    {
        return self::SVG[$id] ?? (isset(self::IMG[$id]) ? self::img($id) : $html);
    }

    /** Thẻ <img> logo cổng; $height > 0 để phóng logo (vd trang mô phỏng cổng), mặc định theo kích thước trang Thanh toán. */
    public static function img(string $id, int $height = 0): string
    {
        if (!isset(self::IMG[$id])) {
            return '';
        }
        [$file, $alt, $w, $h] = self::IMG[$id];
        $style = self::STYLE;
        if ($height > 0) {
            [$w, $h, $style] = [$height, $height, "height:{$height}px;width:auto;display:inline-block;vertical-align:middle;object-fit:contain;border-radius:6px"];
        }
        return sprintf(
            '<img class="gs-pay-ico" src="%s" alt="%s" width="%d" height="%d" decoding="async" style="%s">',
            esc_url(plugins_url('assets/icons/' . $file, dirname(__DIR__, 2) . '/greensink-booking.php')),
            esc_attr($alt),
            $w,
            $h,
            esc_attr($style)
        );
    }
}
