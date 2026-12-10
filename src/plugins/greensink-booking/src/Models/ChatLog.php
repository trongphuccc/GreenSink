<?php

namespace GreenSink\Booking\Models;

defined('ABSPATH') || exit;

/** Lịch sử chatbot cục bộ (đã che SĐT/email, IP dạng hash). Tự xóa > 90 ngày bằng wp-cron. */
final class ChatLog
{
    public const CRON = 'gs_chat_logs_purge';

    public static function table(): string
    {
        global $wpdb;
        return $wpdb->prefix . 'gs_chat_logs';
    }

    public static function insert(array $row): void
    {
        global $wpdb;
        $row += ['created_at' => current_time('mysql')];
        $fmt  = array_map(static fn ($k) => $k === 'user_id' ? '%d' : ($k === 'confidence' ? '%f' : '%s'), array_keys($row));
        $wpdb->insert(self::table(), $row, $fmt);
    }

    /** Thống kê số lượt theo ý định trong N ngày. */
    public static function intentStats(int $days = 30): array
    {
        global $wpdb;
        $since = gmdate('Y-m-d H:i:s', current_time('timestamp') - $days * DAY_IN_SECONDS);
        return $wpdb->get_results($wpdb->prepare(
            'SELECT intent, COUNT(*) AS n, AVG(confidence) AS avg_conf FROM ' . self::table() . ' WHERE created_at >= %s GROUP BY intent ORDER BY n DESC',
            $since
        ), ARRAY_A) ?: [];
    }

    public static function recent(int $limit = 50, string $intent = ''): array
    {
        global $wpdb;
        if ($intent !== '') {
            return $wpdb->get_results($wpdb->prepare('SELECT * FROM ' . self::table() . ' WHERE intent = %s ORDER BY id DESC LIMIT %d', $intent, $limit), ARRAY_A) ?: [];
        }
        return $wpdb->get_results($wpdb->prepare('SELECT * FROM ' . self::table() . ' ORDER BY id DESC LIMIT %d', $limit), ARRAY_A) ?: [];
    }

    public static function countFallback(int $days = 7): int
    {
        global $wpdb;
        $since = gmdate('Y-m-d H:i:s', current_time('timestamp') - $days * DAY_IN_SECONDS);
        return (int) $wpdb->get_var($wpdb->prepare('SELECT COUNT(*) FROM ' . self::table() . ' WHERE intent = %s AND created_at >= %s', 'fallback', $since));
    }

    public static function purgeOld(): void
    {
        global $wpdb;
        $before = gmdate('Y-m-d H:i:s', current_time('timestamp') - 90 * DAY_IN_SECONDS);
        $wpdb->query($wpdb->prepare('DELETE FROM ' . self::table() . ' WHERE created_at < %s', $before));
    }
}
