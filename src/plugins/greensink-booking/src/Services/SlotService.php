<?php

namespace GreenSink\Booking\Services;

use GreenSink\Booking\Models\Appointment;
use GreenSink\Booking\Models\AppointmentLog;

defined('ABSPATH') || exit;

/**
 * Luật khung giờ (02 §Quy tắc) + giữ chỗ an toàn: tối đa 2 khách/khung ép bằng UNIQUE(appt_type, appt_date, slot_start, seat_no).
 */
final class SlotService
{
    public const CAPACITY  = 2;
    public const MAX_DAYS  = 30;
    public const LEAD_MINS = 120;
    public const SLOTS     = [
        'showroom'    => ['08:00', '09:00', '10:00', '11:00', '13:00', '14:00', '15:00', '16:00'],
        'home_survey' => ['08:00', '10:00', '13:00', '15:00'],
    ];
    public const DURATION  = ['showroom' => 60, 'home_survey' => 120];

    public const REASONS = [
        'sunday'   => 'Showroom nghỉ Chủ nhật.',
        'past'     => 'Ngày đã qua.',
        'too_far'  => 'Chỉ nhận đặt trước tối đa 30 ngày.',
        'lead'     => 'Khung giờ trong hôm nay phải cách hiện tại ít nhất 2 giờ.',
        'full'     => 'Khung giờ đã đủ 2 khách.',
        'invalid'  => 'Khung giờ không hợp lệ.',
    ];

    public static function now(): \DateTimeImmutable
    {
        return new \DateTimeImmutable('now', wp_timezone());
    }

    /** Lý do khóa cả ngày, hoặc null nếu ngày mở. */
    public static function dayLock(string $date, ?\DateTimeImmutable $now = null): ?string
    {
        $now = $now ?? self::now();
        $d   = \DateTimeImmutable::createFromFormat('!Y-m-d', $date, wp_timezone());
        if (!$d || $d->format('Y-m-d') !== $date) {
            return 'invalid';
        }
        $today = $now->setTime(0, 0);
        if ($d < $today) {
            return 'past';
        }
        if ((int) $d->format('N') === 7) {
            return 'sunday';
        }
        if ($d > $today->modify('+' . self::MAX_DAYS . ' days')) {
            return 'too_far';
        }
        return null;
    }

    /** Lý do khóa 1 khung giờ (không tính sức chứa), hoặc null. */
    public static function slotLock(string $type, string $date, string $time, ?\DateTimeImmutable $now = null): ?string
    {
        $now = $now ?? self::now();
        if (!isset(self::SLOTS[$type]) || !in_array($time, self::SLOTS[$type], true)) {
            return 'invalid';
        }
        if ($lock = self::dayLock($date, $now)) {
            return $lock;
        }
        $start = new \DateTimeImmutable($date . ' ' . $time, wp_timezone());
        return $start < $now->modify('+' . self::LEAD_MINS . ' minutes') ? 'lead' : null;
    }

    /** Lưới khung giờ 1 ngày: còn 0/1/2 chỗ + lý do khóa. */
    public static function grid(string $type, string $date, ?\DateTimeImmutable $now = null): array
    {
        $dayLock = self::dayLock($date, $now);
        $taken   = $dayLock ? [] : Appointment::takenByDate($type, $date);
        $slots   = [];
        foreach (self::SLOTS[$type] ?? [] as $t) {
            $lock = $dayLock ?? self::slotLock($type, $date, $t, $now);
            $left = $lock ? 0 : max(0, self::CAPACITY - (int) ($taken[$t] ?? 0));
            if (!$lock && $left === 0) {
                $lock = 'full';
            }
            $end     = (new \DateTimeImmutable($date . ' ' . $t))->modify('+' . self::DURATION[$type] . ' minutes')->format('H:i');
            $slots[] = ['time' => $t, 'end' => $end, 'left' => $left, 'capacity' => self::CAPACITY, 'lock' => $lock, 'reason' => $lock ? self::REASONS[$lock] : null];
        }
        return ['type' => $type, 'date' => $date, 'lock' => $dayLock, 'reason' => $dayLock ? self::REASONS[$dayLock] : null, 'slots' => $slots];
    }

    /** Mã tra cứu GS-LH-YYMMDD-XXXX (bỏ 0/O/1/I để khách đọc không nhầm). */
    public static function code(?\DateTimeImmutable $now = null): string
    {
        $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        $s        = '';
        for ($i = 0; $i < 4; $i++) {
            $s .= $alphabet[random_int(0, strlen($alphabet) - 1)];
        }
        return 'GS-LH-' . ($now ?? self::now())->format('ymd') . '-' . $s;
    }

    /**
     * Giữ chỗ: INSERT seat 1 → trùng thì seat 2 → trùng nữa: hết chỗ. Ghi log `created`.
     * @return array{id:int,code:string,seat:int}|string mã lỗi (khóa trong REASONS)
     */
    public static function reserve(array $row, ?\DateTimeImmutable $now = null, ?int $actor = null): array|string
    {
        $time = substr((string) $row['slot_start'], 0, 5);
        if ($lock = self::slotLock((string) $row['appt_type'], (string) $row['appt_date'], $time, $now)) {
            return $lock;
        }
        $ts = current_time('mysql');
        $row += ['status' => 'pending', 'created_at' => $ts, 'updated_at' => $ts];
        $row['slot_start'] = $time . ':00';
        for ($seat = 1; $seat <= self::CAPACITY; $seat++) {
            for ($try = 0; $try < 5; $try++) { // mã trùng (rất hiếm) → sinh lại
                $row['seat_no']      = $seat;
                $row['booking_code'] = self::code($now);
                $id                  = Appointment::insert($row);
                if (is_int($id)) {
                    AppointmentLog::add($id, 'created', null, 'pending', null, null, $actor);
                    return ['id' => $id, 'code' => $row['booking_code'], 'seat' => $seat];
                }
                if ($id !== 'duplicate_code') {
                    break;
                }
            }
            if ($id === 'db_error') {
                return 'invalid';
            }
        }
        return 'full';
    }
}
