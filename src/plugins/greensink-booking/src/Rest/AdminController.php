<?php

namespace GreenSink\Booking\Rest;

use GreenSink\Booking\Models\Appointment;
use GreenSink\Booking\Services\AppointmentService;
use GreenSink\Booking\Services\DashboardService;

defined('ABSPATH') || exit;

/** Route quản trị (X-WP-Nonce + capability riêng). Màn hình wp-admin dùng form PHP; các route này phục vụ tích hợp/kiểm thử. */
final class AdminController
{
    public static function dashboard(): \WP_REST_Response
    {
        return new \WP_REST_Response(DashboardService::kpis());
    }

    public static function list(\WP_REST_Request $req): \WP_REST_Response
    {
        $f = array_map('sanitize_text_field', array_intersect_key($req->get_query_params(), array_flip(['date_from', 'date_to', 'type', 'status', 'q'])));
        return new \WP_REST_Response(['items' => Appointment::search($f, 100), 'total' => Appointment::count($f)]);
    }

    public static function update(\WP_REST_Request $req): \WP_REST_Response|\WP_Error
    {
        $id = (int) $req['id'];
        $in = (array) $req->get_json_params();
        if (!empty($in['assign'])) {
            $r = AppointmentService::assign($id, absint($in['assign']), get_current_user_id());
            if ($r !== true) {
                return RestRouter::error('gs_invalid', (string) $r);
            }
        }
        if (!empty($in['status'])) {
            $r = AppointmentService::changeStatus($id, sanitize_key($in['status']), (string) ($in['reason'] ?? ''), get_current_user_id());
            if ($r !== true) {
                return RestRouter::error('gs_invalid', (string) $r);
            }
        }
        return new \WP_REST_Response(Appointment::find($id));
    }
}
