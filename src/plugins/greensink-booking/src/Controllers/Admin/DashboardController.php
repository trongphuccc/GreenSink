<?php

namespace GreenSink\Booking\Controllers\Admin;

use GreenSink\Booking\Services\DashboardService;

defined('ABSPATH') || exit;

final class DashboardController
{
    public static function render(): void
    {
        if (!current_user_can('gs_view_dashboard')) {
            wp_die('Bạn không có quyền xem trang này.', 403);
        }
        $k = DashboardService::kpis();
        require dirname(__DIR__, 3) . '/Views/admin/dashboard.php';
    }
}
