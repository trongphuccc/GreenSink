<?php

namespace GreenSink\Booking\Services;

defined('ABSPATH') || exit;

/**
 * Giới hạn tần suất theo IP đã băm (không lưu IP thô): transient [số lần, mốc bắt đầu cửa sổ].
 * ponytail: transient → mất đếm khi xóa cache object; đủ cho 1 máy XAMPP, chuyển sang bảng riêng nếu chạy nhiều máy chủ.
 */
final class RateLimiter
{
    public const RULES = [
        'booking' => [5, HOUR_IN_SECONDS],
        'chat'    => [30, 10 * MINUTE_IN_SECONDS],
        'lookup'  => [10, 10 * MINUTE_IN_SECONDS],
    ];

    public static function ipHash(): string
    {
        $ip = isset($_SERVER['REMOTE_ADDR']) ? sanitize_text_field(wp_unslash($_SERVER['REMOTE_ADDR'])) : '0.0.0.0';
        return hash('sha256', $ip . wp_salt('nonce'));
    }

    /** Ghi nhận 1 lượt; trả false nếu đã vượt giới hạn của bucket. */
    public static function hit(string $bucket): bool
    {
        [$max, $window] = self::RULES[$bucket] ?? [30, 600];
        $key  = 'gs_rl_' . $bucket . '_' . substr(self::ipHash(), 0, 32);
        $now  = time();
        $data = get_transient($key);
        if (!is_array($data) || $now - (int) $data[1] >= $window) {
            $data = [0, $now];
        }
        if ($data[0] >= $max) {
            return false;
        }
        $data[0]++;
        set_transient($key, $data, $window - ($now - (int) $data[1]));
        return true;
    }
}
