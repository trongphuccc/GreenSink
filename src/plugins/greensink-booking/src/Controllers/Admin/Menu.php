<?php

namespace GreenSink\Booking\Controllers\Admin;

defined('ABSPATH') || exit;

/** Menu "GreenSink" trong wp-admin – mỗi trang kiểm đúng capability riêng. */
final class Menu
{
    public static function init(): void
    {
        add_action('admin_menu', [self::class, 'register']);
        add_action('admin_init', [SettingsController::class, 'register']);
        add_action('admin_post_gs_appt_action', [AppointmentsController::class, 'handle']);
        add_action('admin_post_gs_appt_export', [AppointmentsController::class, 'export']);
        add_action('admin_enqueue_scripts', [self::class, 'styles']);
    }

    public static function register(): void
    {
        add_menu_page('GreenSink', 'GreenSink', 'gs_view_dashboard', 'greensink', [DashboardController::class, 'render'], 'dashicons-calendar-alt', 3);
        add_submenu_page('greensink', 'Tổng quan vận hành', 'Tổng quan', 'gs_view_dashboard', 'greensink', [DashboardController::class, 'render']);
        add_submenu_page('greensink', 'Lịch hẹn', 'Lịch hẹn', 'gs_manage_appointments', 'gs-appointments', [AppointmentsController::class, 'render']);
        add_submenu_page('greensink', 'Nhật ký Chatbot', 'Nhật ký Chatbot', 'gs_view_chat_logs', 'gs-chat-logs', [ChatLogsController::class, 'render']);
        add_submenu_page('greensink', 'Cấu hình GreenSink', 'Cấu hình', 'gs_manage_settings', 'gs-settings', [SettingsController::class, 'render']);
    }

    /** Vài dòng CSS cho thẻ KPI + nhãn trạng thái; còn lại dùng UI chuẩn WP. */
    public static function styles(string $hook): void
    {
        if (!str_contains($hook, 'greensink') && !str_contains($hook, 'gs-')) {
            return;
        }
        wp_register_style('gs-admin', false, [], GS_BOOKING_VERSION);
        wp_enqueue_style('gs-admin');
        wp_add_inline_style('gs-admin', '
.gs-kpis{display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:12px;margin:16px 0 24px}
.gs-kpi{background:#fff;border:1px solid #c3c4c7;padding:16px 18px;text-decoration:none;color:#1d2327;display:block}
.gs-kpi:hover,.gs-kpi:focus{border-color:#1F4E46;color:#1d2327}
.gs-kpi__n{font-size:32px;font-weight:600;line-height:1.1;font-variant-numeric:tabular-nums;display:block;margin-top:6px}
.gs-kpi--warn .gs-kpi__n{color:#8A5A00}.gs-kpi--ok .gs-kpi__n{color:#1F4E46}
.gs-status{display:inline-block;padding:2px 8px;border-radius:999px;font-size:12px;background:#f0f0f1}
.gs-status--pending{background:#fcf0d8;color:#6b4500}.gs-status--confirmed{background:#e3efec;color:#1F4E46}
.gs-status--completed{background:#d8eadf;color:#14532d}.gs-status--cancelled{background:#f6e0dc;color:#A23B2A}.gs-status--no_show{background:#ececec;color:#50575e}
.gs-two{display:grid;grid-template-columns:repeat(auto-fit,minmax(380px,1fr));gap:16px}
.gs-panel{background:#fff;border:1px solid #c3c4c7;padding:4px 16px 16px}
.gs-filters{display:flex;flex-wrap:wrap;gap:8px;align-items:flex-end;margin:12px 0}
.gs-filters label{display:flex;flex-direction:column;font-size:12px;gap:2px}
.gs-bar{display:inline-block;height:8px;background:#1F4E46;vertical-align:middle;margin-right:6px}
');
    }
}
