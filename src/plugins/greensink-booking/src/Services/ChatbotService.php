<?php

namespace GreenSink\Booking\Services;

use GreenSink\Booking\Models\ChatLog;

defined('ABSPATH') || exit;

/** Chatbot cục bộ (WF-03): 0 API ngoài, trả lời bằng dữ liệu MySQL thật của WooCommerce / plugin. */
final class ChatbotService
{
    public const STARTERS = ['Bồn cầu dưới 5 triệu còn hàng', 'Giờ mở cửa showroom', 'Chính sách đổi trả', 'Đặt lịch khảo sát tại nhà'];

    private const POLICY_MAP = [
        'policy_payment'  => ['faq_payment', 'chinh-sach-thanh-toan'],
        'policy_shipping' => ['faq_shipping', 'chinh-sach-giao-hang'],
        'policy_return'   => ['faq_return', 'chinh-sach-doi-tra'],
        'policy_warranty' => ['faq_warranty', 'chinh-sach-bao-hanh'],
        'policy_privacy'  => ['faq_privacy', 'chinh-sach-bao-ve-du-lieu-ca-nhan'],
    ];

    /** Che SĐT/email trước khi lưu log. */
    public static function mask(string $text): string
    {
        $text = (string) preg_replace('/[A-Za-z0-9._%+\-]+@[A-Za-z0-9.\-]+\.[A-Za-z]{2,}/', '[email]', $text);
        return (string) preg_replace('/(?:\+?84|0)(?:[\s.]?\d){8,10}/', '[sđt]', $text);
    }

    public static function reply(string $message, string $session, ?int $userId = null): array
    {
        $message = mb_substr(trim(wp_strip_all_tags($message)), 0, 500);
        $c       = IntentClassifier::classify($message);
        $e       = $c['entities'];
        $out     = ['intent' => $c['intent'], 'confidence' => $c['confidence'], 'type' => 'faq', 'text' => '', 'products' => [], 'links' => [], 'actions' => [], 'chips' => []];

        switch ($c['intent']) {
            case 'greeting':
                $out['text']  = 'Chào bạn, mình là trợ lý GreenSink. Mình có thể tìm sản phẩm theo giá và tồn kho, giải đáp chính sách hoặc giúp bạn đặt lịch xem mẫu.';
                $out['chips'] = self::STARTERS;
                break;
            case 'product_search':
            case 'price':
            case 'stock':
                $out = array_merge($out, self::products($c['intent'], $e, $c['norm']));
                break;
            case 'policy_payment':
            case 'policy_shipping':
            case 'policy_return':
            case 'policy_warranty':
            case 'policy_privacy':
                [$key, $slug] = self::POLICY_MAP[$c['intent']];
                $out['text']  = Settings::get($key);
                $out['links'][] = ['label' => 'Chính sách ' . mb_strtolower(Settings::POLICIES[$slug]), 'url' => Settings::policyUrl($slug)];
                foreach (Settings::POLICIES as $s => $label) {
                    if ($s !== $slug) {
                        $out['links'][] = ['label' => $label, 'url' => Settings::policyUrl($s)];
                    }
                }
                break;
            case 'showroom_info':
                $out['text']    = sprintf('Showroom: %s. Giờ mở cửa: %s. Hotline: %s, Zalo: %s.', Settings::get('showroom_address'), Settings::get('showroom_hours'), Settings::get('hotline'), Settings::get('zalo'));
                $out['actions'] = [['label' => 'Đặt lịch xem mẫu', 'url' => home_url('/dat-lich/?type=showroom')]];
                break;
            case 'booking_help':
                $out['type']    = 'booking';
                $out['text']    = 'Bạn có thể đặt 2 loại lịch: tư vấn tại showroom (khung 60 phút) hoặc khảo sát tại nhà trong TP.HCM (khung 120 phút). Mỗi khung tối đa 2 khách, nghỉ Chủ nhật.';
                $out['actions'] = [
                    ['label' => 'Tư vấn tại showroom', 'url' => home_url('/dat-lich/?type=showroom')],
                    ['label' => 'Khảo sát tại nhà', 'url' => home_url('/dat-lich/?type=home_survey')],
                ];
                break;
            case 'booking_lookup':
            case 'order_lookup':
                $out = array_merge($out, self::lookup($c['intent'], $e));
                break;
            default:
                $out['type']  = 'fallback';
                $out['text']  = sprintf('Xin lỗi, mình chưa hiểu câu hỏi này. Bạn thử một câu bên dưới, hoặc gọi hotline %s / Zalo %s để nhân viên hỗ trợ.', Settings::get('hotline'), Settings::get('zalo'));
                $out['chips'] = array_slice(self::STARTERS, 0, 3);
        }

        $logEntities = $e;
        if (isset($logEntities['phone'])) {
            $logEntities['phone'] = true; // không lưu SĐT
        }
        ChatLog::insert([
            'session_id'    => $session,
            'user_id'       => $userId ?: 0,
            'message'       => mb_substr(self::mask($message), 0, 500),
            'message_norm'  => mb_substr(VietnameseNormalizer::normalize(self::mask($message)), 0, 500),
            'intent'        => $out['intent'],
            'confidence'    => $c['confidence'],
            'entities'      => $logEntities ? wp_json_encode($logEntities) : null,
            'product_ids'   => $out['products'] ? implode(',', array_column($out['products'], 'id')) : null,
            'response_type' => $out['type'],
            'ip_hash'       => RateLimiter::ipHash(),
        ]);
        return $out;
    }

    private static function products(string $intent, array $e, string $norm): array
    {
        $args = ['per_page' => 4, 'con-hang' => $intent === 'stock' || str_contains(' ' . $norm . ' ', ' con hang ')];
        if (!empty($e['category'])) { $args['product_cat'] = $e['category']; }
        if (!empty($e['brand'])) { $args['thuong-hieu'] = [$e['brand']]; }
        if (isset($e['min'])) { $args['min_price'] = $e['min']; }
        if (isset($e['max'])) { $args['max_price'] = $e['max']; }
        if ($intent === 'price' || isset($e['max'])) { $args['orderby'] = str_contains($norm, 'mac nhat') || str_contains($norm, 'cao cap') ? 'price-desc' : 'price'; }
        $res   = CatalogService::filter($args);
        $items = $res['items'];
        if (!empty($e['finish'])) {
            $match = array_values(array_filter($items, static fn ($p) => in_array($e['finish'], array_column($p['finishes'], 'slug'), true)));
            $items = $match ?: $items;
        }
        $what = !empty($e['category']) ? mb_strtolower(CatalogService::CATEGORIES[$e['category']]) : 'sản phẩm';
        $cond = [];
        if (!empty($e['brand'])) { $cond[] = 'hãng ' . \GreenSink\Booking\Database\Seeder::BRANDS[$e['brand']]; }
        if (isset($e['min'], $e['max'])) { $cond[] = 'từ ' . CatalogService::vnd($e['min']) . ' đến ' . CatalogService::vnd($e['max']); }
        elseif (isset($e['max'])) { $cond[] = 'dưới ' . CatalogService::vnd($e['max']); }
        elseif (isset($e['min'])) { $cond[] = 'trên ' . CatalogService::vnd($e['min']); }
        if ($args['con-hang']) { $cond[] = 'còn hàng'; }
        $desc = trim($what . ' ' . implode(', ', $cond));
        if (!$items) {
            return ['type' => 'products', 'text' => "Hiện chưa có $desc phù hợp. Bạn thử nới khoảng giá hoặc xem toàn bộ danh mục nhé.", 'actions' => [['label' => 'Xem cửa hàng', 'url' => wc_get_page_permalink('shop')]]];
        }
        $text = sprintf('Mình tìm được %d %s (tổng %d mẫu khớp). Giá và tồn kho lấy trực tiếp từ cửa hàng:', count($items), $desc, $res['total']);
        $more = add_query_arg(array_filter([
            'product_cat' => $args['product_cat'] ?? null, 'thuong-hieu' => isset($args['thuong-hieu']) ? implode(',', $args['thuong-hieu']) : null,
            'min_price' => $args['min_price'] ?? null, 'max_price' => $args['max_price'] ?? null, 'con-hang' => $args['con-hang'] ? 1 : null,
        ], static fn ($v) => $v !== null), wc_get_page_permalink('shop'));
        return ['type' => 'products', 'text' => $text, 'products' => $items, 'actions' => [['label' => 'Xem tất cả kết quả', 'url' => $more]]];
    }

    private static function lookup(string $intent, array $e): array
    {
        $isBooking = $intent === 'booking_lookup';
        $code      = $isBooking ? ($e['booking_code'] ?? null) : ($e['order_no'] ?? null);
        $phone     = $e['phone'] ?? null;
        if (!$code || !$phone) {
            $need = $isBooking ? 'mã lịch (dạng GS-LH-…)' : 'mã đơn hàng';
            return ['type' => 'lookup', 'text' => sprintf('Để bảo mật, vui lòng gửi đủ %s và số điện thoại đã dùng khi đặt, ví dụ: "%s 0901234567". Hoặc dùng trang Tra cứu.', $need, $isBooking ? 'GS-LH-261210-ABCD' : 'đơn 123'), 'actions' => [['label' => 'Mở trang Tra cứu', 'url' => home_url('/tra-cuu/')]]];
        }
        if (!RateLimiter::hit('lookup')) {
            return ['type' => 'lookup', 'text' => 'Bạn đã tra cứu quá nhiều lần, vui lòng thử lại sau 10 phút.'];
        }
        $r = $isBooking ? LookupService::appointment((string) $code, $phone) : LookupService::order((string) $code, $phone);
        if (!$r) {
            return ['type' => 'lookup', 'text' => 'Không tìm thấy thông tin khớp mã và số điện thoại. Bạn kiểm tra lại giúp mình nhé.'];
        }
        $text = $isBooking
            ? sprintf('Lịch %s: %s ngày %s lúc %s. Trạng thái: %s.', $r['code'], mb_strtolower($r['type']), $r['date'], $r['slot'], $r['label'])
            : sprintf('Đơn %s (%s): trạng thái %s, tổng %s, thanh toán %s.', $r['code'], $r['date'], $r['label'], $r['total'], $r['payment']);
        return ['type' => 'lookup', 'text' => $text, 'actions' => [['label' => 'Xem chi tiết tại Tra cứu', 'url' => home_url('/tra-cuu/')]]];
    }
}
