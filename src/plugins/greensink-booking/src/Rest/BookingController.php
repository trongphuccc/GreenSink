<?php

namespace GreenSink\Booking\Rest;

use GreenSink\Booking\Services\AppointmentService;
use GreenSink\Booking\Services\LookupService;
use GreenSink\Booking\Services\RateLimiter;
use GreenSink\Booking\Services\SlotService;

defined('ABSPATH') || exit;

/** E-06 Lưới khung giờ & đặt lịch · E-07 Tra cứu. */
final class BookingController
{
    public static function slots(\WP_REST_Request $req): \WP_REST_Response
    {
        $date = (string) ($req['date'] ?: SlotService::now()->format('Y-m-d'));
        $res  = new \WP_REST_Response(SlotService::grid((string) $req['type'], $date));
        $res->header('Cache-Control', 'no-store');
        return $res;
    }

    /** Trạng thái 31 ngày tới (khóa CN/quá khứ/hết chỗ) cho dải lịch. */
    public static function calendar(\WP_REST_Request $req): \WP_REST_Response
    {
        $type = (string) $req['type'];
        $now  = SlotService::now();
        $days = [];
        for ($i = 0; $i <= SlotService::MAX_DAYS; $i++) {
            $d    = $now->modify("+$i days")->format('Y-m-d');
            $g    = SlotService::grid($type, $d, $now);
            $left = array_sum(array_column($g['slots'], 'left'));
            $days[] = ['date' => $d, 'lock' => $g['lock'] ?? ($left === 0 ? 'full_day' : null), 'reason' => $g['reason'] ?? ($left === 0 ? 'Đã kín lịch hoặc hết khung giờ trong ngày.' : null), 'left' => $left];
        }
        $res = new \WP_REST_Response(['type' => $type, 'today' => $now->format('Y-m-d'), 'days' => $days, 'districts' => AppointmentService::DISTRICTS]);
        $res->header('Cache-Control', 'no-store');
        return $res;
    }

    public static function create(\WP_REST_Request $req): \WP_REST_Response|\WP_Error
    {
        $in = (array) $req->get_json_params();
        if (!empty($in['website'])) { // honeypot: bot điền ô ẩn → giả vờ thành công, không ghi gì
            return new \WP_REST_Response(['ok' => true, 'code' => null]);
        }
        if (!RateLimiter::hit('booking')) {
            return RestRouter::error('gs_rate', 'Bạn đã đặt quá nhiều lần trong 1 giờ. Vui lòng gọi hotline để được hỗ trợ.', 429);
        }
        $res = AppointmentService::create($in, 'web');
        if (!$res['ok']) {
            $status = isset($res['reason']) ? 409 : 422;
            return RestRouter::error('gs_invalid', reset($res['errors']) ?: 'Dữ liệu chưa hợp lệ.', $status, ['errors' => $res['errors'], 'reason' => $res['reason'] ?? null]);
        }
        return new \WP_REST_Response(['ok' => true, 'code' => $res['code'], 'lookup' => home_url('/tra-cuu/?code=' . rawurlencode($res['code']))], 201);
    }

    public static function lookup(\WP_REST_Request $req): \WP_REST_Response|\WP_Error
    {
        $in = (array) $req->get_json_params();
        if (!RateLimiter::hit('lookup')) {
            return RestRouter::error('gs_rate', 'Bạn đã tra cứu quá nhiều lần, vui lòng thử lại sau 10 phút.', 429);
        }
        $kind  = ($in['kind'] ?? '') === 'order' ? 'order' : 'appointment';
        $code  = sanitize_text_field((string) ($in['code'] ?? ''));
        $phone = sanitize_text_field((string) ($in['phone'] ?? ''));
        $r     = $kind === 'order' ? LookupService::order($code, $phone) : LookupService::appointment($code, $phone);
        if (!$r) {
            return RestRouter::error('gs_not_found', 'Không tìm thấy thông tin khớp mã và số điện thoại.', 404);
        }
        return new \WP_REST_Response($r);
    }
}
