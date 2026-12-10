<?php

namespace GreenSink\Booking\Services;

defined('ABSPATH') || exit;

/**
 * Chuẩn hóa tiếng Việt cho tìm kiếm & chatbot: thường hóa, bỏ dấu (đ→d), bỏ ký tự lạ, gộp khoảng trắng.
 * Tách riêng phần "tiền" (5tr, 5 triệu, 500k) và từ đồng nghĩa để dùng lại ở Live Search và IntentClassifier.
 */
final class VietnameseNormalizer
{
    /** Từ đồng nghĩa / khẩu ngữ → dạng chuẩn (áp dụng trên chuỗi đã bỏ dấu, theo ranh giới từ). */
    public const SYNONYMS = [
        'toilet' => 'bon cau', 'bet' => 'bon cau', 'xi bet' => 'bon cau', 'bon ve sinh' => 'bon cau',
        'chau rua mat' => 'lavabo', 'chau rua' => 'lavabo', 'lavabol' => 'lavabo', 'labo' => 'lavabo', 'bon rua mat' => 'lavabo',
        'voi sen' => 'sen voi', 'sen tam' => 'sen voi', 'sen cay' => 'sen voi', 'voi nuoc' => 'sen voi', 'voi' => 'sen voi',
        'phu kien phong tam' => 'phu kien', 'moc ao' => 'phu kien', 'lo giay' => 'phu kien', 'ke xa phong' => 'phu kien', 'thanh vat khan' => 'phu kien',
        'american' => 'american standard', 'amer' => 'american standard', 'as' => 'american standard',
    ];

    /** "Bồn cầu ĐEN nhám!" → "bon cau den nham" */
    public static function normalize(string $text): string
    {
        $text = remove_accents(str_replace(['đ', 'Đ'], 'd', $text));
        $text = preg_replace('/[^a-z0-9]+/', ' ', strtolower($text));
        return trim((string) preg_replace('/\s+/', ' ', (string) $text));
    }

    /**
     * Đổi số tiền khẩu ngữ thành số VND: "5tr" / "5 trieu" → 5000000, "2tr5" → 2500000, "500k" / "500 nghin" → 500000.
     * Nhận chuỗi đã normalize.
     */
    public static function money(string $norm): string
    {
        $norm = preg_replace_callback('/\b(\d+)\s*(?:trieu|tr|cu)(?:\s?(\d))?\b/', static fn ($m) => (string) ((int) $m[1] * 1000000 + (isset($m[2]) && $m[2] !== '' ? (int) $m[2] * 100000 : 0)), $norm);
        $norm = preg_replace_callback('/\b(\d+)\s*(?:k|nghin|ngan)\b/', static fn ($m) => (string) ((int) $m[1] * 1000), (string) $norm);
        return (string) $norm;
    }

    /** Thay từ đồng nghĩa (ưu tiên cụm dài trước). Không lặp: "bon cau" giữ nguyên. */
    public static function canonical(string $norm): string
    {
        $keys = array_keys(self::SYNONYMS);
        usort($keys, static fn ($a, $b) => strlen($b) <=> strlen($a));
        $out = ' ' . $norm . ' ';
        foreach ($keys as $k) {
            $target = self::SYNONYMS[$k];
            if (str_contains($out, ' ' . $target . ' ') && str_contains($target, $k)) {
                continue; // "cau" trong "bon cau" / "voi" trong "sen voi" đã đúng dạng chuẩn
            }
            $out = preg_replace('/(?<= )' . preg_quote($k, '/') . '(?= )/', $target, $out);
        }
        return trim((string) preg_replace('/\s+/', ' ', (string) $out));
    }

    /** Chuỗi đầy đủ cho chatbot: bỏ dấu → tiền → đồng nghĩa. */
    public static function full(string $text): string
    {
        return self::canonical(self::money(self::normalize($text)));
    }
}
