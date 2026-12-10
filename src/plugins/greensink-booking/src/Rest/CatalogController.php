<?php

namespace GreenSink\Booking\Rest;

use GreenSink\Booking\Services\CatalogService;

defined('ABSPATH') || exit;

/** E-01 Live Search · E-03 AJAX Filter · E-04 So sánh · E-05 Dự toán. */
final class CatalogController
{
    public static function search(\WP_REST_Request $req): \WP_REST_Response
    {
        $q = mb_substr(sanitize_text_field((string) $req['q']), 0, 80);
        return new \WP_REST_Response(['q' => $q, 'items' => CatalogService::search($q)]);
    }

    public static function filter(\WP_REST_Request $req): \WP_REST_Response
    {
        $res = CatalogService::filter($req->get_query_params());
        if ($req['facets']) {
            $res['facets'] = CatalogService::facets();
        }
        return new \WP_REST_Response($res);
    }

    public static function compare(\WP_REST_Request $req): \WP_REST_Response
    {
        return new \WP_REST_Response(['items' => CatalogService::compare(explode(',', (string) $req['ids']))]);
    }

    public static function estimate(\WP_REST_Request $req): \WP_REST_Response|\WP_Error
    {
        $items = $req->get_json_params()['items'] ?? null;
        if (!is_array($items) || !$items) {
            return RestRouter::error('gs_empty', 'Chọn ít nhất 1 sản phẩm.');
        }
        return new \WP_REST_Response(CatalogService::estimate($items));
    }
}
