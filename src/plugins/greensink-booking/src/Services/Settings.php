<?php

namespace GreenSink\Booking\Services;

defined('ABSPATH') || exit;

/**
 * Cấu hình vận hành (YC-18) lưu trong 1 option `gs_settings`, sửa ở GreenSink › Cấu hình.
 * GIẢ ĐỊNH: địa chỉ/hotline showroom là dữ liệu demo cho tới khi doanh nghiệp cung cấp.
 */
final class Settings
{
    public const OPTION = 'gs_settings';

    public const DEFAULTS = [
        'showroom_address' => 'Showroom GreenSink, TP. Hồ Chí Minh',
        'showroom_hours'   => 'Thứ Hai đến Thứ Bảy, 08:00 đến 17:00',
        'hotline'          => '1900 0000',
        'zalo'             => '0900 000 000 (demo)',
        'faq_payment'      => 'GreenSink nhận 4 cách thanh toán: chuyển khoản ngân hàng (đơn chờ đối soát), thanh toán khi nhận hàng (COD), cổng VNPAY và ví MoMo (bản demo dùng cổng mô phỏng cục bộ).',
        'faq_shipping'     => 'Giao nội thành TP. Hồ Chí Minh trong 1 đến 3 ngày làm việc, kỹ thuật viên lắp đặt tại công trình. Ngoại thành giao theo thỏa thuận.',
        'faq_return'       => 'Đổi trả trong 7 ngày khi sản phẩm lỗi do nhà sản xuất hoặc giao sai mẫu, còn nguyên tem và phụ kiện.',
        'faq_warranty'     => 'Sản phẩm bảo hành theo điều kiện của từng hãng. GreenSink tiếp nhận và điều kỹ thuật viên kiểm tra tận nơi.',
        'faq_privacy'      => 'Họ tên, số điện thoại, email và địa chỉ chỉ dùng để xử lý đơn hàng, lịch hẹn và chăm sóc khách hàng. Bạn có thể yêu cầu xem, sửa hoặc xóa dữ liệu qua hotline.',
    ];

    /** @return array<string,string> */
    public static function all(): array
    {
        $saved = get_option(self::OPTION, []);
        return array_merge(self::DEFAULTS, is_array($saved) ? array_intersect_key($saved, self::DEFAULTS) : []);
    }

    public static function get(string $key): string
    {
        return (string) (self::all()[$key] ?? '');
    }

    /** Làm sạch dữ liệu từ form Settings API. */
    public static function sanitize($input): array
    {
        $out = [];
        foreach (self::DEFAULTS as $key => $default) {
            $raw       = is_array($input) && isset($input[$key]) ? (string) $input[$key] : $default;
            $out[$key] = str_starts_with($key, 'faq_') ? mb_substr(sanitize_textarea_field($raw), 0, 1000) : mb_substr(sanitize_text_field($raw), 0, 200);
        }
        return $out;
    }

    /** 6 trang chính sách (slug ⇒ nhãn) – dùng cho chatbot và form đồng ý. */
    public const POLICIES = [
        'chinh-sach-mua-hang'               => 'Mua hàng',
        'chinh-sach-thanh-toan'             => 'Thanh toán',
        'chinh-sach-giao-hang'              => 'Giao hàng và lắp đặt',
        'chinh-sach-doi-tra'                => 'Đổi trả',
        'chinh-sach-bao-hanh'               => 'Bảo hành',
        'chinh-sach-bao-ve-du-lieu-ca-nhan' => 'Bảo vệ dữ liệu cá nhân',
    ];

    public static function policyUrl(string $slug): string
    {
        $page = get_page_by_path($slug);
        return $page ? (string) get_permalink($page) : home_url('/' . $slug . '/');
    }
}
