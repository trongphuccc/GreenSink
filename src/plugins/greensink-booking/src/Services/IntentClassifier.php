<?php

namespace GreenSink\Booking\Services;

use GreenSink\Booking\Database\Seeder;

defined('ABSPATH') || exit;

/**
 * Nhận diện ý định 100% cục bộ (QĐ-CB): điểm từ khóa có trọng số trên câu đã chuẩn hóa không dấu + regex mã đơn/mã lịch.
 * Điểm cao nhất < 0,35 → fallback. Bảng từ khóa sửa trực tiếp tại đây; nội dung trả lời FAQ sửa ở GreenSink › Cấu hình.
 */
final class IntentClassifier
{
    public const THRESHOLD = 0.35;

    /** intent => [cụm từ (không dấu) => trọng số] */
    public const KEYWORDS = [
        'greeting' => ['xin chao' => 0.9, 'chao ban' => 0.9, 'chao shop' => 0.9, 'chao' => 0.6, 'hello' => 0.8, 'hi' => 0.6, 'alo' => 0.6, 'co ai khong' => 0.5, 'ad oi' => 0.6, 'shop oi' => 0.6],
        'product_search' => ['bon cau' => 0.5, 'lavabo' => 0.5, 'sen voi' => 0.5, 'phu kien' => 0.5, 'tim' => 0.25, 'mua' => 0.3, 'goi y' => 0.35, 'mau nao' => 0.35, 'loai nao' => 0.35, 'co mau' => 0.3, 'tham khao' => 0.25, 'den nham' => 0.2, 'xam da' => 0.2, 'thong minh' => 0.2, 'treo tuong' => 0.2, 'mot khoi' => 0.2],
        'price' => ['gia' => 0.45, 'gia bao nhieu' => 0.5, 'bao nhieu tien' => 0.6, 'bao nhieu' => 0.35, 'gia re' => 0.6, 're nhat' => 0.6, 'duoi' => 0.3, 'tam gia' => 0.4, 'khoang' => 0.15, 'mac nhat' => 0.5, 'cao cap' => 0.25],
        'stock' => ['con hang' => 0.7, 'het hang' => 0.6, 'ton kho' => 0.7, 'con khong' => 0.4, 'co san' => 0.5, 'con bao nhieu' => 0.5, 'con mau' => 0.4],
        'policy_payment' => ['thanh toan' => 0.6, 'chuyen khoan' => 0.6, 'cod' => 0.6, 'tra tien' => 0.5, 'vnpay' => 0.7, 'momo' => 0.7, 'tra gop' => 0.6, 'nhan hang moi tra' => 0.7, 'quet ma' => 0.5],
        'policy_shipping' => ['giao hang' => 0.7, 'van chuyen' => 0.7, 'ship' => 0.6, 'lap dat' => 0.6, 'phi giao' => 0.6, 'giao' => 0.35, 'bao lau thi nhan' => 0.6, 'tinh' => 0.1],
        'policy_return' => ['doi tra' => 0.8, 'tra hang' => 0.7, 'tra lai' => 0.6, 'doi hang' => 0.7, 'hoan tien' => 0.6, 'doi mau' => 0.5, 'giao sai' => 0.6, 'bi loi' => 0.4, 'hang loi' => 0.5, 'doi duoc khong' => 0.5, 'tra duoc khong' => 0.5],
        'policy_warranty' => ['bao hanh' => 0.9, 'sua chua' => 0.5, 'bi hu' => 0.4, 'bi hong' => 0.4, 'ro ri' => 0.4, 'ky thuat' => 0.3],
        'policy_privacy' => ['du lieu ca nhan' => 0.9, 'bao mat' => 0.7, 'thong tin ca nhan' => 0.8, 'quyen rieng tu' => 0.8, 'xoa du lieu' => 0.8, 'dlcn' => 0.8],
        'showroom_info' => ['showroom' => 0.6, 'dia chi' => 0.7, 'o dau' => 0.5, 'gio mo cua' => 0.8, 'mo cua' => 0.6, 'dong cua' => 0.6, 'hotline' => 0.7, 'so dien thoai' => 0.5, 'lien he' => 0.5, 'cua hang' => 0.35, 'zalo' => 0.6, 'may gio' => 0.4],
        'booking_help' => ['dat lich' => 0.8, 'dat hen' => 0.8, 'hen gio' => 0.5, 'lich hen' => 0.45, 'tu van' => 0.35, 'khao sat' => 0.7, 'xem mau' => 0.5, 'den xem' => 0.45, 'den showroom' => 0.45, 'do dac' => 0.5],
        'booking_lookup' => ['tra cuu lich' => 0.9, 'kiem tra lich' => 0.8, 'lich cua toi' => 0.7, 'lich hen cua toi' => 0.8, 'ma lich' => 0.7, 'lich da dat' => 0.7, 'xac nhan lich chua' => 0.8],
        'order_lookup' => ['tra cuu don' => 0.9, 'kiem tra don' => 0.8, 'don cua toi' => 0.7, 'don hang cua toi' => 0.8, 'ma don' => 0.7, 'tinh trang don' => 0.8, 'don hang' => 0.45, 'don toi' => 0.6, 'theo doi don' => 0.8],
    ];

    public const FINISH_WORDS = ['den nham' => 'den-nham', 'xam da' => 'xam-da', 'trang' => 'trang-chrome', 'chrome' => 'chrome'];

    /** @return array{intent:string,confidence:float,entities:array,norm:string,scores:array} */
    public static function classify(string $text): array
    {
        $norm   = VietnameseNormalizer::full($text);
        $padded = ' ' . $norm . ' ';
        $ent    = self::entities($text, $norm);
        $scores = [];
        foreach (self::KEYWORDS as $intent => $words) {
            $s = 0.0;
            foreach ($words as $w => $weight) {
                if (str_contains($padded, ' ' . $w . ' ')) {
                    $s += $weight;
                }
            }
            $scores[$intent] = $s;
        }
        // Tín hiệu thực thể
        if (isset($ent['min']) || isset($ent['max'])) { $scores['price'] += 0.6; }
        // Hãng sản phẩm củng cố câu hỏi về sản phẩm; nếu câu đã hỏi giá/tồn kho thì củng cố đúng ý đó ("giá bồn cầu Caesar").
        if (!empty($ent['brand'])) {
            $about = $scores['price'] > 0 || $scores['stock'] > 0 ? ($scores['price'] >= $scores['stock'] ? 'price' : 'stock') : 'product_search';
            $scores[$about] += 0.35;
        }
        if (!empty($ent['booking_code'])) { $scores['booking_lookup'] += 0.95; }
        if (!empty($ent['order_no']) && empty($ent['booking_code'])) { $scores['order_lookup'] += 0.5; }
        // "đơn hàng" + "giao" nói về đơn của khách, không phải chính sách giao hàng
        if ($scores['order_lookup'] >= 0.45 && !empty($ent['order_no'])) { $scores['policy_shipping'] *= 0.5; }

        arsort($scores);
        $intent = (string) array_key_first($scores);
        $best   = (float) reset($scores);
        $conf   = round(min(1.0, $best), 3);
        if ($conf < self::THRESHOLD) {
            $intent = 'fallback';
        }
        return ['intent' => $intent, 'confidence' => $conf, 'entities' => $ent, 'norm' => $norm, 'scores' => $scores];
    }

    /** Trích thực thể: danh mục, thương hiệu, khoảng giá, hoàn thiện, mã lịch, mã đơn, SĐT. */
    public static function entities(string $raw, string $norm): array
    {
        $e      = [];
        $padded = ' ' . $norm . ' ';
        foreach (CatalogService::CATEGORIES as $slug => $name) {
            if (str_contains($padded, ' ' . str_replace('-', ' ', $slug) . ' ')) {
                $e['category'] = $slug;
                break;
            }
        }
        foreach (Seeder::BRANDS as $slug => $name) {
            if (str_contains($padded, ' ' . VietnameseNormalizer::normalize($name) . ' ')) {
                $e['brand'] = $slug;
                break;
            }
        }
        foreach (self::FINISH_WORDS as $w => $slug) {
            if (str_contains($padded, ' ' . $w . ' ')) {
                $e['finish'] = $slug;
                break;
            }
        }
        if (preg_match('/\btu (\d{5,}) (?:den|toi) (\d{5,})\b/', $norm, $m)) {
            $e['min'] = (int) $m[1];
            $e['max'] = (int) $m[2];
        } elseif (preg_match('/\b(?:duoi|nho hon|khong qua|toi da|tam) (\d{5,})\b/', $norm, $m)) {
            $e['max'] = (int) $m[1];
        } elseif (preg_match('/\b(?:tren|hon|tu) (\d{5,})\b/', $norm, $m)) {
            $e['min'] = (int) $m[1];
        } elseif (preg_match('/\bkhoang (\d{5,})\b/', $norm, $m)) {
            $e['min'] = (int) round($m[1] * 0.8);
            $e['max'] = (int) round($m[1] * 1.2);
        }
        if (preg_match('/GS[\s-]*LH[\s-]*(\d{6})[\s-]*([A-Z2-9]{4})/i', $raw, $m)) {
            $e['booking_code'] = strtoupper('GS-LH-' . $m[1] . '-' . $m[2]);
        }
        $phone = null;
        if (preg_match('/(?:\+?84|0)(?:[\s.]?\d){9}/', $raw, $m)) {
            $phone = AppointmentService::normalizePhone($m[0]);
        }
        if ($phone) {
            $e['phone'] = $phone;
        }
        $withoutPhone = $phone ? str_replace($m[0], ' ', $raw) : $raw;
        if (empty($e['booking_code']) && preg_match('/(?:#|\bdon(?: hang)?(?: so)?\s*#?|\bma don\s*#?)\s*(\d{2,8})\b/u', VietnameseNormalizer::normalize($withoutPhone) . ' ' . $withoutPhone, $m)) {
            $e['order_no'] = (int) $m[1];
        }
        return $e;
    }
}
