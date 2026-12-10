<?php

namespace GreenSink\Booking\Services;

use GreenSink\Booking\Models\Appointment;
use GreenSink\Booking\Models\ChatLog;

defined('ABSPATH') || exit;

/** Số liệu E-09 lấy trực tiếp từ DB (không cache). */
final class DashboardService
{
    public static function kpis(): array
    {
        global $wpdb;
        $today = SlotService::now()->format('Y-m-d');
        $todayCount = (int) $wpdb->get_var($wpdb->prepare(
            'SELECT COUNT(*) FROM ' . Appointment::table() . ' WHERE appt_date = %s AND status IN (%s, %s, %s)', $today, 'pending', 'confirmed', 'completed'
        ));
        $pending = Appointment::count(['status' => 'pending']);
        $bacs    = wc_get_orders(['status' => 'on-hold', 'payment_method' => 'bacs', 'limit' => 20, 'orderby' => 'date', 'order' => 'ASC']);
        $low     = $wpdb->get_results($wpdb->prepare(
            "SELECT l.product_id, l.stock_quantity FROM {$wpdb->prefix}wc_product_meta_lookup l INNER JOIN {$wpdb->posts} p ON p.ID = l.product_id
             WHERE p.post_status = %s AND p.post_type IN (%s, %s) AND l.stock_quantity IS NOT NULL AND l.stock_quantity <= %d ORDER BY l.stock_quantity ASC LIMIT 30",
            'publish', 'product', 'product_variation', 3
        ), ARRAY_A);
        $lowItems = [];
        foreach ($low as $r) {
            $p = wc_get_product((int) $r['product_id']);
            if (!$p || $p->is_type('variable')) {
                continue;
            }
            $editId     = $p->get_parent_id() ?: $p->get_id();
            $lowItems[] = ['name' => $p->get_name(), 'sku' => $p->get_sku(), 'qty' => (int) $r['stock_quantity'], 'edit' => get_edit_post_link($editId, 'raw')];
        }
        $out = [
            'today'       => $todayCount,
            'pending'     => $pending,
            'bacs'        => count($bacs),
            'bacsOrders'  => array_map(static fn (\WC_Order $o) => ['id' => $o->get_id(), 'number' => $o->get_order_number(), 'total' => (float) $o->get_total(), 'date' => $o->get_date_created()?->date_i18n('d/m/Y H:i'), 'edit' => $o->get_edit_order_url()], $bacs),
            'lowStock'    => count($lowItems),
            'lowItems'    => $lowItems,
            'upcoming'    => Appointment::search(['date_from' => $today, 'status' => 'pending'], 8),
        ];
        if (current_user_can('gs_view_chat_logs')) {
            $out['fallback']      = ChatLog::countFallback(7);
            $out['fallbackItems'] = ChatLog::recent(8, 'fallback');
        }
        return $out;
    }
}
