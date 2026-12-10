<?php

namespace GreenSink\Theme;

defined('ABSPATH') || exit;

final class Setup
{
    public const POLICIES = [
        'chinh-sach-mua-hang'               => 'Mua hàng',
        'chinh-sach-thanh-toan'             => 'Thanh toán',
        'chinh-sach-giao-hang'              => 'Giao hàng và lắp đặt',
        'chinh-sach-doi-tra'                => 'Đổi trả',
        'chinh-sach-bao-hanh'               => 'Bảo hành',
        'chinh-sach-bao-ve-du-lieu-ca-nhan' => 'Bảo vệ dữ liệu cá nhân',
    ];

    /** GIẢ ĐỊNH: thông tin showroom demo (chưa có địa chỉ thật trong hồ sơ dự án). */
    public const SHOWROOM = [
        'address' => 'Showroom GreenSink, TP. Hồ Chí Minh',
        'hours'   => 'Thứ Hai đến Thứ Bảy, 08:00 đến 17:00',
        'hotline' => '1900 0000',
        'tel'     => '19000000',
    ];

    public const SLOTS = ['08:00', '09:00', '10:00', '11:00', '13:00', '14:00', '15:00', '16:00'];

    private const SLOT_SVC = \GreenSink\Booking\Services\SlotService::class;

    /** Thông tin showroom: ưu tiên Cài đặt plugin (admin sửa được), dự phòng hằng số demo. */
    public static function showroom(): array
    {
        $s = class_exists(\GreenSink\Booking\Services\Settings::class)
            ? ['address' => \GreenSink\Booking\Services\Settings::get('showroom_address'), 'hours' => \GreenSink\Booking\Services\Settings::get('showroom_hours'), 'hotline' => \GreenSink\Booking\Services\Settings::get('hotline')]
            : self::SHOWROOM;
        $s           = array_map(static fn ($v) => (string) $v, $s) + self::SHOWROOM;
        $s['tel']    = preg_replace('/\D/', '', $s['hotline']) ?: self::SHOWROOM['tel'];
        $s['status'] = self::openStatus();
        return $s;
    }

    /** Trạng thái mở cửa theo luật khung giờ của plugin (T2–T7, 08:00–17:00, nghỉ CN). */
    public static function openStatus(): array
    {
        $now  = current_datetime();
        $dow  = (int) $now->format('N');
        $hm   = $now->format('H:i');
        $open = $dow !== 7 && $hm >= '08:00' && $hm < '17:00';
        if ($open) {
            return ['open' => true, 'label' => 'Đang mở cửa · đóng lúc 17:00'];
        }
        $next = ($dow !== 7 && $hm < '08:00') ? $now : $now->modify('+1 day');
        if ((int) $next->format('N') === 7) {
            $next = $next->modify('+1 day');
        }
        $day = $next->format('Y-m-d') === $now->format('Y-m-d') ? 'hôm nay' : ($next->format('Y-m-d') === $now->modify('+1 day')->format('Y-m-d') ? 'ngày mai' : 'Thứ Hai');
        return ['open' => false, 'label' => "Đang đóng cửa · mở lại 08:00 $day"];
    }

    /** Ngày gần nhất còn chỗ tư vấn tại showroom (chỉ đọc SlotService của plugin), null nếu plugin tắt. */
    public static function nextShowroomDay(): ?array
    {
        if (!class_exists(self::SLOT_SVC)) {
            return null;
        }
        $now = (self::SLOT_SVC)::now();
        for ($i = 0; $i < 7; $i++) {
            $g = (self::SLOT_SVC)::grid('showroom', $now->modify("+$i days")->format('Y-m-d'), $now);
            if (!$g['lock'] && array_sum(array_column($g['slots'], 'left')) > 0) {
                return $g + ['offset' => $i];
            }
        }
        return null;
    }

    public static function init(): void
    {
        add_action('after_setup_theme', [self::class, 'theme']);
        add_action('init', [self::class, 'trim']);
        // Bố cục toàn chiều rộng: bỏ sidebar widget mặc định của Storefront.
        // Đợt 6.1: trang mua sắm/tác vụ (cửa hàng, danh mục, giỏ, thanh toán, tài khoản, đặt lịch, tra cứu, dự toán) nền xám xanh
        // siêu nhẹ #F2F5F4 (lớp gs-warm) để khối trắng nổi rõ; trang chủ + chi tiết SP giữ nền trắng.
        add_filter('body_class', static function (array $c): array {
            $c[] = 'storefront-full-width-content';
            $shop = function_exists('is_woocommerce') && (is_shop() || is_product_taxonomy() || is_cart() || is_checkout() || is_account_page());
            if ($shop || is_page(['dat-lich', 'tra-cuu', 'du-toan'])) {
                $c[] = 'gs-warm';
            }
            return array_values(array_unique($c));
        });
    }

    public static function theme(): void
    {
        add_theme_support('title-tag');
        add_theme_support('html5', ['search-form', 'gallery', 'caption', 'style', 'script']);
        // Storefront: bỏ thanh handheld cuối trang mobile (đã có header riêng).
        remove_action('storefront_footer', 'storefront_handheld_footer_bar', 999);
        remove_action('storefront_sidebar', 'storefront_get_sidebar', 10);
        remove_action('woocommerce_after_single_product_summary', 'storefront_single_product_pagination', 30);
    }

    public static function trim(): void
    {
        // Hiệu năng: bỏ emoji script/style (không dùng emoji làm icon), oEmbed discovery.
        remove_action('wp_head', 'print_emoji_detection_script', 7);
        remove_action('wp_print_styles', 'print_emoji_styles');
        remove_action('wp_head', 'wp_oembed_add_discovery_links');
        remove_action('wp_head', 'wp_generator');
    }
}
