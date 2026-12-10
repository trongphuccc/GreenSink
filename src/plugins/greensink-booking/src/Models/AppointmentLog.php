<?php

namespace GreenSink\Booking\Models;

defined('ABSPATH') || exit;

/** Nhật ký thao tác lịch hẹn – chỉ ghi thêm (append-only), không sửa/xóa từ giao diện. */
final class AppointmentLog
{
    public static function table(): string
    {
        global $wpdb;
        return $wpdb->prefix . 'gs_appointment_logs';
    }

    public static function add(int $appointmentId, string $action, ?string $from = null, ?string $to = null, ?int $assignedTo = null, ?string $reason = null, ?int $actor = null): void
    {
        global $wpdb;
        $row = ['appointment_id' => $appointmentId, 'action' => $action, 'created_at' => current_time('mysql')];
        $fmt = ['%d', '%s', '%s'];
        foreach (['from_status' => $from, 'to_status' => $to, 'reason' => $reason] as $k => $v) {
            if ($v !== null) { $row[$k] = $v; $fmt[] = '%s'; }
        }
        foreach (['assigned_to' => $assignedTo, 'actor_user_id' => $actor] as $k => $v) {
            if ($v) { $row[$k] = $v; $fmt[] = '%d'; }
        }
        $wpdb->insert(self::table(), $row, $fmt);
    }

    public static function forAppointment(int $appointmentId): array
    {
        global $wpdb;
        return $wpdb->get_results($wpdb->prepare('SELECT * FROM ' . self::table() . ' WHERE appointment_id = %d ORDER BY id ASC', $appointmentId), ARRAY_A) ?: [];
    }
}
