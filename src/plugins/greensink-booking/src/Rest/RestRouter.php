<?php

namespace GreenSink\Booking\Rest;

defined('ABSPATH') || exit;

/**
 * Namespace greensink/v1 (01 §3.3). Route công khai có ghi dữ liệu yêu cầu header X-GS-Nonce (gs_public) + honeypot + rate limit.
 * Route admin kiểm tra đúng capability riêng → 403 chỉ khi thật sự sai quyền.
 */
final class RestRouter
{
    public const NS = 'greensink/v1';

    public static function init(): void
    {
        add_action('rest_api_init', [self::class, 'routes']);
    }

    public static function routes(): void
    {
        $public = '__return_true';
        $r      = static fn (string $path, string $methods, callable $cb, callable $perm, array $args = []) =>
            register_rest_route(self::NS, $path, ['methods' => $methods, 'callback' => $cb, 'permission_callback' => $perm, 'args' => $args]);

        $r('/search', 'GET', [CatalogController::class, 'search'], $public, ['q' => ['type' => 'string', 'required' => true]]);
        $r('/products/filter', 'GET', [CatalogController::class, 'filter'], $public);
        $r('/compare', 'GET', [CatalogController::class, 'compare'], $public, ['ids' => ['type' => 'string', 'required' => true]]);
        $r('/estimate', 'POST', [CatalogController::class, 'estimate'], $public);
        $r('/slots', 'GET', [BookingController::class, 'slots'], $public, [
            'type' => ['type' => 'string', 'enum' => ['showroom', 'home_survey'], 'required' => true],
            'date' => ['type' => 'string', 'pattern' => '^\d{4}-\d{2}-\d{2}$'],
        ]);
        $r('/calendar', 'GET', [BookingController::class, 'calendar'], $public, ['type' => ['type' => 'string', 'enum' => ['showroom', 'home_survey'], 'required' => true]]);
        $r('/appointments', 'POST', [BookingController::class, 'create'], [self::class, 'publicNonce']);
        $r('/lookup', 'POST', [BookingController::class, 'lookup'], [self::class, 'publicNonce']);
        $r('/chat', 'POST', [ChatController::class, 'chat'], [self::class, 'publicNonce']);
        $r('/admin/dashboard', 'GET', [AdminController::class, 'dashboard'], static fn () => current_user_can('gs_view_dashboard'));
        $r('/admin/appointments', 'GET', [AdminController::class, 'list'], static fn () => current_user_can('gs_manage_appointments'));
        $r('/admin/appointments/(?P<id>\d+)', 'PATCH', [AdminController::class, 'update'], static fn () => current_user_can('gs_manage_appointments'));
    }

    /** X-GS-Nonce = wp_create_nonce('gs_public') in sẵn trong GS_BOOT. */
    public static function publicNonce(\WP_REST_Request $req): bool|\WP_Error
    {
        $nonce = (string) $req->get_header('x_gs_nonce');
        if (!$nonce || !wp_verify_nonce($nonce, 'gs_public')) {
            return new \WP_Error('gs_bad_nonce', 'Phiên làm việc đã hết hạn, vui lòng tải lại trang.', ['status' => 403]);
        }
        return true;
    }

    public static function error(string $code, string $message, int $status = 400, array $extra = []): \WP_Error
    {
        return new \WP_Error($code, $message, ['status' => $status] + $extra);
    }
}
