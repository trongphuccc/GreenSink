<?php

namespace GreenSink\Booking\Models;

defined('ABSPATH') || exit;

/** Bảng wp_gs_appointments – mọi truy vấn qua $wpdb->prepare()/insert/update có format. */
final class Appointment
{
    public const STATUSES = [
        'pending'   => 'Chờ xác nhận',
        'confirmed' => 'Đã xác nhận',
        'completed' => 'Hoàn thành',
        'cancelled' => 'Đã hủy',
        'no_show'   => 'Khách vắng',
    ];

    public const TYPES = ['showroom' => 'Tư vấn tại showroom', 'home_survey' => 'Khảo sát tại nhà'];

    public static function table(): string
    {
        global $wpdb;
        return $wpdb->prefix . 'gs_appointments';
    }

    public static function find(int $id): ?array
    {
        global $wpdb;
        $row = $wpdb->get_row($wpdb->prepare('SELECT * FROM ' . self::table() . ' WHERE id = %d', $id), ARRAY_A);
        return $row ?: null;
    }

    public static function findByCodePhone(string $code, string $phone): ?array
    {
        global $wpdb;
        $row = $wpdb->get_row($wpdb->prepare('SELECT * FROM ' . self::table() . ' WHERE booking_code = %s AND customer_phone = %s', $code, $phone), ARRAY_A);
        return $row ?: null;
    }

    /**
     * INSERT 1 bản ghi; trả id, hoặc chuỗi 'duplicate_seat' / 'duplicate_code' khi vi phạm UNIQUE.
     * Tắt in lỗi tạm thời: vi phạm UNIQUE là luồng nghiệp vụ bình thường (ghế đã có người), không ghi debug.log.
     */
    public static function insert(array $row): int|string
    {
        global $wpdb;
        $formats  = [];
        foreach ($row as $k => $v) {
            $formats[] = in_array($k, ['seat_no', 'product_id', 'order_id', 'customer_user_id', 'assigned_staff_id'], true) ? '%d' : '%s';
        }
        $suppress = $wpdb->suppress_errors(true);
        $ok       = $wpdb->insert(self::table(), $row, $formats);
        $err      = $wpdb->last_error;
        $wpdb->suppress_errors($suppress);
        if ($ok) {
            return (int) $wpdb->insert_id;
        }
        if (str_contains($err, 'Duplicate')) {
            return str_contains($err, 'booking_code') ? 'duplicate_code' : 'duplicate_seat';
        }
        return 'db_error';
    }

    public static function update(int $id, array $data): bool
    {
        global $wpdb;
        $data['updated_at'] = current_time('mysql');
        $formats = array_map(static fn ($k) => in_array($k, ['seat_no', 'assigned_staff_id'], true) ? '%d' : '%s', array_keys($data));
        return false !== $wpdb->update(self::table(), $data, ['id' => $id], $formats, ['%d']);
    }

    /** Hủy: trả chỗ ngay bằng seat_no = NULL (wpdb->update không ghi được NULL qua format). */
    public static function releaseSeat(int $id): void
    {
        global $wpdb;
        $wpdb->query($wpdb->prepare('UPDATE ' . self::table() . ' SET seat_no = NULL WHERE id = %d', $id));
    }

    /** Số ghế đang giữ theo khung giờ của 1 ngày: ['08:00' => 2, …]. */
    public static function takenByDate(string $type, string $date): array
    {
        global $wpdb;
        $rows = $wpdb->get_results($wpdb->prepare(
            'SELECT TIME_FORMAT(slot_start, %s) AS t, COUNT(*) AS n FROM ' . self::table() . ' WHERE appt_type = %s AND appt_date = %s AND seat_no IS NOT NULL GROUP BY slot_start',
            '%H:%i', $type, $date
        ), ARRAY_A);
        return array_column($rows ?: [], 'n', 't');
    }

    /** Danh sách cho màn hình quản trị (lọc ngày/loại/trạng thái/SĐT-mã). */
    public static function search(array $f, int $limit = 50, int $offset = 0): array
    {
        global $wpdb;
        [$where, $args] = self::where($f);
        $sql  = 'SELECT * FROM ' . self::table() . " WHERE $where ORDER BY appt_date DESC, slot_start ASC, id DESC LIMIT %d OFFSET %d";
        $rows = $wpdb->get_results($wpdb->prepare($sql, ...array_merge($args, [$limit, $offset])), ARRAY_A);
        return $rows ?: [];
    }

    public static function count(array $f): int
    {
        global $wpdb;
        [$where, $args] = self::where($f);
        $sql = 'SELECT COUNT(*) FROM ' . self::table() . " WHERE $where";
        return (int) ($args ? $wpdb->get_var($wpdb->prepare($sql, ...$args)) : $wpdb->get_var($sql));
    }

    /** @return array{0:string,1:array} mệnh đề WHERE chỉ gồm placeholder + danh sách tham số. */
    private static function where(array $f): array
    {
        $w = ['1=1'];
        $a = [];
        if (!empty($f['date_from'])) { $w[] = 'appt_date >= %s'; $a[] = $f['date_from']; }
        if (!empty($f['date_to'])) { $w[] = 'appt_date <= %s'; $a[] = $f['date_to']; }
        if (!empty($f['type']) && isset(self::TYPES[$f['type']])) { $w[] = 'appt_type = %s'; $a[] = $f['type']; }
        if (!empty($f['status']) && isset(self::STATUSES[$f['status']])) { $w[] = 'status = %s'; $a[] = $f['status']; }
        if (!empty($f['staff'])) { $w[] = 'assigned_staff_id = %d'; $a[] = (int) $f['staff']; }
        if (!empty($f['q'])) {
            global $wpdb;
            $like = '%' . $wpdb->esc_like($f['q']) . '%';
            $w[]  = '(booking_code LIKE %s OR customer_phone LIKE %s OR customer_name LIKE %s)';
            array_push($a, $like, $like, $like);
        }
        return [implode(' AND ', $w), $a];
    }
}
